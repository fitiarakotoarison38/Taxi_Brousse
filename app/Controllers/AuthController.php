<?php

namespace App\Controllers;

use App\Models\UserModel;

final class AuthController
{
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
        $users->create($name, $email, $password);
        $this->flash('success', 'Compte créé. Vous pouvez maintenant vous connecter.');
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
            $this->flash('error', 'E-mail ou mot de passe incorrect.');
            \Flight::redirect('/connexion');
            return;
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int) $user['id'], 'nom' => $user['nom'], 'role' => $user['role']];
        $this->flash('success', 'Bienvenue, ' . $user['nom'] . ' !');
        \Flight::redirect('/passagers');
    }

    public function logout(): void
    {
        $this->requireCsrf();
        unset($_SESSION['user']);
        session_regenerate_id(true);
        $this->flash('success', 'Vous êtes déconnecté.');
        \Flight::redirect('/');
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
