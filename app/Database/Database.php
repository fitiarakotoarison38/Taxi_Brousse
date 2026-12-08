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

        self::$connection = $connection;

        return self::$connection;
    }
}
