<?php

namespace Database\Seeders;

use App\Models\CourseLanguage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Course language seeder — seeds baseline institutional, RBAC, or reference records.
 *
 * @author Renatus Bernardo
 */
class CourseLanguageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $languages = [
            [
                'name' => 'English',
                'code' => 'en',
                'native_name' => 'English',
                'display_order' => 1,
            ],
            [
                'name' => 'Swahili',
                'code' => 'sw',
                'native_name' => 'Kiswahili',
                'display_order' => 2,
            ],
        ];

        foreach ($languages as $language) {
            CourseLanguage::updateOrCreate(
                ['code' => $language['code']],
                [
                    'name' => $language['name'],
                    'native_name' => Arr::get($language, 'native_name'),
                    'is_active' => Arr::get($language, 'is_active', true),
                    'display_order' => Arr::get($language, 'display_order', 0),
                ]
            );
        }

        // Remove non-EN/SW languages safely (re-pointing any courses to English first)
        $englishId = CourseLanguage::where('code', 'en')->value('id');
        $removedIds = CourseLanguage::whereNotIn('code', ['en', 'sw'])->pluck('id');
        if ($removedIds->isNotEmpty()) {
            if ($englishId) {
                \App\Models\Course::whereIn('course_language_id', $removedIds)->update([
                    'course_language_id' => $englishId,
                    'language' => 'English',
                ]);
            }
            CourseLanguage::whereIn('id', $removedIds)->delete();
        }
    }
}
