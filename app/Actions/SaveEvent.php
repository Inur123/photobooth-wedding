<?php

namespace App\Actions;

use App\Models\Event;
use App\Support\MediaRemoval;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

final class SaveEvent
{
    /** @param array<string, mixed> $data */
    public function handle(Event $event, array $data): void
    {
        $cover = $data['cover'] ?? null;
        $remove = $data['remove_cover'] ?? false;
        unset($data['cover'], $data['remove_cover']);
        $oldCover = $event->cover_path;
        $path = null;

        if ($cover instanceof UploadedFile) {
            $path = $cover->store('event-covers', 'public');
            if (! $path) {
                throw ValidationException::withMessages(['cover' => 'Sampul belum tersimpan. Silakan coba lagi.']);
            }
            $data['cover_path'] = $path;
        } elseif ($remove) {
            $data['cover_path'] = null;
        }

        try {
            DB::transaction(function () use ($event, $data, $oldCover) {
                $event->fill($data)->saveOrFail();
                if ($oldCover && $oldCover !== $event->cover_path) {
                    MediaRemoval::schedule('public', $oldCover);
                }
            });
        } catch (Throwable $failure) {
            if ($path && ! Event::where('cover_path', $path)->exists()) {
                MediaRemoval::schedule('public', $path);
            }

            throw $failure;
        }
    }
}
