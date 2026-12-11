<?php

if (($argv[1] ?? '') !== '--worker') {
    $databasePath = sys_get_temp_dir()
        . DIRECTORY_SEPARATOR
        . 'taxi-brousse-level3-migration-'
        . bin2hex(random_bytes(6))
        . '.sqlite';
    $process = proc_open(
        [PHP_BINARY, __FILE__, '--worker', $databasePath],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        dirname(__DIR__)
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start the migration test worker.');
    }

    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    foreach ([$databasePath, $databasePath . '-journal', $databasePath . '-wal', $databasePath . '-shm'] as $file) {
        if (is_file($file) && !unlink($file)) {
            throw new RuntimeException('Unable to remove the temporary migration database.');
        }
    }
    if ($exitCode !== 0) {
        fwrite(STDERR, $stderr);
        exit($exitCode);
    }

    echo $stdout;
    exit(0);
}

$databasePath = $argv[2] ?? '';
if ($databasePath === '') {
    throw new RuntimeException('The migration test worker requires a database path.');
}
putenv('TAXI_BROUSSE_DB_PATH=' . $databasePath);
putenv('TAXI_BROUSSE_SECRET=migration-test-secret');
require dirname(__DIR__) . '/vendor/autoload.php';

function assertMigration(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$legacy = new PDO('sqlite:' . $databasePath);
$legacy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$legacy->exec(
    'CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        nom TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT \'utilisateur\',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )'
);
$statement = $legacy->prepare(
    'INSERT INTO users (nom, email, password_hash, role)
    VALUES (:nom, :email, :password_hash, :role)'
);
$statement->execute([
    'nom' => 'Ancien administrateur',
    'email' => 'old-admin@example.test',
    'password_hash' => password_hash('OldAdminPassword123!', PASSWORD_DEFAULT),
    'role' => 'administrateur',
]);
$legacy = null;

$connection = App\Database\Database::getConnection();
$account = (new App\Models\UserModel())->findById(1);
assertMigration(
    $account !== null && $account['email_verified_at'] !== null,
    'Les comptes existants doivent rester utilisables après la migration.'
);
assertMigration(
    $account['pending_email'] === null,
    'Les comptes existants doivent recevoir le nouveau champ pending_email.'
);
$columns = $connection->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
assertMigration(
    in_array('email_verified_at', $columns, true)
        && in_array('pending_email', $columns, true),
    'La migration doit ajouter les deux colonnes de suivi e-mail.'
);
echo "Database migration checks passed.\n";
