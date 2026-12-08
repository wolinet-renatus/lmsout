<?php

/**
 * Database migration: add multi-file lesson attachments, expanded native quiz types,
 * auto-save attempt tracking, and silent headless engine synchronization columns.
 *
 * @copyright 2026 Wolinet Technology (The Open University of Tanzania - OUT)
 * @author    Renatus Bernardo
 * @license   Wolinet Licence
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
            DB::statement("ALTER TABLE quiz_questions MODIFY COLUMN `type` VARCHAR(32) NOT NULL DEFAULT 'multiple-choice'");
            DB::statement("ALTER TABLE quiz_attempt_answers MODIFY COLUMN `selected_answer` INT NULL");
        }

        if (! Schema::hasTable('lesson_attachments')) {
            Schema::create('lesson_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lesson_id')->constrained('lessons')->cascadeOnDelete();
                $table->string('title');
                $table->string('file_path');
                $table->string('original_filename');
                $table->string('mime_type', 120)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('storage_disk', 32)->default('public');
                $table->boolean('downloadable')->default(true);
                $table->unsignedInteger('order')->default(0);
                $table->timestamps();
            });
        }

        Schema::table('lessons', function (Blueprint $table) {
            if (! Schema::hasColumn('lessons', 'lesson_type')) {
                $table->string('lesson_type', 32)->default('video')->after('title');
            }
            if (! Schema::hasColumn('lessons', 'min_quiz_pass_score')) {
                $table->unsignedTinyInteger('min_quiz_pass_score')->nullable()->after('drip_date');
            }
            if (! Schema::hasColumn('lessons', 'interactive_package_path')) {
                $table->string('interactive_package_path', 512)->nullable()->after('moodle_launch_url');
            }
        });

        Schema::table('quizzes', function (Blueprint $table) {
            if (! Schema::hasColumn('quizzes', 'shuffle_questions')) {
                $table->boolean('shuffle_questions')->default(true)->after('random_questions_count');
            }
            if (! Schema::hasColumn('quizzes', 'max_attempts')) {
                $table->unsignedSmallInteger('max_attempts')->default(3)->after('shuffle_questions');
            }
            if (! Schema::hasColumn('quizzes', 'moodle_quiz_id')) {
                $table->unsignedBigInteger('moodle_quiz_id')->nullable()->after('order');
            }
            if (! Schema::hasColumn('quizzes', 'moodle_cmid')) {
                $table->unsignedBigInteger('moodle_cmid')->nullable()->after('moodle_quiz_id');
            }
            if (! Schema::hasColumn('quizzes', 'engine_sync_status')) {
                $table->string('engine_sync_status', 32)->nullable()->after('moodle_cmid');
            }
        });

        Schema::table('question_banks', function (Blueprint $table) {
            if (! Schema::hasColumn('question_banks', 'moodle_category_id')) {
                $table->unsignedBigInteger('moodle_category_id')->nullable()->after('description');
            }
            if (! Schema::hasColumn('question_banks', 'engine_sync_status')) {
                $table->string('engine_sync_status', 32)->nullable()->after('moodle_category_id');
            }
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_questions', 'correct_answer_text')) {
                $table->text('correct_answer_text')->nullable()->after('correct_answer');
            }
            if (! Schema::hasColumn('quiz_questions', 'explanation')) {
                $table->text('explanation')->nullable()->after('correct_answer_text');
            }
            if (! Schema::hasColumn('quiz_questions', 'marks')) {
                $table->unsignedSmallInteger('marks')->default(1)->after('explanation');
            }
        });

        Schema::table('quiz_attempt_answers', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_attempt_answers', 'answer_text')) {
                $table->text('answer_text')->nullable()->after('selected_answer');
            }
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            if (! Schema::hasColumn('quiz_attempts', 'status')) {
                $table->string('status', 32)->default('completed')->after('passed');
            }
            if (! Schema::hasColumn('quiz_attempts', 'external_attempt_id')) {
                $table->unsignedBigInteger('external_attempt_id')->nullable()->after('paper_question_ids');
            }
            if (! Schema::hasColumn('quiz_attempts', 'source_engine')) {
                $table->string('source_engine', 32)->default('laravel')->after('external_attempt_id');
            }
            if (! Schema::hasColumn('quiz_attempts', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('source_engine');
            }
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('assignment_submissions', 'external_submission_id')) {
                $table->unsignedBigInteger('external_submission_id')->nullable()->after('external_similarity_provider');
            }
            if (! Schema::hasColumn('assignment_submissions', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('external_submission_id');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_attachments');

        Schema::table('lessons', function (Blueprint $table) {
            foreach (['lesson_type', 'min_quiz_pass_score', 'interactive_package_path'] as $col) {
                if (Schema::hasColumn('lessons', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('quizzes', function (Blueprint $table) {
            foreach (['shuffle_questions', 'max_attempts', 'moodle_quiz_id', 'moodle_cmid', 'engine_sync_status'] as $col) {
                if (Schema::hasColumn('quizzes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('question_banks', function (Blueprint $table) {
            foreach (['moodle_category_id', 'engine_sync_status'] as $col) {
                if (Schema::hasColumn('question_banks', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            foreach (['correct_answer_text', 'explanation', 'marks'] as $col) {
                if (Schema::hasColumn('quiz_questions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('quiz_attempt_answers', function (Blueprint $table) {
            if (Schema::hasColumn('quiz_attempt_answers', 'answer_text')) {
                $table->dropColumn('answer_text');
            }
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            foreach (['status', 'external_attempt_id', 'source_engine', 'synced_at'] as $col) {
                if (Schema::hasColumn('quiz_attempts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('assignment_submissions', function (Blueprint $table) {
            foreach (['external_submission_id', 'synced_at'] as $col) {
                if (Schema::hasColumn('assignment_submissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
