<?php

namespace App\Database;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $configuredPath = getenv('TAXI_BROUSSE_DB_PATH');
        $databasePath = is_string($configuredPath) && $configuredPath !== ''
            ? $configuredPath
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database'
                . DIRECTORY_SEPARATOR . 'taxi_brousse.sqlite';
        $databaseDirectory = dirname($databasePath);
        if (!is_dir($databaseDirectory)
            && !mkdir($databaseDirectory, 0775, true)
            && !is_dir($databaseDirectory)
        ) {
            throw new RuntimeException('Unable to create the database directory.');
        }

        $schemaPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database'
            . DIRECTORY_SEPARATOR . 'schema.sql';
        $schema = file_get_contents($schemaPath);

        if ($schema === false) {
            throw new RuntimeException('Unable to read the SQLite schema.');
        }

        $connection = new PDO('sqlite:' . $databasePath);
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $connection->exec('PRAGMA foreign_keys = ON');
        self::ajouterColonneCommandeAvantSchema($connection);
        self::ajouterColonnesUtilisateur($connection);
        $connection->exec($schema);
        self::marquerComptesPreexistantsVerifies($connection);
        self::ajouterColonnesCorbeille($connection);
        self::initialiserHistoriqueCommandes($connection);
        self::migrerReservations($connection);
        $connection->exec(
            'CREATE INDEX IF NOT EXISTS idx_reservations_commande_id
            ON reservations(commande_id)'
        );

        self::$connection = $connection;

        return self::$connection;
    }

    private static function marquerComptesPreexistantsVerifies(PDO $connection): void
    {
        $connection->exec(
            'CREATE TABLE IF NOT EXISTS app_migrations (
                migration_key TEXT PRIMARY KEY,
                applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $migrationKey = 'existing_users_email_verified_v1';
        $statement = $connection->prepare(
            'SELECT 1 FROM app_migrations WHERE migration_key = :migration_key'
        );
        $statement->execute(['migration_key' => $migrationKey]);
        if ($statement->fetchColumn() !== false) {
            return;
        }

        $connection->beginTransaction();
        try {
            $connection->exec(
                'UPDATE users
                SET email_verified_at = COALESCE(email_verified_at, created_at, CURRENT_TIMESTAMP)'
            );
            $statement = $connection->prepare(
                'INSERT INTO app_migrations (migration_key) VALUES (:migration_key)'
            );
            $statement->execute(['migration_key' => $migrationKey]);
            $connection->commit();
        } catch (\Throwable $error) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $error;
        }
    }

    private static function initialiserHistoriqueCommandes(PDO $connection): void
    {
        $connection->exec(
            'INSERT INTO command_status_history
                (commande_id, ancien_statut, nouveau_statut, user_id, changed_at)
            SELECT commandes.id, NULL, commandes.statut, NULL, commandes.date_commande
            FROM commandes
            WHERE NOT EXISTS (
                SELECT 1
                FROM command_status_history
                WHERE command_status_history.commande_id = commandes.id
            )'
        );
    }

    private static function ajouterColonnesUtilisateur(PDO $connection): void
    {
        if (!self::tableExiste($connection, 'users')) {
            return;
        }
        if (!self::possedeColonne($connection, 'users', 'email_verified_at')) {
            $connection->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
        }
        if (!self::possedeColonne($connection, 'users', 'pending_email')) {
            $connection->exec('ALTER TABLE users ADD COLUMN pending_email TEXT COLLATE NOCASE');
        }
    }

    private static function ajouterColonneCommandeAvantSchema(PDO $connection): void
    {
        $tableExiste = $connection->query(
            "SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'reservations'"
        )->fetchColumn();
        if ($tableExiste === false) {
            return;
        }

        $colonnes = $connection->query('PRAGMA table_info(reservations)')->fetchAll();
        foreach ($colonnes as $colonne) {
            if ($colonne['name'] === 'commande_id') {
                return;
            }
        }

        $connection->exec(
            'ALTER TABLE reservations
            ADD COLUMN commande_id INTEGER REFERENCES commandes(id) ON DELETE RESTRICT'
        );
    }

    private static function ajouterColonnesCorbeille(PDO $connection): void
    {
        if (!self::possedeColonne($connection, 'commandes', 'supprimee_le')) {
            $connection->exec('ALTER TABLE commandes ADD COLUMN supprimee_le TEXT');
        }
        if (!self::possedeColonne($connection, 'commandes', 'statut_avant_corbeille')) {
            $connection->exec(
                'ALTER TABLE commandes
                ADD COLUMN statut_avant_corbeille TEXT
                    CHECK (statut_avant_corbeille IS NULL
                        OR statut_avant_corbeille IN (\'en_attente\', \'confirmee\', \'annulee\'))'
            );
        }
        if (!self::possedeColonne($connection, 'reservations', 'statut_avant_corbeille')) {
            $connection->exec(
                'ALTER TABLE reservations
                ADD COLUMN statut_avant_corbeille TEXT
                    CHECK (statut_avant_corbeille IS NULL
                        OR statut_avant_corbeille IN (\'en_attente\', \'confirmee\', \'annulee\'))'
            );
        }
    }

    private static function possedeColonne(PDO $connection, string $table, string $nom): bool
    {
        $colonnes = $connection->query('PRAGMA table_info(' . $table . ')')->fetchAll();
        foreach ($colonnes as $colonne) {
            if ($colonne['name'] === $nom) {
                return true;
            }
        }

        return false;
    }

    private static function tableExiste(PDO $connection, string $table): bool
    {
        $requete = $connection->prepare(
            'SELECT 1 FROM sqlite_master WHERE type = \'table\' AND name = :name'
        );
        $requete->execute(['name' => $table]);

        return $requete->fetchColumn() !== false;
    }

    private static function migrerReservations(PDO $connection): void
    {
        if (!self::possedeContrainteUniquePlace($connection)) {
            return;
        }

        $connection->exec('PRAGMA foreign_keys = OFF');
        try {
            $connection->beginTransaction();
            $connection->exec('DROP TABLE IF EXISTS reservations_nouvelle');
            $connection->exec(
                'CREATE TABLE reservations_nouvelle (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    commande_id INTEGER REFERENCES commandes(id) ON DELETE RESTRICT,
                    trajet_id INTEGER NOT NULL REFERENCES trajets(id) ON DELETE RESTRICT,
                    passager_id INTEGER NOT NULL REFERENCES passagers(id) ON DELETE RESTRICT,
                    numero_place INTEGER NOT NULL CHECK (numero_place > 0),
                    statut TEXT NOT NULL DEFAULT \'en_attente\'
                        CHECK (statut IN (\'en_attente\', \'confirmee\', \'annulee\')),
                    date_reservation TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    statut_avant_corbeille TEXT
                        CHECK (statut_avant_corbeille IS NULL
                            OR statut_avant_corbeille IN (\'en_attente\', \'confirmee\', \'annulee\'))
                )'
            );
            $connection->exec(
                'INSERT INTO reservations_nouvelle
                    (id, commande_id, trajet_id, passager_id, numero_place, statut, date_reservation, statut_avant_corbeille)
                SELECT
                    id, commande_id, trajet_id, passager_id, numero_place, statut, date_reservation, statut_avant_corbeille
                FROM reservations'
            );
            $connection->exec('DROP TABLE reservations');
            $connection->exec('ALTER TABLE reservations_nouvelle RENAME TO reservations');
            $connection->exec(
                'CREATE INDEX idx_reservations_passager_id ON reservations(passager_id)'
            );
            $connection->exec(
                'CREATE INDEX idx_reservations_commande_id ON reservations(commande_id)'
            );
            $connection->exec(
                'CREATE UNIQUE INDEX idx_reservations_place_active
                ON reservations(trajet_id, numero_place)
                WHERE statut <> \'annulee\''
            );
            $connection->commit();
        } finally {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            $connection->exec('PRAGMA foreign_keys = ON');
        }
    }

    private static function possedeContrainteUniquePlace(PDO $connection): bool
    {
        $indexes = $connection->query('PRAGMA index_list(reservations)')->fetchAll();
        foreach ($indexes as $index) {
            if ((int) $index['unique'] !== 1 || ($index['origin'] ?? null) !== 'u') {
                continue;
            }

            $nomIndex = str_replace('"', '""', $index['name']);
            $colonnes = $connection->query(
                'PRAGMA index_info("' . $nomIndex . '")'
            )->fetchAll(PDO::FETCH_COLUMN, 2);
            if ($colonnes === ['trajet_id', 'numero_place']) {
                return true;
            }
        }

        return false;
    }
}
