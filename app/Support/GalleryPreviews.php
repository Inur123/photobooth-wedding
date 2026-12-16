<?php

namespace App\Support;

use App\Jobs\WarmGalleryPreviews;
use App\Models\Contribution;
use App\Models\Event;
use Illuminate\Support\Facades\Cache;

final class GalleryPreviews
{
    private static function key(string $disk, string $path): string
    {
        return 'gallery-preview:'.sha1($disk.'|'.$path);
    }

    public static function forget(string $disk, string $path): void
    {
        rescue(fn () => Cache::forget(self::key($disk, $path)));
    }

    public static function remember(Contribution $photo, string $webp): void
    {
        $path = $photo->thumbnail_path ?? $photo->file_path;
        if ($path && strlen($webp) <= 24576) {
            rescue(fn () => Cache::put(self::key($photo->file_disk, $path), base64_encode($webp), now()->addMinutes(10)));
        }
    }

    /**
     * Only attach previews to an already authorized page of public photos.
     *
     * @param  iterable<Contribution>  $photos
     * @param  list<string>  $known
     */
    public static function attach(Event $event, iterable $photos, array $known): void
    {
        $pending = [];
        foreach ($photos as $photo) {
            $path = $photo->thumbnail_path ?? $photo->file_path;
            if ($path && $photo->visibility === 'public' && ! in_array($photo->id, $known, true)) {
                $pending[self::key($photo->file_disk, $path)] = $photo;
            }
        }
        if ($pending === []) {
            return;
        }

        $previews = rescue(fn () => Cache::many(array_keys($pending)), []);
        $missing = [];
        foreach ($pending as $key => $photo) {
            if (is_string($previews[$key] ?? null)) {
                $photo->setAttribute('grid_preview', 'data:image/webp;base64,'.$previews[$key]);
            } else {
                $missing[] = $photo->id;
            }
        }

        if ($missing && config('queue.default') !== 'sync') {
            rescue(static function () use ($event, $missing): void {
                if (Cache::add('gallery-warm:'.$event->id, true, 60)) {
                    WarmGalleryPreviews::dispatch($event->id, $missing);
                }
            });
        }
    }
}
