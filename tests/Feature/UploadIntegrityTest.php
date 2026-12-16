<?php

namespace Tests\Feature;

use App\Enums\GalleryVisibility;
use App\Jobs\ProcessContributionMedia;
use App\Jobs\WarmGalleryPreviews;
use App\Models\Contribution;
use App\Models\Event;
use App\Support\MediaRemoval;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class UploadIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_limit_is_per_guest_and_event_on_shared_wifi(): void
    {
        $event = Event::factory()->create();
        $url = route('event.contributions.store', $event);
        $wish = ['type' => 'wish', 'guest_name' => 'Tamu', 'visibility' => 'public'];
        $this->withCookie(config('session.cookie'), Str::random(40))->withCredentials();
        for ($i = 1; $i <= 10; $i++) {
            $this->post($url, $wish + ['message' => "Selamat ke $i"])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->postJson($url, $wish + ['message' => 'Selamat!'])->assertTooManyRequests()->assertHeader('Retry-After');
        $form = route('event.section', [$event, 'titip']);
        $this->from($form)->post($url, $wish + ['message' => 'Selamat!'], ['X-Inertia' => 'true'])
            ->assertRedirect($form)->assertSessionHasErrors(['retry_after', 'message'])->assertHeader('Retry-After');
        $this->post(route('event.contributions.store', Event::factory()->create()), $wish + ['message' => 'Acara lain'])
            ->assertRedirect();
        $this->withCookie(config('session.cookie'), Str::random(40));
        $this->post($url, $wish + ['message' => 'Tamu berikutnya'])->assertRedirect();
        $this->assertSame(11, $event->contributions()->count());
        $this->assertDatabaseCount('contributions', 12);
    }

    public function test_grid_previews_follow_visibility_and_full_size_is_preserved(): void
    {
        $disk = Storage::fake('r2');
        $event = Event::factory()->create(['gallery_visibility' => GalleryVisibility::Public]);
        $this->post(route('event.contributions.store', $event), [
            'type' => 'photo', 'layout' => 1, 'guest_name' => 'Alya', 'visibility' => 'public',
            'file' => UploadedFile::fake()->image('foto.jpg', 1200, 600),
        ])->assertSessionHasNoErrors();

        $photo = $event->contributions()->sole();
        $this->assertSame([1200, 600], [$photo->width, $photo->height]);
        $disk->assertExists([$photo->file_path, $photo->thumbnail_path]);
        $preview = $disk->get($photo->thumbnail_path);
        $this->assertSame([384, 192], array_slice(getimagesizefromstring($preview), 0, 2));
        $url = route('event.section', [$event, 'album', 'view' => 'grid']);
        $this->get($url)->assertInertia(fn ($page) => $page
            ->where('contributions.data.0.grid_preview', 'data:image/webp;base64,'.base64_encode($preview))
            ->where('contributions.data.0.thumbnail_url', $photo->thumbnail_url)
            ->missing('contributions.data.0.thumbnail_path'));
        $this->get($url, ['X-Gallery-Known' => $photo->id])
            ->assertInertia(fn ($page) => $page->missing('contributions.data.0.grid_preview'));
        $this->get(route('event.section', [$event, 'album']))
            ->assertInertia(fn ($page) => $page->missing('contributions.data.0.grid_preview'));
        $this->get($photo->thumbnail_url)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $photo->update(['is_approved' => false]);
        $this->get($url)->assertInertia(fn ($page) => $page->has('contributions.data', 0));
        $this->get($photo->thumbnail_url)->assertNotFound();
        $photo->update(['is_approved' => true, 'visibility' => 'private']);
        $this->get($url)->assertInertia(fn ($page) => $page->has('contributions.data', 0));
        $this->get($photo->thumbnail_url)->assertNotFound();
        MediaRemoval::deleteContribution($photo);
        $disk->assertMissing([$photo->file_path, $photo->thumbnail_path]);
    }

    public function test_photo_queue_can_run_separately(): void
    {
        Queue::fake();
        Storage::fake('r2');
        config(['queue.photos' => 'photos']);
        $event = Event::factory()->create();
        $this->post(route('event.contributions.store', $event), [
            'type' => 'photo', 'layout' => 1, 'guest_name' => 'Tamu', 'visibility' => 'private',
            'file' => UploadedFile::fake()->image('foto.jpg', 800, 600),
        ])->assertSessionHasNoErrors();
        Queue::assertPushedOn('photos', ProcessContributionMedia::class);
        $this->assertSame('pending', $event->contributions()->sole()->processing_status);
    }

    public function test_legacy_previews_are_batched_and_recheck_visibility(): void
    {
        $disk = Storage::fake('local');
        $event = Event::factory()->create(['gallery_visibility' => GalleryVisibility::Public]);
        $old = Contribution::factory()->for($event)->count(2)->create(['file_disk' => 'local', 'visibility' => 'public']);
        foreach ($old as $photo) {
            $disk->put($photo->file_path, UploadedFile::fake()->image('foto.jpg', 640, 360)->getContent());
        }
        config(['queue.default' => 'database']);
        Queue::fake();
        $grid = route('event.section', [$event, 'album', 'view' => 'grid']);
        $this->get($grid)->assertOk();
        $this->get($grid)->assertOk();
        Queue::assertPushedTimes(WarmGalleryPreviews::class, 1);
        $old[1]->update(['is_approved' => false]);
        (new WarmGalleryPreviews($event->id, $old->modelKeys()))->handle();
        $old[1]->update(['is_approved' => true]);
        $items = collect($this->get($grid)->viewData('page')['props']['contributions']['data'])->keyBy('id');
        $this->assertStringStartsWith('data:image/webp;base64,', $items[$old[0]->id]['grid_preview']);
        $this->assertArrayNotHasKey('grid_preview', $items[$old[1]->id]);
        $this->assertCount(2, $disk->allFiles());
    }

    public function test_wishes_reject_attachments_and_invalid_submission_ids(): void
    {
        $disk = Storage::fake('r2');
        $event = Event::factory()->create();
        $this->post(route('event.contributions.store', $event), [
            'guest_name' => 'Tamu', 'type' => 'wish', 'message' => 'Selamat!', 'visibility' => 'public',
            'client_upload_id' => 'invalid', 'file' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertSessionHasErrors(['file', 'client_upload_id']);
        $this->assertSame([], $disk->allFiles());
        $this->assertDatabaseCount('contributions', 0);
    }

    public function test_photo_retry_keeps_one_record_and_one_webp(): void
    {
        $disk = Storage::fake('r2');
        $event = Event::factory()->create();
        $data = ['type' => 'photo', 'layout' => 1, 'guest_name' => 'Tamu', 'visibility' => 'private', 'client_upload_id' => (string) Str::uuid()];
        foreach ([1, 2] as $attempt) {
            $this->post(route('event.contributions.store', $event), $data + ['file' => UploadedFile::fake()->image('foto.jpg', 80, 80)])->assertSessionHasNoErrors();
        }
        $photo = $event->contributions()->sole();
        $this->assertSame('done', $photo->processing_status);
        $this->assertSame([$photo->file_path], $disk->allFiles());
        $this->assertStringEndsWith('.webp', $photo->file_path);
    }

    public function test_video_is_checked_and_duration_comes_from_media(): void
    {
        Storage::fake('r2');
        $event = Event::factory()->create();
        $tmp = tempnam(sys_get_temp_dir(), 'uji');
        try {
            Process::run(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'color=c=blue:s=32x32:r=5', '-t', '1', '-c:v', 'mpeg4', '-f', 'mp4', '-y', $tmp])->throw();
            $this->post(route('event.contributions.store', $event), [
                'type' => 'video', 'guest_name' => 'Tamu', 'visibility' => 'public', 'duration_seconds' => 15,
                'file' => new UploadedFile($tmp, 'rekaman.mp4', test: true),
            ])->assertSessionHasNoErrors();
            $this->assertSame(1, (int) $event->contributions()->sole()->duration_seconds);
        } finally {
            unlink($tmp);
        }
    }

    public function test_long_audio_cannot_pass_with_a_short_client_duration(): void
    {
        $disk = Storage::fake('r2');
        $event = Event::factory()->create();
        $tmp = tempnam(sys_get_temp_dir(), 'uji');
        try {
            Process::run(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'anullsrc=r=8000:cl=mono', '-t', '61', '-f', 'wav', '-y', $tmp])->throw();
            $this->post(route('event.contributions.store', $event), [
                'type' => 'voice', 'guest_name' => 'Tamu', 'visibility' => 'private', 'duration_seconds' => 1,
                'file' => new UploadedFile($tmp, 'rekaman.wav', test: true),
            ])->assertSessionHasErrors('duration_seconds');
            $this->assertSame([], $disk->allFiles());
        } finally {
            unlink($tmp);
        }
    }

    public function test_failed_removal_is_recorded_until_retry_succeeds(): void
    {
        $disk = Mockery::mock();
        $disk->shouldReceive('delete')->with('old.jpg')->twice()->andReturn(false, true);
        $disk->shouldReceive('exists')->with('old.jpg')->once()->andReturn(true);
        Storage::shouldReceive('disk')->with('r2')->andReturn($disk);
        MediaRemoval::schedule('r2', 'old.jpg');
        $this->assertDatabaseHas('media_deletions', ['disk' => 'r2', 'path' => 'old.jpg']);
        MediaRemoval::retry();
        $this->assertDatabaseCount('media_deletions', 0);
    }
}
