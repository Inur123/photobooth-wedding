<?php

namespace App\Jobs;

use App\Models\Event;
use App\Support\EventArchive;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\FailOnTimeout;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Throwable;

#[Tries(1)]
#[Timeout(600)]
#[FailOnTimeout]
class PrepareEventArchive implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $eventId, public string $clientId, public string $archiveId,
    ) {}

    public function handle(): void
    {
        $event = Event::findOrFail($this->eventId);
        $key = EventArchive::key($event, $this->clientId);
        if ($event->user_id !== $this->clientId || ! $event->galleryAvailable() || ! $event->package?->allow_zip_download
            || ! $event->user?->is_active || ! $event->user->hasVerifiedEmail()) {
            if (Cache::get($key.'.pending') === $this->archiveId) {
                Cache::forget($key.'.pending');
                Cache::forget($key);
            }

            return;
        }
        $revision = EventArchive::revision($event);
        $path = EventArchive::build($event, $this->archiveId);
        if (Cache::get($key.'.pending') !== $this->archiveId) {
            File::delete($path);

            return;
        }
        $expiresAt = now()->addMinutes(15);
        Cache::put($key, [
            'state' => 'ready',
            'id' => $this->archiveId,
            'revision' => $revision,
            'expires_at' => $expiresAt->getTimestamp(),
        ], $expiresAt);
        Cache::forget($key.'.pending');
    }

    public function failed(Throwable $exception): void
    {
        $key = "archive:{$this->eventId}:{$this->clientId}";
        if (Cache::get($key.'.pending') === $this->archiveId) {
            Cache::put($key, ['state' => 'failed'], now()->addMinutes(15));
            Cache::forget($key.'.pending');
        }
    }
}
