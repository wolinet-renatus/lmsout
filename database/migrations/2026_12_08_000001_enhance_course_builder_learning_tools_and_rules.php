<?php

/**
 * Add native Stage 2 learning tools metadata, completion tracking,
 * conditional learning path rules, XP gamification, and rubric scoring.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_topics', function (Blueprint $table) {
            if (! Schema::hasColumn('course_topics', 'completion_rule')) {
                $table->string('completion_rule', 32)->default('all_items')->after('drip_date');
            }
            if (! Schema::hasColumn('course_topics', 'unlock_rule')) {
                $table->json('unlock_rule')->nullable()->after('completion_rule');
            }
            if (! Schema::hasColumn('course_topics', 'xp_points')) {
                $table->unsignedInteger('xp_points')->default(20)->after('unlock_rule');
            }
        });

        Schema::table('lessons', function (Blueprint $table) {
            if (! Schema::hasColumn('lessons', 'interactive_config')) {
                $table->json('interactive_config')->nullable()->after('interactive_package_path');
            }
            if (! Schema::hasColumn('lessons', 'completion_rule')) {
                $table->string('completion_rule', 32)->default('manual')->after('min_quiz_pass_score');
            }
            if (! Schema::hasColumn('lessons', 'xp_points')) {
                $table->unsignedInteger('xp_points')->default(10)->after('completion_rule');
            }
        });

        Schema::table('quizzes', function (Blueprint $table) {
            if (! Schema::hasColumn('quizzes', 'completion_rule')) {
                $table->string('completion_rule', 32)->default('pass_grade')->after('proctoring_enabled');
            }
            if (! Schema::hasColumn('quizzes', 'xp_points')) {
                $table->unsignedInteger('xp_points')->default(25)->after('completion_rule');
            }
        });

        Schema::table('assignments', function (Blueprint $table) {
            if (! Schema::hasColumn('assignments', 'max_score')) {
                $table->unsignedInteger('max_score')->default(100)->after('rubric');
            }
            if (! Schema::hasColumn('assignments', 'completion_rule')) {
                $table->string('completion_rule', 32)->default('submit')->after('max_score');
            }
            if (! Schema::hasColumn('assignments', 'xp_points')) {
                $table->unsignedInteger('xp_points')->default(30)->after('completion_rule');
            }
            if (! Schema::hasColumn('assignments', 'moodle_cmid')) {
                $table->unsignedBigInteger('moodle_cmid')->nullable()->after('order');
            }
            if (! Schema::hasColumn('assignments', 'engine_sync_status')) {
                $table->string('engine_sync_status', 32)->nullable()->after('moodle_cmid');
            }
        });
    }

    public function down(): void
    {
        Schema::table('course_topics', function (Blueprint $table) {
            foreach (['completion_rule', 'unlock_rule', 'xp_points'] as $col) {
                if (Schema::hasColumn('course_topics', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('lessons', function (Blueprint $table) {
            foreach (['interactive_config', 'completion_rule', 'xp_points'] as $col) {
                if (Schema::hasColumn('lessons', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('quizzes', function (Blueprint $table) {
            foreach (['completion_rule', 'xp_points'] as $col) {
                if (Schema::hasColumn('quizzes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('assignments', function (Blueprint $table) {
            foreach (['max_score', 'completion_rule', 'xp_points', 'moodle_cmid', 'engine_sync_status'] as $col) {
                if (Schema::hasColumn('assignments', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
