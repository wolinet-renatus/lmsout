<?php

/**
 * OUT LMS — Headless Engine Category & Course Intro Media Sync Columns.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_categories')) {
            Schema::table('course_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('course_categories', 'moodle_category_id')) {
                    $table->unsignedBigInteger('moodle_category_id')->nullable()->after('display_order');
                }
                if (! Schema::hasColumn('course_categories', 'engine_synced_at')) {
                    $table->timestamp('engine_synced_at')->nullable()->after('moodle_category_id');
                }
            });
        }

        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table) {
                if (! Schema::hasColumn('courses', 'intro_video_disk')) {
                    $table->string('intro_video_disk', 32)->nullable()->after('intro_video');
                }
                if (! Schema::hasColumn('courses', 'engine_sync_status')) {
                    $table->string('engine_sync_status', 32)->nullable()->after('moodle_shortname');
                }
                if (! Schema::hasColumn('courses', 'engine_synced_at')) {
                    $table->timestamp('engine_synced_at')->nullable()->after('engine_sync_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('course_categories')) {
            Schema::table('course_categories', function (Blueprint $table) {
                $cols = array_values(array_filter(['moodle_category_id', 'engine_synced_at'], fn ($c) => Schema::hasColumn('course_categories', $c)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table) {
                $cols = array_values(array_filter(['intro_video_disk', 'engine_sync_status', 'engine_synced_at'], fn ($c) => Schema::hasColumn('courses', $c)));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
