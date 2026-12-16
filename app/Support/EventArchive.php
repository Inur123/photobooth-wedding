<?php

namespace App\Support;

use App\Enums\ContributionType;
use App\Models\Event;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

final class EventArchive
{
    public static function key(Event $event, string $userId): string
    {
        return "archive:{$event->id}:{$userId}";
    }

    public static function path(string $id): string
    {
        return storage_path("app/exports/{$id}.zip");
    }

    /** @return array{state: string, id?: string, expires_at?: int}|null */
    public static function status(Event $event, string $userId): ?array
    {
        if (! $event->galleryAvailable() || ! $event->package?->allow_zip_download) {
            return null;
        }

        $archive = Cache::get(self::key($event, $userId));
        if (! is_array($archive) || ! in_array($archive['state'] ?? null, ['pending', 'failed', 'ready'], true)) {
            return null;
        }
        if ($archive['state'] !== 'ready') {
            return ['state' => $archive['state']];
        }

        $id = $archive['id'] ?? null;
        if (! is_string($id) || ! Str::isUuid($id) || ! is_file(self::path($id))
            || ! is_int($archive['expires_at'] ?? null) || $archive['expires_at'] <= now()->getTimestamp()
            || ($archive['revision'] ?? null) !== self::revision($event)) {
            return ['state' => 'stale'];
        }

        return ['state' => 'ready', 'id' => $id, 'expires_at' => $archive['expires_at']];
    }

    public static function revision(Event $event): string
    {
        $hash = hash_init('sha256');
        foreach ($event->contributions()->where('is_approved', true)->orderBy('id')
            ->select(['id', 'updated_at', 'file_path', 'processing_status'])->cursor() as $item) {
            hash_update($hash, json_encode($item->getAttributes(), JSON_THROW_ON_ERROR));
        }

        return hash_final($hash);
    }

    public static function build(Event $event, string $id): string
    {
        $path = self::path($id);
        $directory = dirname($path).'/'.$id;
        File::ensureDirectoryExists($directory, 0700);
        $zip = new ZipArchive;
        $total = 0;
        $capacity = min(2147483648, (int) ((disk_free_space($directory) - 134217728) / 2));
        $wishes = '';
        $entries = 0;
        try {
            if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                throw new RuntimeException('Gagal membuat arsip.');
            }
            foreach ($event->contributions()->where('is_approved', true)->lazyById(100) as $item) {
                $author = $item->guest_name ?: 'Tamu';
                if ($item->type === ContributionType::Wish) {
                    $wishes .= $author."\n".$item->message."\n\n";

                    continue;
                }
                if (! $item->file_path || $item->processing_status !== 'done') {
                    throw new RuntimeException('Ada media yang belum tersedia.');
                }
                $disk = Storage::disk($item->file_disk);
                $size = $disk->size($item->file_path);
                $total += $size;
                if ($total > $capacity) {
                    throw new RuntimeException('Arsip melebihi kapasitas ekspor.');
                }
                $input = $disk->readStream($item->file_path);
                if (! is_resource($input)) {
                    throw new RuntimeException('Media tidak dapat dibaca.');
                }
                $tmp = $directory.'/'.$item->id;
                try {
                    $written = file_put_contents($tmp, $input);
                    if (! $written || $written !== $size) {
                        throw new RuntimeException('Media tidak lengkap.');
                    }
                } finally {
                    fclose($input);
                }
                $name = sprintf('%03d_%s_%s.%s', ++$entries, $item->type->value,
                    Str::slug($author), pathinfo($item->file_path, PATHINFO_EXTENSION));
                if (! $zip->addFile($tmp, $name) || ! $zip->setCompressionName($name, ZipArchive::CM_STORE)) {
                    throw new RuntimeException('Gagal menambahkan media.');
                }
            }
            if ($wishes !== '') {
                if (! $zip->addFromString('wishes.txt', $wishes)) {
                    throw new RuntimeException('Gagal menambahkan ucapan.');
                }
                $entries++;
            }
            if (! $entries || $zip->numFiles !== $entries || ! $zip->close()) {
                throw new RuntimeException('Arsip tidak lengkap.');
            }

            return $path;
        } catch (Throwable $exception) {
            unset($zip);
            File::delete($path);
            throw $exception;
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public static function cleanup(): void
    {
        $root = storage_path('app/exports');
        foreach (glob($root.'/*') ?: [] as $path) {
            if (filemtime($path) < now()->subHour()->timestamp) {
                is_dir($path) ? File::deleteDirectory($path) : File::delete($path);
            }
        }
    }
}
