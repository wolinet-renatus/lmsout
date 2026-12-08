<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('course_categories')) {
            Schema::table('course_categories', function (Blueprint $table) {
                if (! Schema::hasColumn('course_categories', 'parent_id')) {
                    $table->foreignId('parent_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('course_categories')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('course_categories', 'image_path')) {
                    $table->string('image_path', 255)->nullable()->after('icon');
                }
                if (! Schema::hasColumn('course_categories', 'image_disk')) {
                    $table->string('image_disk', 32)->nullable()->default('public')->after('image_path');
                }
            });
        }

        if (Schema::hasTable('courses')) {
            Schema::table('courses', function (Blueprint $table) {
                if (! Schema::hasColumn('courses', 'course_subcategory_id')) {
                    $table->foreignId('course_subcategory_id')
                        ->nullable()
                        ->after('course_category_id')
                        ->constrained('course_categories')
                        ->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('bundles')) {
            Schema::table('bundles', function (Blueprint $table) {
                if (! Schema::hasColumn('bundles', 'course_category_id')) {
                    $table->foreignId('course_category_id')
                        ->nullable()
                        ->after('vendor_id')
                        ->constrained('course_categories')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('bundles', 'course_language_id')) {
                    $table->foreignId('course_language_id')
                        ->nullable()
                        ->after('course_category_id')
                        ->constrained('course_languages')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('bundles', 'featured_image_disk')) {
                    $table->string('featured_image_disk', 32)->nullable()->default('public')->after('featured_image');
                }
                if (! Schema::hasColumn('bundles', 'intro_video')) {
                    $table->string('intro_video', 255)->nullable()->after('featured_image_disk');
                }
                if (! Schema::hasColumn('bundles', 'intro_video_disk')) {
                    $table->string('intro_video_disk', 32)->nullable()->after('intro_video');
                }
                if (! Schema::hasColumn('bundles', 'seo_title')) {
                    $table->string('seo_title', 255)->nullable()->after('description');
                }
                if (! Schema::hasColumn('bundles', 'seo_description')) {
                    $table->text('seo_description')->nullable()->after('seo_title');
                }
                if (! Schema::hasColumn('bundles', 'seo_tags')) {
                    $table->string('seo_tags', 255)->nullable()->after('seo_description');
                }
                if (! Schema::hasColumn('bundles', 'moodle_cohort_id')) {
                    $table->unsignedBigInteger('moodle_cohort_id')->nullable()->after('approval_status');
                }
                if (! Schema::hasColumn('bundles', 'engine_sync_status')) {
                    $table->string('engine_sync_status', 32)->nullable()->after('moodle_cohort_id');
                }
                if (! Schema::hasColumn('bundles', 'engine_synced_at')) {
                    $table->timestamp('engine_synced_at')->nullable()->after('engine_sync_status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('bundles')) {
            Schema::table('bundles', function (Blueprint $table) {
                foreach ([
                    'course_category_id',
                    'course_language_id',
                    'featured_image_disk',
                    'intro_video',
                    'intro_video_disk',
                    'seo_title',
                    'seo_description',
                    'seo_tags',
                    'moodle_cohort_id',
                    'engine_sync_status',
                    'engine_synced_at',
                ] as $col) {
                    if (Schema::hasColumn('bundles', $col)) {
                        if (in_array($col, ['course_category_id', 'course_language_id'], true)) {
                            $table->dropConstrainedForeignId($col);
                        } else {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('courses') && Schema::hasColumn('courses', 'course_subcategory_id')) {
            Schema::table('courses', function (Blueprint $table) {
                $table->dropConstrainedForeignId('course_subcategory_id');
            });
        }

        if (Schema::hasTable('course_categories')) {
            Schema::table('course_categories', function (Blueprint $table) {
                if (Schema::hasColumn('course_categories', 'parent_id')) {
                    $table->dropConstrainedForeignId('parent_id');
                }
                if (Schema::hasColumn('course_categories', 'image_disk')) {
                    $table->dropColumn('image_disk');
                }
                if (Schema::hasColumn('course_categories', 'image_path')) {
                    $table->dropColumn('image_path');
                }
            });
        }
    }
};
