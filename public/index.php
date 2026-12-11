<?php

require dirname(__DIR__) . '/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

App\Database\Database::getConnection();

$viewsPath = dirname(__DIR__) . '/app/Views';
Flight::set('flight.views.path', $viewsPath);

$twig = new \Twig\Environment(
    new \Twig\Loader\FilesystemLoader($viewsPath),
    ['autoescape' => 'html']
);

Flight::map('render', static function (string $template, array $data = []) use ($twig): void {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $preferences = ['locale' => 'fr', 'notifications_enabled' => 1];
    if (isset($_SESSION['user']['id'])) {
        $preferences = (new App\Models\UserPreferenceModel())->obtenir((int) $_SESSION['user']['id']);
    }
    echo $twig->render($template, array_merge([
        'currentUser' => $_SESSION['user'] ?? null,
        'flash' => $flash,
        'csrfToken' => $_SESSION['csrf_token'],
        'currentPath' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
        'locale' => $preferences['locale'],
        'notificationsEnabled' => $preferences['notifications_enabled'],
    ], $data));
});

Flight::before('start', static function (): void {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $routesPubliques = [
        '/connexion',
        '/inscription',
        '/mot-de-passe/oublie',
        '/mot-de-passe/reinitialiser',
        '/verification/renvoyer',
        '/verification/confirmer',
    ];
    if (in_array($requestPath, $routesPubliques, true)) {
        return;
    }

    if (isset($_SESSION['user']['id'])) {
        $user = (new App\Models\UserModel())->findById((int) $_SESSION['user']['id']);
        if ($user !== null && $user['email_verified_at'] !== null) {
            $_SESSION['user']['nom'] = $user['nom'];
            $_SESSION['user']['role'] = $user['role'];
            return;
        }

        unset($_SESSION['user']);
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Vérifiez votre adresse e-mail avant d’accéder à l’application.',
        ];
        Flight::redirect('/verification/renvoyer');
        exit;
    }

    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Connectez-vous pour accéder à cette page.',
    ];
    Flight::redirect('/connexion');
    exit;
});

require dirname(__DIR__) . '/routes/web.php';

Flight::start();
