<?php

namespace App\Models;

use App\Database\Database;

final class UserModel
{
    public function findByEmail(string $email): ?array
    {
        $statement = Database::getConnection()->prepare('SELECT * FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        return $statement->fetch() ?: null;
    }

    public function create(string $name, string $email, string $password): void
    {
        $statement = Database::getConnection()->prepare(
            "INSERT INTO users (nom, email, password_hash, role) VALUES (:nom, :email, :password_hash, 'utilisateur')"
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }
}
