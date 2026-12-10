<?php

/**
 * Artisan Console & Scheduler Definitions
 *
 * Registers scheduled background tasks for live class reminders,
 * daily F2F/Hybrid installment payment reminders (R1.12),
 * hourly certificate-ready alerts (R2.7 & R6.5), and nightly RustFS vault backups.
 *
 * @author Renatus Bernardo
 */

use App\Services\CertificateAlertService;
use App\Services\InstallmentReminderService;
use App\Services\RustFsMediaService;
use App\Services\SystemBackupService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send live class reminder notifications every 5 minutes
Schedule::command('live-classes:send-reminders')->everyFiveMinutes();

// Daily installment reminder check for F2F/Hybrid tuition schedules (R1.12)
Schedule::call(function () {
    app(InstallmentReminderService::class)->processDueReminders(true);
})->dailyAt('08:00');

// Hourly certificate-ready promotion & tutor/coordinator notifications (R2.7 & R6.5)
Schedule::call(function () {
    app(CertificateAlertService::class)->processReadyCertificateAlerts(true);
})->hourly();

// Nightly DB snapshot mirrored privately to OUT RustFS out-backups bucket and Cloudflare R2 offsite vault
Schedule::call(function () {
    $backups = app(SystemBackupService::class);
    $rustfsEnabled = app(RustFsMediaService::class)->isConfiguredAndEnabled();
    $r2Enabled = (bool) config('out_ecosystem.r2_backup.enabled', false);

    if ($rustfsEnabled || $r2Enabled) {
        $fileName = $backups->createBackup('database');
        if ($rustfsEnabled) {
            $backups->mirrorToRustFs($fileName);
        }
        if ($r2Enabled) {
            $backups->mirrorToR2($fileName);
        }
    }
})->dailyAt('02:30');
