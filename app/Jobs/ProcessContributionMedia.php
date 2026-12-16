<?php

namespace App\Jobs;

use App\Enums\GalleryVisibility;
use App\Events\ContributionUpdated;
use App\Models\Contribution;
use App\Support\GalleryPreviews;
use App\Support\MediaRemoval;
use GdImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Backoff;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\WithoutRelations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

#[Tries(3)]
#[Backoff(30)]
#[DeleteWhenMissingModels]
#[WithoutRelations]
class ProcessContributionMedia implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Contribution $contribution)
    {
        $queue = config('queue.photos');
        if (is_string($queue) && $queue !== '') {
            $this->onQueue($queue);
        }
    }

    public function handle(): void
    {
        $contribution = $this->contribution->fresh();
        if (! $contribution || $contribution->type->value !== 'photo'
            || ! $contribution->file_path || $contribution->processing_status === 'done') {
            return;
        }

        $path = $contribution->file_path;
        $disk = Storage::disk($contribution->file_disk);
        $newPath = dirname($path).'/'.Str::uuid().'.webp';

        $preview = null;
        $thumbnailPath = null;
        $written = false;
        try {
            $source = $disk->get($path);
            if (! $source) {
                throw new RuntimeException('Foto asli tidak tersedia.');
            }

            $size = @getimagesizefromstring($source);
            if (! $size || $size[0] * $size[1] > 16000000) {
                throw new RuntimeException('Dimensi foto tidak didukung.');
            }
            $image = (new ImageManager(new Driver))->decodeBinary($source);
            unset($source);
            $image->orient();
            $image->scaleDown(2048, 2048);
            $width = $image->width();
            $height = $image->height();
            $encoded = (string) $image->encodeUsingFormat(Format::WEBP, quality: 85);
            $color = $this->sampleDominantColorGd($image->core()->native());

            $written = $encoded !== '' && $disk->put($newPath, $encoded, ['visibility' => 'private']);
            if (! $written || $disk->get($newPath) !== $encoded) {
                throw new RuntimeException('Hasil konversi foto gagal diverifikasi.');
            }

            if ($width > 384 || $height > 480) {
                $thumbnailPath = dirname($path).'/'.Str::uuid().'-preview.webp';
                try {
                    $image->scaleDown(384, 480);
                    $preview = (string) $image->encodeUsingFormat(Format::WEBP, quality: 72);
                    if ($preview === '' || ! $disk->put($thumbnailPath, $preview, ['visibility' => 'private'])) {
                        throw new RuntimeException('Pratinjau foto gagal disimpan.');
                    }
                } catch (Throwable $e) {
                    report($e);
                    MediaRemoval::schedule($contribution->file_disk, $thumbnailPath);
                    $thumbnailPath = null;
                    $preview = null;
                }
            }

            // Only the worker that still owns the source may replace its database reference.
            $published = DB::transaction(function () use ($contribution, $path, $newPath, $thumbnailPath, $width, $height, $color, $encoded) {
                $changed = Contribution::whereKey($contribution->id)
                    ->where('file_path', $path)->where('processing_status', '!=', 'done')
                    ->update([
                        'file_path' => $newPath,
                        'thumbnail_path' => $thumbnailPath,
                        'mime_type' => 'image/webp',
                        'size_bytes' => strlen($encoded),
                        'width' => $width,
                        'height' => $height,
                        'dominant_color' => $color,
                        'processing_status' => 'done',
                    ]);
                MediaRemoval::schedule($contribution->file_disk, $changed ? $path : $newPath);
                MediaRemoval::schedule($contribution->file_disk, $changed ? $contribution->thumbnail_path : $thumbnailPath);

                return $changed === 1;
            });
        } catch (Throwable $exception) {
            if ($written && ! Contribution::where('file_path', $newPath)->exists()) {
                MediaRemoval::schedule($contribution->file_disk, $newPath);
                MediaRemoval::schedule($contribution->file_disk, $thumbnailPath);
            }
            if ($this->job && config('queue.default') !== 'sync') {
                // The worker applies backoff and calls failed() after the final attempt.
                throw $exception;
            }
            report($exception);
            $this->failed($exception);

            return;
        }

        if ($published && ($updated = $contribution->fresh('event'))) {
            if ($preview !== null && $updated->is_approved && $updated->visibility === 'public'
                && $updated->event?->gallery_visibility === GalleryVisibility::Public) {
                GalleryPreviews::remember($updated, $preview);
            }

            event(new ContributionUpdated($updated));
        }
    }

    /**
     * Ambil warna dominan dengan rata-rata sampel piksel dari tengah gambar menggunakan GD.
     */
    private function sampleDominantColorGd(mixed $gd): string
    {
        if (! $gd instanceof GdImage) {
            return '#cccccc';
        }

        $w = imagesx($gd);
        $h = imagesy($gd);
        $totalR = 0;
        $totalG = 0;
        $totalB = 0;
        $count = 0;

        // Sampel 5×5 area di tengah gambar (25-75% dari width/height)
        $stepX = max(1, (int) ($w * 0.5 / 5));
        $stepY = max(1, (int) ($h * 0.5 / 5));

        for ($x = (int) ($w * 0.25); $x <= (int) ($w * 0.75); $x += $stepX) {
            for ($y = (int) ($h * 0.25); $y <= (int) ($h * 0.75); $y += $stepY) {
                $rgb = imagecolorat($gd, $x, $y);
                if ($rgb === false) {
                    continue;
                }
                $totalR += ($rgb >> 16) & 0xFF;
                $totalG += ($rgb >> 8) & 0xFF;
                $totalB += $rgb & 0xFF;
                $count++;
            }
        }

        if ($count === 0) {
            return '#cccccc';
        }

        return sprintf('#%02x%02x%02x',
            (int) ($totalR / $count),
            (int) ($totalG / $count),
            (int) ($totalB / $count),
        );
    }

    public function failed(Throwable $exception): void
    {
        Contribution::whereKey($this->contribution->id)->where('processing_status', 'pending')->update(['processing_status' => 'failed']);
    }
}
