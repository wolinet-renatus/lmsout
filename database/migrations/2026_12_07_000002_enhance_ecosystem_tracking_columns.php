<?php

/**
 * Database migration: add HLS rendition tracking, Moodle score/completion sync,
 * and scheduled certificate-ready alert tracking columns.
 *
 * @author Renatus Bernardo
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            if (! Schema::hasColumn('lessons', 'hls_renditions')) {
                $table->json('hls_renditions')->nullable()->after('hls_error');
            }
            if (! Schema::hasColumn('lessons', 'hls_transcoded_at')) {
                $table->timestamp('hls_transcoded_at')->nullable()->after('hls_renditions');
            }
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            if (! Schema::hasColumn('lesson_progress', 'moodle_score')) {
                $table->decimal('moodle_score', 6, 2)->nullable()->after('progress_percentage');
            }
            if (! Schema::hasColumn('lesson_progress', 'moodle_completed_at')) {
                $table->timestamp('moodle_completed_at')->nullable()->after('moodle_score');
            }
        });

        Schema::table('enrollments', function (Blueprint $table) {
            if (! Schema::hasColumn('enrollments', 'certificate_alert_sent_at')) {
                $table->timestamp('certificate_alert_sent_at')->nullable()->after('certificate_ready_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            foreach (['hls_renditions', 'hls_transcoded_at'] as $col) {
                if (Schema::hasColumn('lessons', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('lesson_progress', function (Blueprint $table) {
            foreach (['moodle_score', 'moodle_completed_at'] as $col) {
                if (Schema::hasColumn('lesson_progress', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('enrollments', function (Blueprint $table) {
            if (Schema::hasColumn('enrollments', 'certificate_alert_sent_at')) {
                $table->dropColumn('certificate_alert_sent_at');
            }
        });
    }
};
