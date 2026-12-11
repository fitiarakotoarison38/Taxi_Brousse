<?php

namespace App\Support;

use RuntimeException;

final class MailOutbox
{
    public static function envoyerLien(string $email, string $sujet, string $url): void
    {
        $configuredDirectory = getenv('TAXI_BROUSSE_STORAGE_PATH');
        $directory = is_string($configuredDirectory) && $configuredDirectory !== ''
            ? $configuredDirectory
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage';
        if (!is_dir($directory)
            && !mkdir($directory, 0700, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException('Unable to create the private mail outbox.');
        }

        $path = $directory . DIRECTORY_SEPARATOR . 'mail-outbox.jsonl';
        $entry = json_encode([
            'created_at' => gmdate('c'),
            'to' => $email,
            'subject' => $sujet,
            'url' => $url,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) . PHP_EOL;

        if (file_put_contents($path, $entry, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Unable to write the private mail outbox.');
        }
        @chmod($path, 0600);
    }
}
