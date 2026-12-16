<?php

namespace Tests\Feature;

use App\Enums\GalleryVisibility;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\User;
use Aws\MockHandler;
use Aws\Result;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContributionPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_name_and_visibility_are_required_for_every_submission_type(): void
    {
        $event = Event::factory()->create();
        foreach (['photo', 'video', 'voice', 'wish'] as $type) {
            $this->post(route('event.contributions.store', $event), [
                'type' => $type, 'guest_name' => '   ', 'message' => 'Selamat!',
            ])->assertSessionHasErrors(['guest_name', 'visibility']);
        }
        $this->assertDatabaseCount('contributions', 0);
    }

    public function test_private_uploads_are_saved_outside_public_storage_and_hidden_from_guests(): void
    {
        Storage::fake('r2');
        Storage::fake('public');
        $event = Event::factory()->create();
        $this->post(route('event.contributions.store', $event), [
            'type' => 'photo', 'layout' => 2, 'guest_name' => 'Budi', 'visibility' => 'private',
            'file' => UploadedFile::fake()->image('photobox.jpg'),
        ])->assertSessionHasNoErrors();

        $photo = $event->contributions()->firstOrFail();
        $this->assertSame('private', $photo->visibility);
        $this->assertSame('r2', $photo->file_disk);
        Storage::disk('r2')->assertExists($photo->file_path);
        Storage::disk('public')->assertMissing($photo->file_path);
        $mediaUrl = route('contributions.media', $photo);
        $this->get($mediaUrl)->assertNotFound();
        $this->get($mediaUrl.'?download=1')->assertNotFound();
        $this->get(route('event.section', ['event' => $event, 'section' => 'album']))
            ->assertInertia(fn ($page) => $page->where('canViewPrivate', false)->has('contributions.data', 0)->missing('event.owner_access_token'));
        $this->actingAs(User::factory()->create())->get($mediaUrl)->assertNotFound();
        $this->assertSame($mediaUrl, $photo->file_url);
        $this->actingAs(User::factory()->admin()->create())->get($mediaUrl)
            ->assertOk()->assertHeaderMissing('Location')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_remote_media_stays_on_the_app_domain_and_supports_video_seeking(): void
    {
        $mock = new MockHandler;
        $mock->append(
            new Result(['ContentLength' => 5]),
            new Result(['Body' => Utils::streamFor('bcd'), 'ContentLength' => 3, 'ContentRange' => 'bytes 1-3/5']),
            new Result(['Body' => Utils::streamFor('abcde'), 'ContentLength' => 5]),
        );
        config(['filesystems.disks.r2' => [
            'driver' => 's3', 'region' => 'auto', 'bucket' => 'media', 'key' => 'fixture', 'secret' => 'fixture',
            'endpoint' => 'https://files.example.test', 'handler' => $mock, 'use_path_style_endpoint' => true,
        ]]);
        Storage::forgetDisk('r2');
        $video = Contribution::factory()->create([
            'file_disk' => 'r2', 'file_path' => 'private/sample.mp4', 'mime_type' => 'video/mp4',
            'type' => 'video', 'visibility' => 'public', 'processing_status' => 'done',
        ]);
        $url = route('contributions.media', $video);
        $this->head($url)->assertOk()->assertHeader('Content-Length', '5');
        $response = $this->get($url, ['Range' => 'bytes=1-3']);
        $response->assertStatus(206)->assertHeader('Content-Range', 'bytes 1-3/5')
            ->assertHeader('Content-Type', 'video/mp4')->assertHeaderMissing('Location')->assertStreamedContent('bcd');
        $this->assertSame('bytes=1-3', $mock->getLastCommand()['Range']);
        $this->assertStringNotContainsString('files.example.test', $response->headers->get('Content-Security-Policy'));
        $this->get($url.'?download=1')->assertOk()->assertDownload('momen.mp4')->assertStreamedContent('abcde');
        $video->update(['is_approved' => false]);
        $this->get($url)->assertNotFound();
    }

    public function test_public_feed_excludes_private_and_moderated_items_for_all_media_types(): void
    {
        $event = Event::factory()->create();
        $visible = Contribution::factory()->for($event)->create(['visibility' => 'public']);
        foreach (['photo', 'video', 'voice', 'wish'] as $type) {
            Contribution::factory()->for($event)->create(['type' => $type, 'visibility' => 'private']);
            Contribution::factory()->for($event)->create(['type' => $type, 'visibility' => 'public', 'is_approved' => false]);
        }
        $this->get(route('event.gallery', $event))->assertInertia(fn ($page) => $page
            ->has('contributions.data', 1)->where('contributions.data.0.id', $visible->id)->missing('contributions.data.0.file_path'));
    }

    public function test_owner_link_grants_access_only_to_its_event_and_keeps_token_out_of_guest_payload(): void
    {
        Storage::fake('local');
        $event = Event::factory()->create(['gallery_visibility' => GalleryVisibility::Private]);
        $other = Event::factory()->create();
        Storage::disk('local')->put('private.jpg', 'private photo');
        Storage::disk('local')->put('thumb.jpg', 'private thumbnail');
        $photo = Contribution::factory()->for($event)->create([
            'visibility' => 'private', 'file_path' => 'private.jpg', 'thumbnail_path' => 'thumb.jpg', 'file_disk' => 'local',
        ]);
        $otherPhoto = Contribution::factory()->for($other)->create(['visibility' => 'private', 'file_path' => 'private.jpg', 'file_disk' => 'local']);
        $this->get(route('event.owner', ['event' => $event, 'token' => 'wrong']))->assertNotFound();
        $this->get($photo->thumbnail_url)->assertNotFound();
        $this->get(route('event.owner', ['event' => $event, 'token' => $event->owner_access_token]))
            ->assertRedirect(route('event.owner.album', [$event, 'album']));
        $this->get(route('event.owner.album', [$event, 'album']))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('canViewPrivate', true)
                ->where('canViewGallery', true)
                ->missing('ownerToken')->where('ownerView', true)
                ->has('contributions.data', 1)
                ->missing('event.owner_access_token'));
        // Guest route on private event never displays private contributions:
        $this->get(route('event.section', ['event' => $event, 'section' => 'album']))
            ->assertInertia(fn ($page) => $page
                ->where('canViewPrivate', false)
                ->where('canViewGallery', false)
                ->has('contributions', 0));
        $this->get(route('event.gallery', $event))->assertInertia(fn ($page) => $page
            ->where('canViewPrivate', true)->has('contributions.data', 1)->missing('event.owner_access_token'));
        $this->get($photo->file_url)->assertOk();
        $this->get($photo->thumbnail_url)->assertOk();
        $this->get($photo->file_url.'?download=1')->assertDownload('private.jpg');
        $this->get($otherPhoto->file_url)->assertNotFound();
        $photo->update(['is_approved' => false]);
        $this->get($photo->file_url)->assertNotFound();
        $this->actingAs(User::factory()->admin()->create())->get($photo->file_url)->assertOk();
    }

    public function test_private_event_cannot_publish_a_submission_even_when_client_sends_public(): void
    {
        $event = Event::factory()->create(['gallery_visibility' => GalleryVisibility::Private]);
        $this->post(route('event.contributions.store', $event), [
            'type' => 'wish', 'guest_name' => 'Budi', 'message' => 'Untuk kalian.', 'visibility' => 'public',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contributions', ['event_id' => $event->id, 'visibility' => 'private']);
    }

    public function test_media_respects_approval_and_event_privacy_and_serves_the_original_file(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('photobox.jpg');
        Storage::disk('local')->put('photobox.jpg', $file->getContent());
        $photo = Contribution::factory()->create(['file_path' => 'photobox.jpg', 'file_disk' => 'local', 'visibility' => 'public']);
        $response = $this->get($photo->file_url)->assertOk();
        $this->assertSame(hash_file('sha256', Storage::disk('local')->path('photobox.jpg')), hash_file('sha256', $response->baseResponse->getFile()->getPathname()));
        $this->get($photo->file_url.'?download=1')->assertDownload('photobox.jpg');
        $photo->update(['is_approved' => false]);
        $this->get($photo->file_url)->assertNotFound();
        $photo->update(['is_approved' => true]);
        $photo->event->update(['gallery_visibility' => GalleryVisibility::Private]);
        $this->get($photo->file_url)->assertNotFound();
    }
}
