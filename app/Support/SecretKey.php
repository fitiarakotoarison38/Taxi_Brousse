<?php

namespace App\Support;

use RuntimeException;

final class SecretKey
{
    private static ?string $value = null;

    public static function get(): string
    {
        if (self::$value !== null) {
            return self::$value;
        }

        $configured = getenv('TAXI_BROUSSE_SECRET');
        if (is_string($configured) && $configured !== '') {
            self::$value = $configured;
            return self::$value;
        }

        $configuredDirectory = getenv('TAXI_BROUSSE_STORAGE_PATH');
        $directory = is_string($configuredDirectory) && $configuredDirectory !== ''
            ? $configuredDirectory
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage';
        if (!is_dir($directory)
            && !mkdir($directory, 0700, true)
            && !is_dir($directory)
        ) {
            throw new RuntimeException('Unable to create the private storage directory.');
        }

        $path = $directory . DIRECTORY_SEPARATOR . '.app_secret';
        if (is_file($path)) {
            $secret = file_get_contents($path);
            if ($secret === false || strlen($secret) < 32) {
                throw new RuntimeException('The local application secret is invalid.');
            }
            self::$value = $secret;
            return self::$value;
        }

        $secret = random_bytes(32);
        if (file_put_contents($path, $secret, LOCK_EX) === false) {
            throw new RuntimeException('Unable to save the local application secret.');
        }
        @chmod($path, 0600);
        self::$value = $secret;

        return self::$value;
    }

    public static function emailFingerprint(string $email): string
    {
        return hash_hmac('sha256', strtolower(trim($email)), self::get());
    }
}
