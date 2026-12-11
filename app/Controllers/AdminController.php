<?php

namespace App\Controllers;

use App\Database\Database;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use App\Support\Authorization;
use App\Support\OptionsListe;
use DomainException;

final class AdminController
{
    public function index(): void
    {
        Authorization::requireRole('administrateur');
        $users = Database::getConnection()
            ->query('SELECT id, nom, email, role, created_at, email_verified_at FROM users ORDER BY nom')
            ->fetchAll();
        \Flight::render('pages/admin.twig', ['title' => 'Administration', 'users' => $users]);
    }

    public function changerRole(string $id): void
    {
        $administrator = Authorization::requireRole('administrateur');
        $token = (string) \Flight::request()->data->csrf_token;
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            \Flight::halt(403, 'Requête invalide. Actualisez la page et réessayez.');
        }

        $userId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $role = \Flight::request()->data->role;
        if ($userId === false
            || !is_string($role)
            || !in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)
        ) {
            \Flight::halt(422, 'Le compte ou le rôle demandé est invalide.');
        }
        if ((int) $administrator['id'] === $userId && $role !== 'administrateur') {
            \Flight::halt(422, 'Vous ne pouvez pas retirer votre propre rôle administrateur.');
        }

        try {
            $previousRole = (new UserModel())->changeRole($userId, $role);
        } catch (DomainException $error) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => $error->getMessage()];
            \Flight::redirect('/administration');
            return;
        }
        if ($previousRole === null) {
            \Flight::notFound();
            return;
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le rôle du compte a été mis à jour.'];
        \Flight::redirect('/administration');
    }

    public function journal(): void
    {
        Authorization::requireRole('administrateur');
        $query = \Flight::request()->query->getData();
        $filters = [
            'action' => $this->queryString($query, 'action'),
            'user_id' => $this->queryString($query, 'user_id'),
            'date_from' => $this->dateFilter($this->queryString($query, 'date_from')),
            'date_to' => $this->dateFilter($this->queryString($query, 'date_to')),
        ];
        if ($filters['user_id'] !== ''
            && filter_var($filters['user_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
        ) {
            $filters['user_id'] = '';
        }
        if ($filters['date_from'] !== ''
            && $filters['date_to'] !== ''
            && $filters['date_from'] > $filters['date_to']
        ) {
            $filters['date_from'] = '';
            $filters['date_to'] = '';
        }

        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = $page === false ? 1 : $page;
        $model = new AuditLogModel();
        $total = $model->compterTous($filters);
        $pageCount = max(1, (int) ceil($total / OptionsListe::ELEMENTS_PAR_PAGE));
        $page = min($page, $pageCount);
        $limit = OptionsListe::ELEMENTS_PAR_PAGE;
        $offset = ($page - 1) * $limit;
        $baseQuery = array_filter($filters, static function (string $value): bool {
            return $value !== '';
        });

        \Flight::render('pages/audit-log.twig', [
            'title' => 'Journal des actions sensibles',
            'logs' => $model->obtenirTous($filters, $limit, $offset),
            'filters' => $filters,
            'filterOptions' => $model->obtenirFiltres(),
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'page_count' => $pageCount,
                'previous' => $page > 1
                    ? '/admin/journal?' . http_build_query(array_merge($baseQuery, ['page' => $page - 1]))
                    : null,
                'next' => $page < $pageCount
                    ? '/admin/journal?' . http_build_query(array_merge($baseQuery, ['page' => $page + 1]))
                    : null,
            ],
        ]);
    }

    private function queryString(array $query, string $key): string
    {
        return isset($query[$key]) && is_string($query[$key]) ? trim($query[$key]) : '';
    }

    private function dateFilter(string $date): string
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = \DateTimeImmutable::getLastErrors();
        if ($parsed === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $parsed->format('Y-m-d') !== $date
        ) {
            return '';
        }

        return $date;
    }
}
