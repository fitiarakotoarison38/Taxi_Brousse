<?php

namespace App\Controllers;

use App\Models\AccountTokenModel;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use App\Support\MailOutbox;

final class AuthController
{
    private const RESET_RESPONSE = 'Si un compte vérifié correspond à cette adresse, un lien de réinitialisation sera envoyé.';
    private const VERIFICATION_RESPONSE = 'Si un compte non vérifié correspond à cette adresse, un lien de vérification sera envoyé.';
    private const RESET_LIFETIME_MINUTES = 60;
    private const VERIFICATION_LIFETIME_MINUTES = 1440;

    public function registerForm(): void
    {
        \Flight::render('pages/register.twig', ['title' => 'Inscription']);
    }

    public function register(): void
    {
        $this->requireCsrf();
        $data = \Flight::request()->data;
        $name = trim((string) $data->nom);
        $email = strtolower(trim((string) $data->email));
        $password = (string) $data->mot_de_passe;
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->flash('error', 'Nom, e-mail valide et mot de passe de 8 caractères minimum sont requis.');
            \Flight::redirect('/inscription');
            return;
        }

        $users = new UserModel();
        if ($users->findByEmail($email)) {
            $this->flash('error', 'Cette adresse e-mail est déjà utilisée.');
            \Flight::redirect('/inscription');
            return;
        }

