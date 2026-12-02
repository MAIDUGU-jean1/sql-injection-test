<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Pure-PHP SQL snapshot backup generator for Super Administrators.
 */
final class BackupService
{
    public function __construct(
        private readonly PDO $db,
        private readonly ForensicsService $forensics
    ) {
    }

    /**
     * @return array{file_name: string, file_path: string, sha256: string, tables: int}
     */
    public function createBackup(string $storagePath, int $superAdminId, string $ip): array
    {
        $dir = rtrim($storagePath, '/\\') . '/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }

        $tables = $this->db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $sql = "-- MarketX SQL Backup Snapshot\n-- Generated UTC: " . gmdate('Y-m-d H:i:s') . "\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $safeTable = str_replace('`', '', (string) $table);
            $createRow = $this->db->query("SHOW CREATE TABLE `{$safeTable}`")->fetch(PDO::FETCH_NUM);
            if (is_array($createRow) && isset($createRow[1])) {
                $sql .= "DROP TABLE IF EXISTS `{$safeTable}`;\n" . $createRow[1] . ";\n\n";
            }

            $rows = $this->db->query("SELECT * FROM `{$safeTable}`")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $cols = array_map(static fn(string $c): string => '`' . str_replace('`', '', $c) . '`', array_keys($row));
                $vals = array_map(function (mixed $v): string {
                    return $v === null ? 'NULL' : $this->db->quote((string) $v);
                }, array_values($row));
                $sql .= sprintf("INSERT INTO `%s` (%s) VALUES (%s);\n", $safeTable, implode(', ', $cols), implode(', ', $vals));
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        $fileName = 'marketx_backup_' . gmdate('Ymd_His') . '.sql';
        $fullPath = $dir . '/' . $fileName;
        file_put_contents($fullPath, $sql, LOCK_EX);
        $sha256 = hash('sha256', $sql);

        $this->forensics->recordEvent('database_backup_created', 'info', "Super Admin #{$superAdminId} created SQL backup {$fileName}", [
            'user_id' => $superAdminId,
            'ip' => $ip,
            'object_type' => 'backup',
            'object_id' => $fileName,
            'payload' => 'sha256=' . $sha256,
            'investigation_status' => 'benign',
        ]);

        return [
            'file_name' => $fileName,
            'file_path' => $fullPath,
            'sha256' => $sha256,
            'tables' => count($tables),
        ];
    }

    /**
     * @return array<int, array{name: string, size: int, modified: string, sha256: string}>
     */
    public function listBackups(string $storagePath): array
    {
        $dir = rtrim($storagePath, '/\\') . '/backups';
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . '/*.sql') ?: [];
        rsort($files);
        $list = [];
        foreach ($files as $file) {
            $list[] = [
                'name' => basename($file),
                'size' => (int) filesize($file),
                'modified' => gmdate('Y-m-d H:i:s', (int) filemtime($file)),
                'sha256' => hash_file('sha256', $file) ?: '',
            ];
        }
        return $list;
    }
}

