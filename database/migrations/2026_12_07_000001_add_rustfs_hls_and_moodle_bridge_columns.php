<?php

/**
 * Database migration: add OUT RustFS HLS media vault and OUT Moodle OER/LTI bridge columns.
 *
 * @author Renatus Bernardo
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE lessons MODIFY COLUMN video_type VARCHAR(32) NOT NULL DEFAULT 'url'");
        }

        Schema::table('lessons', function (Blueprint $table) {
            if (! Schema::hasColumn('lessons', 'storage_disk')) {
                $table->string('storage_disk', 32)->default('public')->after('video_path');
            }
            if (! Schema::hasColumn('lessons', 'hls_manifest_path')) {
                $table->string('hls_manifest_path', 255)->nullable()->after('storage_disk');
            }
            if (! Schema::hasColumn('lessons', 'hls_status')) {
                $table->string('hls_status', 32)->nullable()->after('hls_manifest_path');
            }
            if (! Schema::hasColumn('lessons', 'hls_error')) {
                $table->text('hls_error')->nullable()->after('hls_status');
            }
            if (! Schema::hasColumn('lessons', 'moodle_course_id')) {
                $table->unsignedBigInteger('moodle_course_id')->nullable()->after('hls_error');
            }
            if (! Schema::hasColumn('lessons', 'moodle_cmid')) {
                $table->unsignedBigInteger('moodle_cmid')->nullable()->after('moodle_course_id');
            }
            if (! Schema::hasColumn('lessons', 'moodle_launch_url')) {
                $table->string('moodle_launch_url', 512)->nullable()->after('moodle_cmid');
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            if (! Schema::hasColumn('courses', 'moodle_course_id')) {
                $table->unsignedBigInteger('moodle_course_id')->nullable()->after('course_type');
            }
            if (! Schema::hasColumn('courses', 'moodle_shortname')) {
                $table->string('moodle_shortname', 120)->nullable()->after('moodle_course_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            foreach ([
                'storage_disk',
                'hls_manifest_path',
                'hls_status',
                'hls_error',
                'moodle_course_id',
                'moodle_cmid',
                'moodle_launch_url',
            ] as $column) {
                if (Schema::hasColumn('lessons', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('courses', function (Blueprint $table) {
            foreach (['moodle_course_id', 'moodle_shortname'] as $column) {
                if (Schema::hasColumn('courses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
