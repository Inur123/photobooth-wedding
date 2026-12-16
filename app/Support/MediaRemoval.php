<?php

namespace App\Support;

use App\Models\Contribution;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class MediaRemoval
{
    public static function deleteContribution(Contribution $contribution): void
    {
        DB::transaction(function () use ($contribution) {
            $item = Contribution::lockForUpdate()->findOrFail($contribution->id);
            self::schedule($item->file_disk, $item->file_path);
            self::schedule($item->file_disk, $item->thumbnail_path);
            $item->delete();
        });
    }

    public static function deleteEvent(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            self::schedule('public', $locked->cover_path);
            foreach ($locked->contributions()->lockForUpdate()->lazyById(100) as $item) {
                self::schedule($item->file_disk, $item->file_path);
                self::schedule($item->file_disk, $item->thumbnail_path);
            }
            $locked->delete();
        });
    }

    public static function schedule(string $disk, ?string $path): void
    {
        if (! $path) {
            return;
        }

        DB::table('media_deletions')->updateOrInsert(
            ['disk' => $disk, 'path' => $path],
            ['created_at' => now()],
        );

        DB::afterCommit(static fn () => self::remove($disk, $path));
    }

    public static function retry(): void
    {
        DB::table('media_deletions')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                self::remove($row->disk, $row->path);
            }
        });
    }

    private static function remove(string $disk, string $path): void
    {
        try {
            $storage = Storage::disk($disk);
            if (! $storage->delete($path) && $storage->exists($path)) {
                throw new RuntimeException('Berkas media belum terhapus.');
            }
            GalleryPreviews::forget($disk, $path);
            DB::table('media_deletions')->where(['disk' => $disk, 'path' => $path])->delete();
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
