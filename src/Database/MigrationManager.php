<?php

namespace App\Database;

use App\Helpers\DB;
use RuntimeException;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use PDO;

class MigrationManager extends DB
{
    protected string $migrationTable = 'migrations';

    protected string $migrationPath = __DIR__ . '/Tables/*.php';

    protected bool $force;

    public function __construct(bool $force = false)
    {
        parent::__construct();

        $this->force = $force;
    }

    /**
     * Browser entry point.
     */
    public function index(Request $request, Response $response, array $args): Response
    {
        try {
            $params = $request->getQueryParams();

            $this->force = filter_var(
                $params['force'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            );

            $report = $this->run();

            $html = '<h3>Migration Report</h3><ul>';

            foreach ($report as $message) {
                $html .= '<li>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</li>';
            }

            $html .= '</ul>';

            $response->getBody()->write($html);

            return $response;

        } catch (\Throwable $e) {
            $response->getBody()->write(
                '<strong>Migration failed:</strong> ' .
                htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
            );

            return $response->withStatus(500);
        }
    }

    /**
     * Execute migrations.
     */
    public function run(): array
    {
        $report = [];

        if ($this->force) {
            $this->resetMigrations();
            $report[] = 'Migration history reset.';
        }

        $this->createMigrationTable();

        $files = glob($this->migrationPath) ?: [];

        sort($files);

        foreach ($files as $file) {

            $migration = require $file;

            if (!is_array($migration)) {
                continue;
            }

            $table = $migration['table'] ?? null;
            $version = (int) ($migration['version'] ?? 1);
            $filename = basename($file);

            if (!$table) {
                $report[] = "{$filename}: Skipped (table not defined).";
                continue;
            }

            $executedVersion = $this->db->get(
                $this->migrationTable,
                'version',
                [
                    'type' => 'migration',
                    'filename' => $filename,
                ]
            );

            if ($executedVersion !== null && (int) $executedVersion >= $version) {
                $report[] = "{$table}: Already up to date (v{$executedVersion}).";
                continue;
            }

            try {

                $this->runMigration($migration);

                $this->db->delete($this->migrationTable, [
                    'type' => 'migration',
                    'filename' => $filename,
                ]);

                $this->db->insert($this->migrationTable, [
                    'type' => 'migration',
                    'filename' => $filename,
                    'version' => $version,
                    'executed_at' => date('Y-m-d H:i:s'),
                ]);

                $report[] = "{$table}: Migration successful (v{$version}).";

            } catch (\Throwable $e) {
                throw new RuntimeException(
                    "{$filename}: " . $e->getMessage(),
                    0,
                    $e
                );
            }
        }

        return $report;
    }

    /**
     * Create migration history table.
     */
    protected function createMigrationTable(): void
    {
        if ($this->tableExists($this->migrationTable)) {
            return;
        }

        $this->db->create($this->migrationTable, [
            'id' => ['INT', 'NOT NULL', 'AUTO_INCREMENT', 'PRIMARY KEY'],
            'type' => ['VARCHAR(20)', 'NOT NULL'],
            'filename' => ['VARCHAR(255)', 'NOT NULL'],
            'version' => ['INT', 'NOT NULL'],
            'executed_at' => ['DATETIME', 'NOT NULL'],
            'UNIQUE KEY migration_unique (type, filename)',
        ]);
    }

    /**
     * Reset migration history and tables.
     */
    protected function resetMigrations(): void
    {
        $tables = $this->db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            $this->db->drop($table);
        }
    }

    /**
     * Execute a single migration.
     */
    protected function runMigration(array $migration): void
    {
        $table = $migration['table'];

        if (!$this->tableExists($table)) {

            if (empty($migration['columns'])) {
                throw new RuntimeException(
                    "Table {$table} does not exist and has no columns definition."
                );
            }

            $this->createTable(
                $table,
                $migration['columns'],
                $migration['indexes'] ?? []
            );

            return;
        }

        // Alter existing columns.
        $alter = $migration['alter'] ?? [];

        foreach (($alter['update'] ?? []) as $column => $definition) {
            $this->updateColumn($table, $column, $definition);
        }

        // Add new columns.
        foreach (($alter['create'] ?? []) as $column => $definition) {
            $this->addColumn($table, $column, $definition);
        }

        // Delete columns.
        foreach (($alter['delete'] ?? []) as $column) {
            $this->deleteColumn($table, $column);
        }

        // Add indexes.
        foreach (($migration['indexes'] ?? []) as $index) {
            $this->addIndex($table, $index);
        }
    }

