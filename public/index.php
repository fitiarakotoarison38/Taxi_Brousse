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
    echo $twig->render($template, array_merge([
        'currentUser' => $_SESSION['user'] ?? null,
        'flash' => $flash,
        'csrfToken' => $_SESSION['csrf_token'],
        'currentPath' => parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/',
    ], $data));
});

Flight::before('start', static function (): void {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if (in_array($requestPath, ['/connexion', '/inscription'], true)
        || isset($_SESSION['user'])
    ) {
        return;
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
