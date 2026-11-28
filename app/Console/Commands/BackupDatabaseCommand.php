<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackupService;
use Illuminate\Console\Command;

class BackupDatabaseCommand extends Command
{
    /**
     * Nama dan signature perintah Artisan backup harian.
     */
    protected $signature = 'dts:backup-db {--retention=14 : Hapus otomatis file backup berusia lebih dari N hari}';

    /**
     * Deskripsi perintah.
     */
    protected $description = 'Buat backup SQL database TrackingDTS ke disk privat dan bersihkan arsip lama (>14 hari)';

    public function handle(DatabaseBackupService $backupService): int
    {
        $retentionDays = (int) $this->option('retention');
        $result = $backupService->backupToPrivateDisk($retentionDays);

        $sizeKb = number_format($result['size_bytes'] / 1024, 2);
        $this->info("Backup berhasil disimpan ke disk privat: {$result['path']} ({$sizeKb} KB).");
        if ($result['pruned'] > 0) {
            $this->info("{$result['pruned']} file backup lama (> {$retentionDays} hari) telah dibersihkan.");
        }

        return self::SUCCESS;
    }
}
