<?php

namespace App\Models;

use App\Database\Database;
use PDO;
use RuntimeException;

final class AccountTokenModel
{
    public const PASSWORD_RESET = 'password_reset';
    public const EMAIL_VERIFICATION = 'email_verification';

    public function canRequest(string $email, string $purpose, int $maximum = 3): bool
    {
        if (!in_array($purpose, [self::PASSWORD_RESET, self::EMAIL_VERIFICATION], true)) {
            throw new RuntimeException('Unsupported account token purpose.');
        }

        $connection = Database::getConnection();
        $emailHash = \App\Support\SecretKey::emailFingerprint($email);
        $connection->exec('BEGIN IMMEDIATE');
        try {
            $connection->exec(
                'DELETE FROM account_token_requests
                WHERE requested_at < datetime(\'now\', \'-1 day\')'
            );
            $statement = $connection->prepare(
                'SELECT COUNT(*)
                FROM account_token_requests
                WHERE email_hash = :email_hash
                    AND purpose = :purpose
                    AND requested_at >= datetime(\'now\', \'-1 hour\')'
            );
            $statement->execute([
                'email_hash' => $emailHash,
                'purpose' => $purpose,
            ]);
            if ((int) $statement->fetchColumn() >= $maximum) {
                $connection->commit();
                return false;
            }

            $statement = $connection->prepare(
                'INSERT INTO account_token_requests (email_hash, purpose)
                VALUES (:email_hash, :purpose)'
            );
            $statement->execute([
                'email_hash' => $emailHash,
                'purpose' => $purpose,
            ]);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }

        return true;
    }

    public function cancelPendingEmailChange(int $userId): void
    {
        $statement = Database::getConnection()->prepare(
            'UPDATE account_tokens
            SET used_at = CURRENT_TIMESTAMP
            WHERE user_id = :user_id
                AND purpose = :purpose
                AND used_at IS NULL'
        );
        $statement->execute([
            'user_id' => $userId,
            'purpose' => self::EMAIL_VERIFICATION,
        ]);
    }

    public function issue(int $userId, string $purpose, int $lifetimeMinutes): string
    {
        if (!in_array($purpose, [self::PASSWORD_RESET, self::EMAIL_VERIFICATION], true)) {
            throw new RuntimeException('Unsupported account token purpose.');
        }

        $token = bin2hex(random_bytes(32));
        $connection = Database::getConnection();
        $connection->beginTransaction();
        try {
            $statement = $connection->prepare(
                'UPDATE account_tokens SET used_at = CURRENT_TIMESTAMP
                WHERE user_id = :user_id AND purpose = :purpose AND used_at IS NULL'
            );
            $statement->execute(['user_id' => $userId, 'purpose' => $purpose]);

            $statement = $connection->prepare(
                'INSERT INTO account_tokens (user_id, purpose, token_hash, expires_at)
                VALUES (:user_id, :purpose, :token_hash, :expires_at)'
            );
            $statement->execute([
                'user_id' => $userId,
                'purpose' => $purpose,
                'token_hash' => hash('sha256', $token),
                'expires_at' => gmdate('Y-m-d H:i:s', time() + $lifetimeMinutes * 60),
            ]);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }

        return $token;
    }

    public function isValid(string $token, string $purpose): bool
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)
            || !in_array($purpose, [self::PASSWORD_RESET, self::EMAIL_VERIFICATION], true)
        ) {
            return false;
        }

        return $this->findValidToken($token, $purpose) !== null;
    }

    public function verifyEmail(string $token): ?int
    {
        return $this->consumeAndUpdate(
            $token,
            self::EMAIL_VERIFICATION,
            'UPDATE users
            SET email = COALESCE(pending_email, email),
                pending_email = NULL,
                email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP)
            WHERE id = :user_id'
        );
    }

    public function resetPassword(string $token, string $password): ?int
    {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        return $this->consumeAndUpdate(
            $token,
            self::PASSWORD_RESET,
            'UPDATE users SET password_hash = :password_hash WHERE id = :user_id',
            ['password_hash' => $passwordHash]
        );
    }

    private function consumeAndUpdate(
        string $token,
        string $purpose,
        string $updateSql,
        array $extraParameters = []
    ): ?int {
        $connection = Database::getConnection();
        $connection->beginTransaction();
        try {
            $row = $this->findValidToken($token, $purpose);
            if ($row === null) {
                $connection->commit();
                return null;
            }

            $statement = $connection->prepare($updateSql);
            $statement->execute(array_merge(['user_id' => $row['user_id']], $extraParameters));
            if ($statement->rowCount() !== 1) {
                $connection->rollBack();
                return null;
            }

            $statement = $connection->prepare(
                'UPDATE account_tokens SET used_at = CURRENT_TIMESTAMP
                WHERE id = :id AND used_at IS NULL'
            );
            $statement->execute(['id' => $row['id']]);
            if ($statement->rowCount() !== 1) {
                $connection->rollBack();
                return null;
            }

            $connection->commit();
            return (int) $row['user_id'];
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    private function findValidToken(string $token, string $purpose): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)
            || !in_array($purpose, [self::PASSWORD_RESET, self::EMAIL_VERIFICATION], true)
        ) {
            return null;
        }

        $statement = Database::getConnection()->prepare(
            'SELECT id, user_id
            FROM account_tokens
            WHERE token_hash = :token_hash
                AND purpose = :purpose
                AND used_at IS NULL
                AND expires_at > CURRENT_TIMESTAMP'
        );
        $statement->execute([
            'token_hash' => hash('sha256', $token),
            'purpose' => $purpose,
        ]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }
}
