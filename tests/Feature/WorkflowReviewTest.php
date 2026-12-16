<?php

namespace Tests\Feature;

use App\Events\ContributionUpdated;
use App\Events\PackageUpdated;
use App\Jobs\ProcessContributionMedia;
use App\Models\Contribution;
use App\Models\Event;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event as Events;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;
use ZipArchive;

final class WorkflowReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_deep_gallery_refresh_checks_only_visible_photo_ids_in_cursor_order(): void
    {
        $event = Event::factory()->create();
        $photos = Contribution::factory()->for($event)->count(181)->create(['created_at' => now()->subHour()]);
        Contribution::factory()->for($event)->create(['visibility' => 'private']);
        Contribution::factory()->for($event)->create(['is_approved' => false]);
        Contribution::factory()->for($event)->wish()->create();

        $expected = $photos->sortByDesc('id')->take(180)->pluck('id')->all();
        $url = route('event.section', [$event, 'album']);
        $initial = $this->get($url);
        $initial->assertInertia(fn ($page) => $page
            ->missing('galleryIds')->has('contributions.data', 15)->where('totalContributions', 181));
        $headers = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => $initial->viewData('page')['version'] ?? '',
            'X-Inertia-Partial-Component' => 'event/Show',
            'X-Inertia-Partial-Data' => 'galleryIds',
            'X-Gallery-Window' => '180',
        ];
        $this->get($url, $headers)->assertOk()->assertJsonPath('props.galleryIds', $expected)
            ->assertJsonMissingPath('props.contributions');
        Contribution::whereKey($expected[165])->update(['is_approved' => false]);
        $this->get($url, $headers)->assertOk()->assertJsonCount(180, 'props.galleryIds')
            ->assertDontSee($expected[165]);
    }

    public function test_album_includes_photo_older_than_fifteen_wishes(): void
    {
        $event = Event::factory()->create();
        Contribution::factory()->for($event)->create(['created_at' => now()->subHour()]);
        Contribution::factory()->for($event)->wish()->count(15)->create();
        $response = $this->get(route('event.section', [$event, 'album']))->assertOk();
        $list = $response->viewData('page')['props']['contributions']['data'];
        $this->assertNotEmpty($list);
        $this->assertSame(1, collect($list)->where('type', 'photo')->count(), 'Foto harus muncul di halaman awal album');
    }

    public function test_remove_event_and_its_media(): void
    {
        $media = Storage::fake('r2');
        $covers = Storage::fake('public');
        $event = Event::factory()->create(['cover_path' => 'event-covers/fixture.jpg']);
        $contribution = Contribution::factory()->for($event)->create(['file_disk' => 'r2']);
        $media->put($contribution->file_path, 'fixture');
        $covers->put($event->cover_path, 'fixture');
        $this->actingAs(User::factory()->admin()->create())->delete(route('events.destroy', $event))->assertRedirect();
        $this->assertDatabaseMissing('contributions', ['event_id' => $event->id]);
        $this->assertSame([false, false], [$media->exists($contribution->file_path), $covers->exists($event->cover_path)], 'Status keberadaan file R2 dan sampul setelah acara dihapus');
    }

    public function test_same_day_event_is_active_at_creation(): void
    {
        $package = Package::factory()->create();
        $this->actingAs(User::factory()->admin()->create())->post(route('events.store'), [
            'package_id' => $package->id, 'party_one_name' => 'Acara Uji', 'category' => 'wedding',
            'gallery_visibility' => 'public', 'event_date' => now('Asia/Jakarta')->toDateString(),
            'is_manual_status' => false,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('active', Event::firstOrFail()->status->value);
    }

    public function test_manual_status_and_corporate_category_follow_the_event_form(): void
    {
        $package = Package::factory()->create();
        $input = ['package_id' => $package->id, 'party_one_name' => 'Kantor Uji', 'category' => 'corporate',
            'is_manual_status' => true, 'gallery_visibility' => 'private'];
        $this->actingAs(User::factory()->admin()->create())->post(route('events.store'), $input)->assertSessionHasErrors('status');
        $this->post(route('events.store'), $input + ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('events', ['category' => 'corporate', 'status' => 'closed']);
    }

    public function test_filtered_notes_and_reels_load_the_second_page_without_other_types(): void
    {
        $event = Event::factory()->create();
        Contribution::factory()->for($event)->wish()->count(18)->create();
        foreach (['voice' => 'catatan', 'video' => 'reels'] as $type => $section) {
            Contribution::factory()->for($event)->count(16)->create(['type' => $type]);
            $params = ['event' => $event, 'section' => $section];
            if ($type === 'voice') {
                $params['filter'] = 'voice';
            }
            $props = $this->get(route('event.section', $params))->assertOk()->viewData('page')['props'];
            $this->assertSame(16, $props['totalContributions']);
            $this->assertCount(15, $props['contributions']['data']);
            $cursor = $props['contributions']['next_cursor'];
            $this->assertNotEmpty($cursor);
            $this->get(route('event.section', $params + ['cursor' => $cursor]))
                ->assertInertia(fn ($page) => $page->has('contributions.data', 1)->where('contributions.data.0.type', $type));
        }
    }

    public function test_package_update_notifies_once(): void
    {
        $package = Package::factory()->create();
        Events::fake([PackageUpdated::class]);
        $this->actingAs(User::factory()->admin()->create())->put(route('packages.update', $package), [
            'name' => 'Paket Uji', 'price' => 125000,
        ])->assertSessionHasNoErrors()->assertRedirect();
        Events::assertDispatchedTimes(PackageUpdated::class, 1);
    }

    public function test_expiry_deactivates_gallery(): void
    {
        $event = Event::factory()->expired()->create(['event_date' => now()->subDays(31)->toDateString()]);
        Contribution::factory()->for($event)->wish()->create();
        $response = $this->get(route('event.section', [$event, 'album']));
        if ($response->getStatusCode() !== 200) {
            $this->assertContains($response->getStatusCode(), [403, 404, 410]);

            return;
        }
        $props = $response->viewData('page')['props'];
        $this->assertSame([false, false, 0], [$props['isOpen'], $props['canViewGallery'], count($props['contributions']['data'] ?? [])]);
    }

    public function test_failed_webp_write_keeps_original(): void
    {
        $event = Event::factory()->create();
        $contribution = Contribution::factory()->for($event)->create(['file_disk' => 'r2', 'processing_status' => 'pending']);
        $file = UploadedFile::fake()->image('fixture.jpg', 80, 80);
        $disk = Mockery::mock();
        $disk->shouldReceive('exists')->andReturn(true);
        $disk->shouldReceive('get')->andReturn($file->getContent());
        $disk->shouldReceive('put')->once()->andReturn(false);
        $deleted = false;
        $disk->shouldReceive('delete')->andReturnUsing(function () use (&$deleted) {
            $deleted = true;

            return true;
        });
        Storage::shouldReceive('disk')->with('r2')->andReturn($disk);
        Events::fake([ContributionUpdated::class]);
        (new ProcessContributionMedia($contribution))->handle();
        $this->assertSame([false, false], [$deleted, $contribution->fresh()->processing_status === 'done'], 'File asli dihapus dan proses ditandai selesai');
    }

    public function test_zip_reports_missing_media(): void
    {
        Storage::fake('r2');
        $client = User::factory()->create();
        $package = Package::factory()->create(['allow_zip_download' => true]);
        $event = Event::factory()->create(['user_id' => $client->id, 'package_id' => $package->id]);
        $contribution = Contribution::factory()->for($event)->create(['file_disk' => 'r2']);
        Storage::disk('r2')->put($contribution->file_path, 'fixture');
        Contribution::factory()->for($event)->create(['file_disk' => 'r2']);
        $download = $this->actingAs($client)->get(route('client.events.download-zip', $event));
        $download->assertConflict();
    }

    public function test_zip_contains_promised_wishes_file(): void
    {
        Storage::fake('r2');
        $client = User::factory()->create();
        $package = Package::factory()->create(['allow_zip_download' => true]);
        $event = Event::factory()->create(['user_id' => $client->id, 'package_id' => $package->id]);
        $contribution = Contribution::factory()->for($event)->create(['file_disk' => 'r2']);
        Storage::disk('r2')->put($contribution->file_path, 'fixture');
        Contribution::factory()->for($event)->wish()->create(['message' => 'Selamat berbahagia!']);
        $download = $this->actingAs($client)->get(route('client.events.download-zip', $event))->assertOk();
        $path = $download->baseResponse->getFile()->getPathname();
        $zip = new ZipArchive;
        $zip->open($path);
        $text = $zip->getFromName('wishes.txt');
        $zip->close();
        unlink($path);
        $this->assertStringContainsString('Selamat berbahagia!', (string) $text);
    }

    public function test_closed_album_remains_readable_without_new_submissions(): void
    {
        $event = Event::factory()->closed()->create();
        Contribution::factory()->for($event)->wish()->create();
        $response = $this->get(route('event.section', [$event, 'catatan']))->assertOk();
        $props = $response->viewData('page')['props'];
        $this->assertSame([false, true, 1], [$props['isOpen'], $props['canViewGallery'], count($props['contributions']['data'] ?? [])]);
    }

    public function test_successful_webp_write_saves_new_image(): void
    {
        $disk = Storage::fake('r2');
        $event = Event::factory()->create();
        $contribution = Contribution::factory()->for($event)->create(['file_disk' => 'r2', 'processing_status' => 'pending']);
        $disk->put($contribution->file_path, UploadedFile::fake()->image('fixture.jpg', 80, 80)->getContent());
        Events::fake([ContributionUpdated::class]);
        (new ProcessContributionMedia($contribution))->handle();
        $this->assertSame('done', $contribution->fresh()->processing_status);
        $this->assertSame('image/webp', $contribution->fresh()->mime_type);
        $disk->assertExists($contribution->fresh()->file_path);
    }
}
