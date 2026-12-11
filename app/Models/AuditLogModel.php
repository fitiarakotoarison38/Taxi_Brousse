<?php

namespace App\Models;

use App\Database\Database;
use App\Support\OptionsListe;

final class AuditLogModel
{
    public static function enregistrer(
        ?int $userId,
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        array $details = []
    ): void {
        $statement = Database::getConnection()->prepare(
            'INSERT INTO audit_log (user_id, action, entity_type, entity_id, details_json)
            VALUES (:user_id, :action, :entity_type, :entity_id, :details_json)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'details_json' => json_encode(
                $details,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
            ),
        ]);
    }

    public function obtenirTous(array $filters, int $limit, int $offset): array
    {
        [$where, $parameters] = $this->conditions($filters);
        $statement = Database::getConnection()->prepare(
            'SELECT audit_log.id, audit_log.action, audit_log.entity_type,
                audit_log.entity_id, audit_log.details_json, audit_log.created_at,
                users.nom AS user_name, users.email AS user_email
            FROM audit_log
            LEFT JOIN users ON users.id = audit_log.user_id
            WHERE ' . $where . '
            ORDER BY audit_log.created_at DESC, audit_log.id DESC
            LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $statement->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function compterTous(array $filters): int
    {
        [$where, $parameters] = $this->conditions($filters);
        $statement = Database::getConnection()->prepare(
            'SELECT COUNT(*) FROM audit_log
            LEFT JOIN users ON users.id = audit_log.user_id
            WHERE ' . $where
        );
        $statement->execute($parameters);

        return (int) $statement->fetchColumn();
    }

    public function obtenirFiltres(): array
    {
        return [
            'actions' => Database::getConnection()->query(
                'SELECT DISTINCT action FROM audit_log ORDER BY action'
            )->fetchAll(\PDO::FETCH_COLUMN),
            'users' => Database::getConnection()->query(
                'SELECT DISTINCT users.id, users.nom, users.email
                FROM audit_log
                INNER JOIN users ON users.id = audit_log.user_id
                ORDER BY users.nom COLLATE NOCASE'
            )->fetchAll(),
        ];
    }

    private function conditions(array $filters): array
    {
        $clauses = ['1 = 1'];
        $parameters = [];
        if (($filters['action'] ?? '') !== '') {
            $clauses[] = 'audit_log.action = :action';
            $parameters['action'] = $filters['action'];
        }
        if (($filters['user_id'] ?? '') !== '') {
            $clauses[] = 'audit_log.user_id = :user_id';
            $parameters['user_id'] = (int) $filters['user_id'];
        }
        if (($filters['date_from'] ?? '') !== '') {
            $clauses[] = 'date(audit_log.created_at) >= :date_from';
            $parameters['date_from'] = $filters['date_from'];
        }
        if (($filters['date_to'] ?? '') !== '') {
            $clauses[] = 'date(audit_log.created_at) <= :date_to';
            $parameters['date_to'] = $filters['date_to'];
        }

        return [implode(' AND ', $clauses), $parameters];
    }
}
