<?php

namespace App\Models;

use App\Database\Database;
use DomainException;
use PDO;

final class UserPreferenceModel
{
    private PDO $connexion;

    public function __construct()
    {
        $this->connexion = Database::getConnection();
    }

    public function obtenir(int $userId): array
    {
        $statement = $this->connexion->prepare(
            'SELECT locale, notifications_enabled
            FROM user_preferences
            WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $preferences = $statement->fetch();

        return $preferences === false
            ? ['locale' => 'fr', 'notifications_enabled' => 1]
            : [
                'locale' => $preferences['locale'],
                'notifications_enabled' => (int) $preferences['notifications_enabled'] === 1,
            ];
    }

    public function enregistrer(int $userId, string $locale, bool $notificationsEnabled): void
    {
        if (!in_array($locale, ['fr', 'en'], true)) {
            throw new DomainException('La langue sélectionnée n’est pas prise en charge.');
        }
        $statement = $this->connexion->prepare(
            'INSERT INTO user_preferences (user_id, locale, notifications_enabled, updated_at)
            VALUES (:user_id, :locale, :notifications_enabled, CURRENT_TIMESTAMP)
            ON CONFLICT(user_id) DO UPDATE SET
                locale = excluded.locale,
                notifications_enabled = excluded.notifications_enabled,
                updated_at = CURRENT_TIMESTAMP'
        );
        $statement->execute([
            'user_id' => $userId,
            'locale' => $locale,
            'notifications_enabled' => $notificationsEnabled ? 1 : 0,
        ]);
    }
}
