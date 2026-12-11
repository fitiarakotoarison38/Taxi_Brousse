<?php

namespace App\Controllers;

use App\Database\Database;
use App\Support\Authorization;

final class AdminController
{
    public function index(): void
    {
        Authorization::requireRole('administrateur');
        $users = Database::getConnection()
            ->query('SELECT nom, email, role, created_at FROM users ORDER BY nom')
            ->fetchAll();
        \Flight::render('pages/admin.twig', ['title' => 'Administration', 'users' => $users]);
    }
}
