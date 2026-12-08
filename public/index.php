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

App\Database\Database::getConnection();

$viewsPath = dirname(__DIR__) . '/app/Views';
Flight::set('flight.views.path', $viewsPath);

$twig = new \Twig\Environment(
    new \Twig\Loader\FilesystemLoader($viewsPath),
    ['autoescape' => 'html']
);

Flight::map('render', static function (string $template, array $data = []) use ($twig): void {
    echo $twig->render($template, $data);
});

require dirname(__DIR__) . '/routes/web.php';

Flight::start();
