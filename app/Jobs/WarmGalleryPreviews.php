<?php

namespace App\Jobs;

use App\Enums\ContributionType;
use App\Enums\GalleryVisibility;
use App\Models\Contribution;
use App\Models\Event;
use App\Support\GalleryPreviews;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

#[Tries(1)]
#[UniqueFor(600)]
class WarmGalleryPreviews implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /** @param list<string> $ids */
    public function __construct(public readonly string $eventId, public readonly array $ids) {}

    public function uniqueId(): string
    {
        return $this->eventId;
    }

    public function handle(): void
    {
        $event = Event::find($this->eventId);
        if (! $event?->galleryAvailable() || $event->gallery_visibility !== GalleryVisibility::Public) {
            return;
        }

        $photos = $event->contributions()->whereKey($this->ids)
            ->where('type', ContributionType::Photo)->where('visibility', 'public')
            ->where('is_approved', true)->where('processing_status', 'done')
            ->whereNotNull('file_path')->limit(15)->get();

        foreach ($photos as $photo) {
            rescue(fn () => $this->prepare($photo));
        }
    }

    private function prepare(Contribution $photo): void
    {
        $path = $photo->thumbnail_path ?? $photo->file_path;
        if (! $path || (! $photo->thumbnail_path && $photo->size_bytes > 4194304)) {
            return;
        }

        $source = Storage::disk($photo->file_disk)->get($path);
        if (! $source) {
            return;
        }
        $size = @getimagesizefromstring($source);
        if (! $size || $size[0] * $size[1] > 16000000) {
            return;
        }

        $image = (new ImageManager(new Driver))->decodeBinary($source);
        $image->orient();
        $image->scaleDown(320, 400);
        GalleryPreviews::remember($photo, (string) $image->encodeUsingFormat(Format::WEBP, quality: 70));
    }
}
