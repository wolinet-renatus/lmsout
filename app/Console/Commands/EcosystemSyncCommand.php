<?php

/**
 * OUT LMS — Unified Ecosystem Sync & Scheduler Command (`ecosystem:sync`).
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

namespace App\Console\Commands;

use App\Services\CertificateAlertService;
use App\Services\InstallmentReminderService;
use App\Services\MoodleBridgeService;
use App\Services\RustFsMediaService;
use App\Services\SystemBackupService;
use Illuminate\Console\Command;

/**
 * Artisan CLI commands for OUT Sovereign Ecosystem synchronization and automated backups.
 *
 * @author Renatus Bernardo
 */
class EcosystemSyncCommand extends Command
{
    protected $signature = 'ecosystem:sync
                            {--bootstrap-buckets : Create and enforce private policies on all 4 OUT RustFS buckets}
                            {--backup-vault : Generate a fresh SQL dump and mirror it into the OUT RustFS out-backups bucket}
                            {--reminders : Process overdue installment & certificate-ready scheduled alerts}';

    protected $description = 'Synchronize OUT RustFS buckets, OUT Moodle connectivity, backup vault mirroring, and scheduled alerts.';

    public function handle(
        RustFsMediaService $rustFs,
        MoodleBridgeService $moodle,
        SystemBackupService $backups,
        InstallmentReminderService $installments,
        CertificateAlertService $certificates
    ): int {
        if ($this->option('bootstrap-buckets')) {
            $boot = $rustFs->ensureBucketsExist();
            $this->info('RustFS Bucket Bootstrap: ' . ($boot['message'] ?? 'completed'));
            foreach (($boot['buckets'] ?? []) as $label => $info) {
                $this->line(sprintf(' - [%s] %s: %s', $label, $info['bucket'] ?? '', $info['status'] ?? 'ok'));
            }
        }

        if ($this->option('backup-vault')) {
            $fileName = $backups->createBackup('database');
            $mirrored = $backups->mirrorToRustFs($fileName);
            $r2 = $backups->mirrorToR2($fileName);
            $this->info("Database backup created: {$fileName} (RustFS: " . ($mirrored['ok'] ? 'OK' : ($mirrored['message'] ?? 'skipped')) . ' | Cloudflare R2: ' . ($r2['ok'] ? 'OK' : ($r2['message'] ?? 'skipped')) . ')');
        }

        if ($this->option('reminders')) {
            $inst = $installments->processDueReminders(true);
            $cert = $certificates->processReadyCertificateAlerts(true);
            $this->info(sprintf(
                'Reminders processed — Overdue marked: %d, Installment alerts: %d, Certificates promoted: %d, Certificate alerts: %d',
                $inst['overdue_marked'],
                $inst['reminders_sent'],
                $cert['promoted_ready'],
                $cert['alerts_sent']
            ));
        }

        if (! $this->option('bootstrap-buckets') && ! $this->option('backup-vault') && ! $this->option('reminders')) {
            $rust = $rustFs->testConnection();
            $mood = $moodle->testConnection();
            $this->info('OUT RustFS: ' . ($rust['message'] ?? 'unknown'));
            $this->info('OUT Moodle: ' . ($mood['message'] ?? 'unknown'));
        }

        return self::SUCCESS;
    }
}
