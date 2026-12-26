<?php

namespace App;

use PDO;
<<<<<<< HEAD
use PDOException;
use RuntimeException;
=======
>>>>>>> upstream/master

class Database
{
    private static ?self $instance = null;
    private PDO $connection;

    private function __construct()
    {
<<<<<<< HEAD
        $config = require __DIR__ . '/../config/config.local.php';
        $host = $config['mysql_host'] ?? getenv('AGROMARKET_MYSQL_HOST') ?: '127.0.0.1';
        $database = $config['mysql_database'] ?? getenv('AGROMARKET_MYSQL_DATABASE') ?: 'agromarket';
        $username = $config['mysql_username'] ?? getenv('AGROMARKET_MYSQL_USERNAME') ?: 'root';
        $password = $config['mysql_password'] ?? getenv('AGROMARKET_MYSQL_PASSWORD') ?: '';

        if (empty($host) || empty($database) || empty($username)) {
            throw new RuntimeException('Database configuration is incomplete in config/config.local.php.');
        }

        try {
            $dsn = "mysql:host={$host};dbname={$database};charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ];

            // Backward compatible found rows attribute for PHP 8.1 - 8.5
            if (defined('Pdo\\MySql::ATTR_FOUND_ROWS')) {
                $options[\Pdo\MySql::ATTR_FOUND_ROWS] = true;
            } elseif (defined('PDO::MYSQL_ATTR_FOUND_ROWS')) {
                $options[PDO::MYSQL_ATTR_FOUND_ROWS] = true;
            }

            $this->connection = new PDO($dsn, $username, $password, $options);
            $this->connection->exec("SET time_zone = '+00:00'");
        } catch (PDOException $exception) {
            throw new RuntimeException('MySQL connection failed. Check database settings and permissions.', 0, $exception);
        }
=======
        $this->connection = \getDB();
>>>>>>> upstream/master
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private function __clone() {}
}
