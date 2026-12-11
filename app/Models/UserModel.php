<?php

namespace App\Models;

use App\Database\Database;

final class UserModel
{
    public function findByEmail(string $email): ?array
    {
        $statement = Database::getConnection()->prepare(
            'SELECT id, nom, email, password_hash, role, email_verified_at
            FROM users WHERE email = :email'
        );
        $statement->execute(['email' => $email]);
        return $statement->fetch() ?: null;
    }

    public function create(string $name, string $email, string $password): int
    {
        $statement = Database::getConnection()->prepare(
            "INSERT INTO users (nom, email, password_hash, role) VALUES (:nom, :email, :password_hash, 'utilisateur')"
        );
        $statement->execute([
            'nom' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return (int) Database::getConnection()->lastInsertId();
    }

    public function findById(int $id): ?array
    {
        $statement = Database::getConnection()->prepare(
            'SELECT id, nom, email, role, email_verified_at, pending_email
            FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);

        return $statement->fetch() ?: null;
    }

    public function findPasswordHashById(int $id): ?string
    {
        $statement = Database::getConnection()->prepare(
            'SELECT password_hash FROM users WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
        $hash = $statement->fetchColumn();

        return is_string($hash) ? $hash : null;
    }

    public function markEmailVerified(int $id): void
    {
        $statement = Database::getConnection()->prepare(
            'UPDATE users SET email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP)
            WHERE id = :id'
        );
        $statement->execute(['id' => $id]);
    }

    public function setPendingEmail(int $id, string $email): bool
    {
        $connection = Database::getConnection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare(
                'SELECT 1 FROM users
                WHERE id <> :id
                    AND (
                        email = :email COLLATE NOCASE
                        OR pending_email = :pending_email COLLATE NOCASE
                    )
                LIMIT 1'
            );
            $statement->execute([
                'id' => $id,
                'email' => $email,
                'pending_email' => $email,
            ]);
            if ($statement->fetchColumn() !== false) {
                $connection->commit();
                return false;
            }

            $statement = $connection->prepare(
                'UPDATE users SET pending_email = :email WHERE id = :id'
            );
            $statement->execute(['id' => $id, 'email' => $email]);
            $updated = $statement->rowCount() === 1;
            $connection->commit();

            return $updated;
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    public function updatePassword(int $id, string $password): void
    {
        $statement = Database::getConnection()->prepare(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public function changeRole(int $id, string $role): ?string
    {
        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            return null;
        }

        $connection = Database::getConnection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare('SELECT role FROM users WHERE id = :id');
            $statement->execute(['id' => $id]);
            $currentRole = $statement->fetchColumn();
            if (!is_string($currentRole)) {
                $connection->commit();
                return null;
            }

            if ($currentRole !== $role) {
                if ($currentRole === 'administrateur' && $role !== 'administrateur') {
                    $administrators = (int) $connection->query(
                        "SELECT COUNT(*) FROM users WHERE role = 'administrateur'"
                    )->fetchColumn();
                    if ($administrators <= 1) {
                        $connection->commit();
                        throw new \DomainException(
                            'Le dernier compte administrateur ne peut pas perdre ce rôle.'
                        );
                    }
                }
                $statement = $connection->prepare('UPDATE users SET role = :role WHERE id = :id');
                $statement->execute(['id' => $id, 'role' => $role]);
                AuditLogModel::enregistrer(
                    isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null,
                    'admin.user_role_changed',
                    'user',
                    $id,
                    ['from' => $currentRole, 'to' => $role]
                );
            }
            $connection->commit();

            return $currentRole;
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }
}
