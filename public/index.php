<?php

require dirname(__DIR__) . '/vendor/autoload.php';

session_start();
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
    ], $data));
});

require dirname(__DIR__) . '/routes/web.php';

Flight::start();
