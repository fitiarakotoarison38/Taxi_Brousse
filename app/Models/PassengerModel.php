<?php

namespace App\Models;

use App\Database\Database;

final class PassengerModel
{
    public function all(): array
    {
        return Database::getConnection()
            ->query('SELECT id, nom, telephone FROM passagers ORDER BY nom')
            ->fetchAll();
    }
}
