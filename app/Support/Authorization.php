<?php

namespace App\Support;

final class Authorization
{
    public static function requireLogin(): array
    {
        if (!isset($_SESSION['user'])) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Connectez-vous pour accéder à cette page.'];
            \Flight::redirect('/connexion');
            exit;
        }

        return $_SESSION['user'];
    }

    public static function requireRole(string ...$roles): array
    {
        $user = self::requireLogin();
        if (!in_array($user['role'], $roles, true)) {
            \Flight::halt(403, 'Accès refusé : votre rôle ne permet pas cette action.');
        }

        return $user;
    }
}
