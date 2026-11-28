<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupService
{
    /**
     * Tulis dump SQL database aktif langsung ke stream resource PHP/PDO.
     */
    public function writeDumpToStream($stream): void
    {
        $databaseName = config('database.connections.' . config('database.default') . '.database');
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();

        fwrite($stream, "-- ============================================================\n");
        fwrite($stream, "-- PT DINAMIK TRANSINDO SOLUSI (DTS) BATAM\n");
        fwrite($stream, "-- Enterprise Logistics Database Backup\n");
        fwrite($stream, "-- Database: {$databaseName} ({$driver})\n");
        fwrite($stream, "-- Generated At: " . date('Y-m-d H:i:s') . "\n");
        fwrite($stream, "-- ============================================================\n\n");

        if ($driver === 'mysql') {
            fwrite($stream, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($stream, "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n");
            fwrite($stream, "SET time_zone = \"+00:00\";\n\n");
        }

        $tables = $driver === 'sqlite'
            ? $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'")->fetchAll(\PDO::FETCH_COLUMN)
            : $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($tables as $table) {
            fwrite($stream, "-- ------------------------------------------------------------\n");
            fwrite($stream, "-- Struktur Tabel untuk `{$table}`\n");
            fwrite($stream, "-- ------------------------------------------------------------\n");
            fwrite($stream, "DROP TABLE IF EXISTS `{$table}`;\n");

            if ($driver === 'mysql') {
                $createTableQuery = $pdo->query("SHOW CREATE TABLE `{$table}`");
                $createTableRow = $createTableQuery->fetch(\PDO::FETCH_NUM);
                fwrite($stream, $createTableRow[1] . ";\n\n");
            } else {
                $createSql = $pdo->query("SELECT sql FROM sqlite_master WHERE type='table' AND name=" . $pdo->quote($table))->fetchColumn();
                fwrite($stream, $createSql . ";\n\n");
            }

            $rowsQuery = $pdo->query("SELECT * FROM `{$table}`");
            $rows = $rowsQuery->fetchAll(\PDO::FETCH_ASSOC);

            if (!empty($rows)) {
                fwrite($stream, "-- Dumping data untuk tabel `{$table}`\n");
                foreach ($rows as $row) {
                    $columns = array_map(fn ($col) => '`' . str_replace('`', '``', $col) . '`', array_keys($row));
                    $values = array_map(fn ($val) => is_null($val) ? 'NULL' : $pdo->quote((string) $val), array_values($row));

                    fwrite($stream, 'INSERT INTO `' . $table . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n");
                }
                fwrite($stream, "\n");
            }
        }

        if ($driver === 'mysql') {
            fwrite($stream, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        fwrite($stream, '-- Selesai diekspor pada ' . date('Y-m-d H:i:s') . "\n");
    }

    /**
     * Unduh langsung dump SQL melalui HTTP streamed response.
     */
    public function streamDownload(?string $filename = null): StreamedResponse
    {
        $filename = $filename ?: 'backup_dts_' . date('Y-m-d_His') . '.sql';

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'wb');
            $this->writeDumpToStream($output);
            fclose($output);
        }, $filename, [
            'Content-Type' => 'application/sql',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Simpan backup harian ke disk privat (`storage/app/private/backups/`) & bersihkan file lama.
     *
     * @return array{path: string, full_path: string, size_bytes: int, pruned: int}
     */
    public function backupToPrivateDisk(int $retentionDays = 14): array
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');

        $filename = 'backup_dts_' . date('Y-m-d_His') . '.sql';
        $relativePath = 'backups/' . $filename;
        $fullPath = $disk->path($relativePath);

        $handle = fopen($fullPath, 'wb');
        if ($handle === false) {
            throw new \RuntimeException("Tidak dapat membuka file backup: {$fullPath}");
        }

        try {
            $this->writeDumpToStream($handle);
        } finally {
            fclose($handle);
        }

        $cutoffTimestamp = now()->subDays(max(1, $retentionDays))->getTimestamp();
        $prunedCount = 0;

        foreach ($disk->files('backups') as $file) {
            if ($file !== $relativePath && str_ends_with($file, '.sql')) {
                if ($disk->lastModified($file) < $cutoffTimestamp) {
                    $disk->delete($file);
                    $prunedCount++;
                }
            }
        }

        return [
            'path' => $relativePath,
            'full_path' => $fullPath,
            'size_bytes' => $disk->size($relativePath),
            'pruned' => $prunedCount,
        ];
    }
}
