<?php
/**
 * config/database.php
 * Koneksi PDO ke PostgreSQL & load konfigurasi environment (.env).
 */

declare(strict_types=1);

/**
 * Memuat variabel dari file .env di root project ke $_ENV (jika ada).
 */
function loadEnv(string $envPath): void
{
    static $loaded = false;
    if ($loaded || !is_file($envPath) || !is_readable($envPath)) {
        $loaded = true;
        return;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        $loaded = true;
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $parts = explode('=', $trimmed, 2);
        if (count($parts) !== 2) {
            continue;
        }

        $name = trim($parts[0]);
        $value = trim($parts[1]);

        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }

        if ($name !== '' && !array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
        }
    }

    $loaded = true;
}

/**
 * Mengambil nilai environment variable.
 */
function env(string $key, ?string $default = null): ?string
{
    loadEnv(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }

    $val = getenv($key);
    return $val !== false ? $val : $default;
}

/**
 * Mengembalikan instance PDO PostgreSQL (singleton per request).
 */
function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '5432');
    $dbname = env('DB_NAME', 'php_email_db');
    $user = env('DB_USER', 'postgres');
    $pass = env('DB_PASS', '');

    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbname);

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
