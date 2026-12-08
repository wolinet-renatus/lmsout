<?php

namespace Tests\Unit;

use App\Models\Bundle;
use App\Models\CourseCategory;
use Tests\TestCase;

/**
 * Unit tests for course taxonomy & RustFS-backed media URL resolution.
 *
 * @author Renatus Bernardo
 */
class CourseTaxonomyAndMediaUnitTest extends TestCase
{
    public function test_course_category_resolves_local_and_rustfs_image_urls(): void
    {
        $empty = new CourseCategory(['name' => 'Empty']);
        $this->assertNull($empty->image_url);

        $localAsset = new CourseCategory([
            'name' => 'Local',
            'image_path' => 'assets/front/img/sample.jpg',
        ]);
        $this->assertStringContainsString('assets/front/img/sample.jpg', (string) $localAsset->image_url);

        $rustFs = new CourseCategory([
            'name' => 'Cloud',
            'image_path' => 'catalog/images/cloud.webp',
            'image_disk' => 'rustfs_media',
        ]);
        $this->assertStringContainsString('/api/video/stream?', (string) $rustFs->image_url);
        $this->assertStringContainsString('disk=rustfs_media', (string) $rustFs->image_url);
    }

    public function test_bundle_resolves_thumbnail_and_intro_video_stream_urls(): void
    {
        $defaultBundle = new Bundle(['title' => 'Default']);
        $this->assertStringContainsString('courses-01.jpg', (string) $defaultBundle->thumbnail);
        $this->assertNull($defaultBundle->intro_video_url);

        $rustBundle = new Bundle([
            'title' => 'RustFS Bundle',
            'featured_image' => 'bundles/images/track.webp',
            'featured_image_disk' => 'rustfs_media',
            'intro_video' => 'bundles/videos/trailer.mp4',
            'intro_video_disk' => 'rustfs_media',
        ]);
        $this->assertStringContainsString('/api/video/stream?', (string) $rustBundle->thumbnail);
        $this->assertStringContainsString('bundles%2Fimages%2Ftrack.webp', (string) $rustBundle->thumbnail);
        $this->assertStringContainsString('bundles%2Fvideos%2Ftrailer.mp4', (string) $rustBundle->intro_video_url);
    }
}