    /**
     * Create a new table with default columns.
     */
    protected function createTable(string $table, array $columns, array $indexes = []): void
    {
        $columns = $this->normalizeColumns($columns);

        $definition = [];

        foreach ($columns as $column => $properties) {
            $definition[$column] = $properties;
        }

        foreach ($indexes as $index) {
            $definition[] = $index;
        }

        $this->db->create($table, $definition);
    }

    /**
     * Add default ID and audit columns when not explicitly defined.
     *
     * ID is placed first, user-defined columns follow,
     * and audit columns are placed at the end.
     */
    protected function normalizeColumns(array $columns): array
    {
        // Default primary key.
        $id = $columns['id'] ?? [
            'INT',
            'NOT NULL',
            'AUTO_INCREMENT',
            'PRIMARY KEY',
        ];

        unset($columns['id']);

        // Default audit columns.
        $defaults = [
            'created_by' => ['INT', 'NULL'],
            'updated_by' => ['INT', 'NULL'],
            'deleted_by' => ['INT', 'NULL'],
            'created_at' => ['TIMESTAMP', 'DEFAULT CURRENT_TIMESTAMP'],
            'updated_at' => [
                'TIMESTAMP',
                'DEFAULT CURRENT_TIMESTAMP',
                'ON UPDATE CURRENT_TIMESTAMP',
            ],
            'deleted_at' => ['TIMESTAMP', 'NULL'],
        ];

        // Preserve explicitly defined audit columns.
        $audit = [];

        foreach ($defaults as $column => $definition) {
            if (array_key_exists($column, $columns)) {
                $audit[$column] = $columns[$column];
                unset($columns[$column]);
            } else {
                $audit[$column] = $definition;
            }
        }

        return [
            'id' => $id,
            ...$columns,
            ...$audit,
        ];
    }

    /**
     * Add a column.
     */
    protected function addColumn(string $table, string $column, array $definition): void
    {
        $type = array_shift($definition);

        if (!$type) {
            throw new RuntimeException("Missing column type for {$table}.{$column}.");
        }

        $sql = "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$type} " .
            implode(' ', $definition);

        $this->execute($sql);
    }

    /**
     * Update a column.
     */
    protected function updateColumn(string $table, string $column, array $definition): void
    {
        $type = array_shift($definition);

        if (!$type) {
            throw new RuntimeException("Missing column type for {$table}.{$column}.");
        }

        $sql = "ALTER TABLE `{$table}` MODIFY COLUMN `{$column}` {$type} " .
            implode(' ', $definition);

        $this->execute($sql);
    }

    /**
     * Delete a column.
     */
    protected function deleteColumn(string $table, string $column): void
    {
        $this->execute("ALTER TABLE `{$table}` DROP COLUMN `{$column}`");
    }

    /**
     * Add index if it doesn't exist.
     */
    protected function addIndex(string $table, string $index): void
    {
        preg_match('/(?:INDEX|KEY)\s+`?(\w+)`?/i', $index, $matches);

        if (empty($matches[1])) {
            throw new RuntimeException("Invalid index definition: {$index}");
        }

        $exists = $this->db->query(
            "SHOW INDEX FROM `{$table}` WHERE Key_name = " .
            $this->db->quote($matches[1])
        )->fetch();

        if (!$exists) {
            $this->execute("ALTER TABLE `{$table}` ADD {$index}");
        }
    }

    /**
     * Check table existence.
     */
    protected function tableExists(string $table): bool
    {
        $result = $this->db->query(
            "SHOW TABLES LIKE " . $this->db->quote($table)
        );

        return $result !== false && $result->fetchColumn() !== false;
    }

    /**
     * Execute SQL.
     */
    protected function execute(string $sql): void
    {
        $result = $this->db->query($sql);

        if ($result === false) {
            throw new RuntimeException("Database query failed: {$sql}");
        }
    }
}
