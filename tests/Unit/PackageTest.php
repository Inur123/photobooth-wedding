<?php

namespace Tests\Unit;

use App\Models\Package;
use PHPUnit\Framework\TestCase;

class PackageTest extends TestCase
{
    public function test_disabled_video_and_layout_limits_apply_to_legacy_packages(): void
    {
        $package = new Package(['allow_video' => false, 'max_frames' => 9, 'max_video_seconds' => 45]);
        $this->assertSame([1, 2, 3, 4], $package->allowedPhotoLayouts());
        $this->assertNotContains('video', $package->allowedContributionTypes());
        $this->assertSame(0, $package->resolvedVideoMaxSeconds());
    }
}
