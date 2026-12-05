<?php

namespace App\Database;

use App\Helpers\DB;
use RuntimeException;

class SeederManager extends DB
{
    protected string $historyTable = 'migrations';
    protected string $seedPath = __DIR__ . '/Seeders/*.json';

    public function run(): array
    {
        $report = [];

        $files = glob($this->seedPath) ?: [];
        sort($files);

        foreach ($files as $file) {
            $filename = basename($file);

            // Extract migration version from filename (001_kuruthi.json)
            if (!preg_match('/^(\d+)[_-]/', $filename, $matches)) {
                throw new RuntimeException(
                    "Invalid seeder filename: {$filename}. Expected format: 001_name.json"
                );
            }

            $version = (int) $matches[1];

            $executedVersion = $this->db->get(
                $this->historyTable,
                'version',
                [
                    'type' => 'seed',
                    'filename' => $filename,
                ]
            );

            if ($executedVersion !== null && (int) $executedVersion >= $version) {
                $report[] = "{$filename}: Already executed (v{$executedVersion}).";
                continue;
            }

            // Read JSON export
            $content = file_get_contents($file);
            $export = json_decode($content, true);

            if (!is_array($export) || json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException("Invalid JSON seeder: {$filename}");
            }

            foreach ($export as $item) {

                // Process only table entries
                if (($item['type'] ?? null) !== 'table') {
                    continue;
                }

                $table = $item['name'] ?? null;
                if($table === 'migrations'){
                    continue;
                }
                $rows = $item['data'] ?? [];

                if (!$table || !is_array($rows)) {
                    continue;
                }

                if (empty($rows)) {
                    $report[] = "{$table}: No records to import.";
                    continue;
                }

                $inserted = 0;
                $updated = 0;

                foreach ($rows as $index => $row) {
                    try {
                        if (!is_array($row)) {
                            continue;
                        }

                        $exists = false;

                        if (isset($row['id'])) {
                            $exists = $this->db->has(
                                $table,
                                ['id' => $row['id']]
                            );
                        }

                        if ($exists) {
                            $this->db->update(
                                $table,
                                $row,
                                ['id' => $row['id']]
                            );
                            $updated++;
                        } else {
                            $this->db->insert($table, $row);
                            $inserted++;
                        }

                    } catch (\Throwable $e) {
                        throw new RuntimeException(
                            "{$filename}: Failed processing '{$table}' at item #" .
                            ($index + 1) . ". Error: " . $e->getMessage(),
                            0,
                            $e
                        );
                    }
                }

                $report[] = "{$table}: {$inserted} inserted, {$updated} updated.";
            }

            // Record execution
            $this->db->delete($this->historyTable, [
                'type' => 'seed',
                'filename' => $filename,
            ]);

            $this->db->insert($this->historyTable, [
                'type' => 'seed',
                'filename' => $filename,
                'version' => $version,
                'executed_at' => date('Y-m-d H:i:s'),
            ]);

            $report[] = "{$filename}: Completed (v{$version}).";
        }

        return $report;
    }
}
