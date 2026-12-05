<?php

namespace App\Helpers;

use Medoo\Medoo as MedooDB;
use PDO;
use InvalidArgumentException;
use RuntimeException;
use function _\get;

class DB
{
    public ?MedooDB $db = null;

    public function __construct()
    {
        $database = get($_ENV, 'DB_DATABASE');

        if (empty($database)) {
            return;
        }

        $this->db = new MedooDB([
            // Required configuration.
            'type'     => 'mysql',
            'host'     => get($_ENV, 'DB_HOST') ?: 'localhost',
            'database' => $database,
            'username' => get($_ENV, 'DB_USERNAME'),
            'password' => get($_ENV, 'DB_PASSWORD'),

            // Optional configuration.
            'charset'   => get($_ENV, 'DB_CHARSET') ?: 'utf8mb4',
            'collation' => get($_ENV, 'DB_COLLATION') ?: 'utf8mb4_unicode_ci',
            'port'      => (int) (get($_ENV, 'DB_PORT') ?: 3306),
            'prefix'    => get($_ENV, 'DB_PREFIX') ?: '',
            'logging'   => (bool) (get($_ENV, 'DB_LOGGING') ?: false),

            // Error handling.
            'error' => PDO::ERRMODE_EXCEPTION,
        ]);

        $this->setTimezone();
    }

    /**
     * Configure MySQL session timezone.
     */
    private function setTimezone(): void
    {
        $timezone = get($_ENV, 'MYSQL_TIMEZONE', '+00:00');

        if (
            !preg_match(
                '/^(?:[+-](?:0\d|1[0-4]):[0-5]\d|SYSTEM)$/',
                $timezone
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid MySQL timezone configuration: ' . $timezone
            );
        }

        $this->db->pdo->exec("SET time_zone = '$timezone'");
    }

    /**
     * Get all column names from a table.
     *
     * Returns columns in the format:
     * ['t1.id', 't1.name', 't1.email']
     */
    public function get_columns(string $table): array
    {
        if ($this->db === null) {
            throw new RuntimeException('Database connection is not initialized.');
        }

        // Validate table identifier.
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            throw new InvalidArgumentException('Invalid table name.');
        }

        $columns = $this->db
            ->query("SHOW COLUMNS FROM `{$table}`")
            ->fetchAll(PDO::FETCH_COLUMN);

        return array_map(
            fn(string $column): string => "t1.{$column}",
            $columns
        );
    }
}
