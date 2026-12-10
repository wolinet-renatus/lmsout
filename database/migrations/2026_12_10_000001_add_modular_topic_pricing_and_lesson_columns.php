<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_topics')) {
            Schema::table('course_topics', function (Blueprint $table) {
                if (! Schema::hasColumn('course_topics', 'is_free')) {
                    $table->boolean('is_free')->default(true)->after('description');
                }
                if (! Schema::hasColumn('course_topics', 'price')) {
                    $table->decimal('price', 10, 2)->default(0)->after('is_free');
                }
            });
        }

        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                if (! Schema::hasColumn('lessons', 'is_free')) {
                    $table->boolean('is_free')->default(false)->after('is_preview');
                }
                if (! Schema::hasColumn('lessons', 'attachment_path')) {
                    $table->string('attachment_path')->nullable()->after('interactive_package_path');
                }
                if (! Schema::hasColumn('lessons', 'attachment_name')) {
                    $table->string('attachment_name')->nullable()->after('attachment_path');
                }
                if (! Schema::hasColumn('lessons', 'attachment_type')) {
                    $table->string('attachment_type', 120)->nullable()->after('attachment_name');
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (! Schema::hasColumn('payments', 'course_topic_id')) {
                    $table->foreignId('course_topic_id')
                        ->nullable()
                        ->after('bundle_id')
                        ->constrained('course_topics')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('enrollments')) {
            Schema::table('enrollments', function (Blueprint $table) {
                if (! Schema::hasColumn('enrollments', 'course_topic_id')) {
                    $table->foreignId('course_topic_id')
                        ->nullable()
                        ->after('course_id')
                        ->constrained('course_topics')
                        ->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('enrollments') && Schema::hasColumn('enrollments', 'course_topic_id')) {
            Schema::table('enrollments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('course_topic_id');
            });
        }
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'course_topic_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropConstrainedForeignId('course_topic_id');
            });
        }
        if (Schema::hasTable('lessons')) {
            Schema::table('lessons', function (Blueprint $table) {
                foreach (['attachment_type', 'attachment_name', 'attachment_path', 'is_free'] as $col) {
                    if (Schema::hasColumn('lessons', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
        if (Schema::hasTable('course_topics')) {
            Schema::table('course_topics', function (Blueprint $table) {
                foreach (['price', 'is_free'] as $col) {
                    if (Schema::hasColumn('course_topics', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
