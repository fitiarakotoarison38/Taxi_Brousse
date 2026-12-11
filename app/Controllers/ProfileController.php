<?php

namespace App\Controllers;

use App\Models\AccountTokenModel;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use App\Models\UserPreferenceModel;
use App\Support\Authorization;
use App\Support\MailOutbox;

final class ProfileController
{
    public function show(): void
    {
        $user = Authorization::requireRole('utilisateur', 'gestionnaire', 'administrateur');
        $account = (new UserModel())->findById((int) $user['id']);
        if ($account === null) {
            \Flight::halt(404, 'Compte introuvable.');
        }
        \Flight::render('pages/profile.twig', [
            'title' => 'Mon profil',
            'account' => $account,
            'preferences' => (new UserPreferenceModel())->obtenir((int) $user['id']),
        ]);
    }

    public function update(): void
    {
        $user = Authorization::requireRole('utilisateur', 'gestionnaire', 'administrateur');
        $this->requireCsrf();
        $data = \Flight::request()->data;
        $name = trim(is_string($data->nom ?? null) ? $data->nom : '');
        $email = strtolower(trim(is_string($data->email ?? null) ? $data->email : ''));
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('error', 'Saisissez un nom et une adresse e-mail valides.');
            \Flight::redirect('/profil');
            return;
        }

        $users = new UserModel();
        $current = $users->findById((int) $user['id']);
        if ($current === null) {
            \Flight::halt(404, 'Compte introuvable.');
        }
        if ($email === $current['email']) {
            $statement = \App\Database\Database::getConnection()->prepare(
                'UPDATE users SET nom = :nom, pending_email = NULL WHERE id = :id'
            );
            $statement->execute(['nom' => $name, 'id' => $user['id']]);
            (new AccountTokenModel())->cancelPendingEmailChange((int) $user['id']);
            $_SESSION['user']['nom'] = $name;
            AuditLogModel::enregistrer((int) $user['id'], 'account.profile_updated', 'user', (int) $user['id']);
            $this->flash('success', 'Votre profil a été mis à jour.');
            \Flight::redirect('/profil');
            return;
        }

        $oldEmail = $current['email'];
        try {
            $tokens = new AccountTokenModel();
            if (!$tokens->canRequest($email, AccountTokenModel::EMAIL_VERIFICATION)) {
                $this->flash('error', 'La limite de demandes est atteinte. Réessayez plus tard.');
                \Flight::redirect('/profil');
                return;
            }
            if (!$users->setPendingEmail((int) $user['id'], $email)) {
                $this->flash('error', 'Cette adresse e-mail est déjà utilisée ou en attente de vérification.');
                \Flight::redirect('/profil');
                return;
            }
            $token = $tokens->issue(
                (int) $user['id'],
                AccountTokenModel::EMAIL_VERIFICATION,
                1440
            );
            MailOutbox::envoyerLien(
                $email,
                'Confirmation de votre nouvelle adresse e-mail',
                $this->baseUrl() . '/verification/confirmer?token=' . rawurlencode($token)
            );
        } catch (\Throwable $error) {
            $users->setPendingEmail((int) $user['id'], $oldEmail);
            throw $error;
        }

        $_SESSION['user']['nom'] = $name;
        AuditLogModel::enregistrer(
            (int) $user['id'],
            'account.email_change_requested',
            'user',
            (int) $user['id']
        );
        $this->flash(
            'success',
            'La nouvelle adresse remplacera l’ancienne après sa confirmation. Un lien a été envoyé dans la boîte mail simulée.'
        );
        \Flight::redirect('/profil');
    }

    public function changePassword(): void
    {
        $user = Authorization::requireRole('utilisateur', 'gestionnaire', 'administrateur');
        $this->requireCsrf();
        $data = \Flight::request()->data;
        $oldPassword = is_string($data->ancien_mot_de_passe ?? null)
            ? $data->ancien_mot_de_passe
            : '';
        $newPassword = is_string($data->nouveau_mot_de_passe ?? null)
            ? $data->nouveau_mot_de_passe
            : '';
        $confirmation = is_string($data->confirmation ?? null) ? $data->confirmation : '';
        $passwordHash = (new UserModel())->findPasswordHashById((int) $user['id']);
        if ($passwordHash === null || !password_verify($oldPassword, $passwordHash)) {
            $this->flash('error', 'L’ancien mot de passe est incorrect.');
            \Flight::redirect('/profil');
            return;
        }
        if (strlen($newPassword) < 8 || $newPassword !== $confirmation) {
            $this->flash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.');
            \Flight::redirect('/profil');
            return;
        }

        (new UserModel())->updatePassword((int) $user['id'], $newPassword);
        AuditLogModel::enregistrer(
            (int) $user['id'],
            'account.password_changed',
            'user',
            (int) $user['id']
        );
        $this->flash('success', 'Votre mot de passe a été changé.');
        \Flight::redirect('/profil');
    }

    public function updatePreferences(): void
    {
        $user = Authorization::requireRole('utilisateur', 'gestionnaire', 'administrateur');
        $this->requireCsrf();
        $data = \Flight::request()->data;
        $locale = is_string($data->locale ?? null) ? $data->locale : 'fr';
        if (!in_array($locale, ['fr', 'en'], true)) {
            $this->flash('error', 'La langue sélectionnée n’est pas prise en charge.');
            \Flight::redirect('/profil');
            return;
        }
        $notificationsEnabled = (string) ($data->notifications_enabled ?? '') === '1';

        (new UserPreferenceModel())->enregistrer(
            (int) $user['id'],
            $locale,
            $notificationsEnabled
        );
        AuditLogModel::enregistrer(
            (int) $user['id'],
            'account.preferences_updated',
            'user',
            (int) $user['id']
        );
        $this->flash('success', 'Vos préférences ont été enregistrées.');
        \Flight::redirect('/profil');
    }

    private function baseUrl(): string
    {
        $baseUrl = getenv('TAXI_BROUSSE_BASE_URL');

        return is_string($baseUrl) && $baseUrl !== ''
            ? rtrim($baseUrl, '/')
            : 'http://127.0.0.1:8000';
    }

    private function requireCsrf(): void
    {
        $token = (string) \Flight::request()->data->csrf_token;
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            \Flight::halt(403, 'Requête invalide. Actualisez la page et réessayez.');
        }
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }
}