        $userId = $users->create($name, $email, $password);
        $token = (new AccountTokenModel())->issue(
            $userId,
            AccountTokenModel::EMAIL_VERIFICATION,
            self::VERIFICATION_LIFETIME_MINUTES
        );
        MailOutbox::envoyerLien(
            $email,
            'Vérification de votre adresse e-mail',
            $this->url('/verification/confirmer?token=' . rawurlencode($token))
        );
        AuditLogModel::enregistrer($userId, 'account.registered', 'user', $userId);
        $this->flash('success', 'Compte créé. Consultez la boîte mail simulée pour vérifier votre adresse avant de vous connecter.');
        \Flight::redirect('/connexion');
    }

    public function loginForm(): void
    {
        \Flight::render('pages/login.twig', ['title' => 'Connexion']);
    }

    public function login(): void
    {
        $this->requireCsrf();
        $data = \Flight::request()->data;
        $user = (new UserModel())->findByEmail(strtolower(trim((string) $data->email)));
        if (!$user || !password_verify((string) $data->mot_de_passe, $user['password_hash'])) {
            AuditLogModel::enregistrer(null, 'auth.login_failed');
            $this->flash('error', 'E-mail ou mot de passe incorrect.');
            \Flight::redirect('/connexion');
            return;
        }
        if ($user['email_verified_at'] === null) {
            AuditLogModel::enregistrer((int) $user['id'], 'auth.login_unverified', 'user', (int) $user['id']);
            $this->flash('error', 'Vérifiez votre adresse e-mail avant de vous connecter.');
            \Flight::redirect('/verification/renvoyer');
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $user['id'],
            'nom' => $user['nom'],
            'role' => $user['role'],
        ];
        AuditLogModel::enregistrer((int) $user['id'], 'auth.login_succeeded', 'user', (int) $user['id']);
        $this->flash('success', 'Bienvenue, ' . $user['nom'] . ' !');
        \Flight::redirect('/passagers');
    }

    public function logout(): void
    {
        $this->requireCsrf();
        $userId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
        AuditLogModel::enregistrer($userId, 'auth.logout', 'user', $userId);
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->flash('success', 'Vous êtes déconnecté.');
        \Flight::redirect('/');
    }

    public function forgotPasswordForm(): void
    {
        \Flight::render('pages/forgot-password.twig', ['title' => 'Mot de passe oublié']);
    }

    public function requestPasswordReset(): void
    {
        $this->requireCsrf();
        $email = strtolower(trim((string) \Flight::request()->data->email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $tokens = new AccountTokenModel();
            if ($tokens->canRequest($email, AccountTokenModel::PASSWORD_RESET)) {
                $user = (new UserModel())->findByEmail($email);
                if ($user !== null && $user['email_verified_at'] !== null) {
                    $token = $tokens->issue(
                        (int) $user['id'],
                        AccountTokenModel::PASSWORD_RESET,
                        self::RESET_LIFETIME_MINUTES
                    );
                    MailOutbox::envoyerLien(
                        $email,
                        'Réinitialisation du mot de passe',
                        $this->url('/mot-de-passe/reinitialiser?token=' . rawurlencode($token))
                    );
                    AuditLogModel::enregistrer(
                        (int) $user['id'],
                        'auth.password_reset_requested',
                        'user',
                        (int) $user['id']
                    );
                } else {
                    AuditLogModel::enregistrer(null, 'auth.password_reset_requested');
                }
            }
        }

        $this->flash('success', self::RESET_RESPONSE);
        \Flight::redirect('/mot-de-passe/oublie');
    }

    public function resetPasswordForm(): void
    {
        $token = \Flight::request()->query->token;
        $token = is_string($token) ? $token : '';
        $valide = (new AccountTokenModel())->isValid($token, AccountTokenModel::PASSWORD_RESET);
        \Flight::render('pages/reset-password.twig', [
            'title' => 'Réinitialiser le mot de passe',
            'token' => $token,
            'tokenValide' => $valide,
        ]);
    }

    public function resetPassword(): void
    {
        $this->requireCsrf();
        $data = \Flight::request()->data;
        $token = is_string($data->token ?? null) ? $data->token : '';
        $password = is_string($data->mot_de_passe ?? null) ? $data->mot_de_passe : '';
        $confirmation = is_string($data->confirmation ?? null) ? $data->confirmation : '';
        if (strlen($password) < 8 || $password !== $confirmation) {
            $this->flash('error', 'Le mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.');
            \Flight::redirect('/mot-de-passe/reinitialiser?token=' . rawurlencode($token));
            return;
        }

        $userId = (new AccountTokenModel())->resetPassword($token, $password);
        if ($userId === null) {
            $this->flash('error', 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.');
            \Flight::redirect('/mot-de-passe/oublie');
            return;
        }

        AuditLogModel::enregistrer($userId, 'auth.password_reset_completed', 'user', $userId);
        $this->flash('success', 'Votre mot de passe a été changé. Vous pouvez vous connecter.');
        \Flight::redirect('/connexion');
    }

    public function resendVerificationForm(): void
    {
        \Flight::render('pages/resend-verification.twig', ['title' => 'Vérifier l’adresse e-mail']);
    }

    public function requestEmailVerification(): void
    {
        $this->requireCsrf();
        $email = strtolower(trim((string) \Flight::request()->data->email));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $tokens = new AccountTokenModel();
            if ($tokens->canRequest($email, AccountTokenModel::EMAIL_VERIFICATION)) {
                $user = (new UserModel())->findByEmail($email);
                if ($user !== null && $user['email_verified_at'] === null) {
                    $token = $tokens->issue(
                        (int) $user['id'],
                        AccountTokenModel::EMAIL_VERIFICATION,
                        self::VERIFICATION_LIFETIME_MINUTES
                    );
                    MailOutbox::envoyerLien(
                        $email,
                        'Vérification de votre adresse e-mail',
                        $this->url('/verification/confirmer?token=' . rawurlencode($token))
                    );
                    AuditLogModel::enregistrer(
                        (int) $user['id'],
                        'auth.email_verification_requested',
                        'user',
                        (int) $user['id']
                    );
                }
            }
        }

        $this->flash('success', self::VERIFICATION_RESPONSE);
        \Flight::redirect('/verification/renvoyer');
    }

    public function confirmEmailForm(): void
    {
        $token = \Flight::request()->query->token;
        $token = is_string($token) ? $token : '';
        $valide = (new AccountTokenModel())->isValid($token, AccountTokenModel::EMAIL_VERIFICATION);
        \Flight::render('pages/confirm-email.twig', [
            'title' => 'Confirmer l’adresse e-mail',
            'token' => $token,
            'tokenValide' => $valide,
        ]);
    }

    public function confirmEmail(): void
    {
        $this->requireCsrf();
        $token = \Flight::request()->data->token;
        $token = is_string($token) ? $token : '';
        $userId = (new AccountTokenModel())->verifyEmail($token);
        if ($userId === null) {
            $this->flash('error', 'Ce lien est invalide, expiré ou déjà utilisé. Demandez un nouveau lien.');
            \Flight::redirect('/verification/renvoyer');
            return;
        }

        AuditLogModel::enregistrer($userId, 'auth.email_verified', 'user', $userId);
        $this->flash('success', 'Votre adresse e-mail est vérifiée. Vous pouvez vous connecter.');
        \Flight::redirect('/connexion');
    }

    private function url(string $path): string
    {
        $baseUrl = getenv('TAXI_BROUSSE_BASE_URL');
        if (!is_string($baseUrl) || $baseUrl === '') {
            $baseUrl = 'http://127.0.0.1:8000';
        }

        return rtrim($baseUrl, '/') . $path;
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function requireCsrf(): void
    {
        $token = (string) \Flight::request()->data->csrf_token;
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            \Flight::halt(403, 'Requête invalide. Actualisez la page et réessayez.');
        }
    }
}
