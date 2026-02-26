<?php
declare(strict_types=1);

class Database
{
    private static ?PDO $instance = null;

    public static function getInstance(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $envPath = __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . '.env';
        if (!file_exists($envPath)) {
            throw new RuntimeException('.env file not found.');
        }

        $config = parse_ini_file($envPath, false, INI_SCANNER_RAW);
        if ($config === false) {
            throw new RuntimeException('Unable to parse .env file.');
        }

        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $config['DB_HOST'], $config['DB_NAME']);

        try {
            self::$instance = new PDO($dsn, $config['DB_USER'], $config['DB_PASS'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false,
            ]);
        } catch (PDOException $exception) {
            error_log('Database connection error: ' . $exception->getMessage());
            throw new RuntimeException('Could not connect to database.');
        }

        return self::$instance;
    }
}
