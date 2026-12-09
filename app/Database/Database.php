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

        $databaseDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database';
        if (!is_dir($databaseDirectory)
            && !mkdir($databaseDirectory, 0775, true)
            && !is_dir($databaseDirectory)
        ) {
            throw new RuntimeException('Unable to create the database directory.');
        }

        $databasePath = $databaseDirectory . DIRECTORY_SEPARATOR . 'taxi_brousse.sqlite';
        $schemaPath = $databaseDirectory . DIRECTORY_SEPARATOR . 'schema.sql';
        $schema = file_get_contents($schemaPath);

        if ($schema === false) {
            throw new RuntimeException('Unable to read the SQLite schema.');
        }

        $connection = new PDO('sqlite:' . $databasePath);
        $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $connection->exec('PRAGMA foreign_keys = ON');
        $connection->exec($schema);
        self::ajouterColonneCommandeAuxReservations($connection);
        $connection->exec(
            'CREATE INDEX IF NOT EXISTS idx_reservations_commande_id
            ON reservations(commande_id)'
        );

        self::$connection = $connection;

        return self::$connection;
    }

    private static function ajouterColonneCommandeAuxReservations(PDO $connection): void
    {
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
}
