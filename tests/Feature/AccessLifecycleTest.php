<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Package;
use App\Models\User;
use App\Support\EventArchive;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AccessLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_redirect_after_sending_uses_the_gallery_tab_even_when_media_was_requested_last(): void
    {
        $event = Event::factory()->create();
        $this->from('/media/contributions/fixture')->post(route('event.contributions.store', $event), [
            'guest_name' => 'Tamu', 'visibility' => 'public', 'message' => 'Selamat!', 'type' => 'wish', 'owner_view' => '1',
        ])->assertRedirect(route('event.section', [$event, 'catatan']));
    }

    public function test_rotating_a_link_revokes_an_existing_session_and_token(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->for($user)->create();
        $old = $event->ownerUrl();
        $album = route('event.owner.album', [$event, 'album']);
        $this->get($old)->assertRedirect($album);
        $this->get($album)->assertOk();
        $this->actingAs(User::factory()->create())->patch(route('event.owner.rotate', $event))->assertForbidden();
        $this->actingAs($user)->patch(route('event.owner.rotate', $event))->assertRedirect();
        $this->app['auth']->forgetGuards();
        $this->get($old)->assertNotFound();
        $this->get($album)->assertNotFound();
        $this->get($event->refresh()->ownerUrl())->assertRedirect($album);
        $this->travel(31)->days();
        $this->get($album)->assertNotFound();
    }

    public function test_transfer_suspension_and_deletion_revoke_owner_links(): void
    {
        $newOwner = User::factory()->create();
        $event = Event::factory()->for(User::factory())->create();
        $old = $event->ownerUrl();
        $event->update(['user_id' => $newOwner->id]);
        $this->get($old)->assertNotFound();
        $old = $event->ownerUrl();
        $newOwner->update(['is_active' => false]);
        $newOwner->update(['is_active' => true]);
        $this->get($old)->assertNotFound();
        $old = $event->refresh()->ownerUrl();
        $newOwner->delete();
        $this->get($old)->assertNotFound();
    }

    public function test_private_channels_compare_complete_uuids_and_event_owner(): void
    {
        $user = User::factory()->create(['id' => 'a1111111-1111-4111-a111-111111111111']);
        $other = User::factory()->create(['id' => 'a2222222-2222-4222-a222-222222222222']);
        $event = Event::factory()->for($user)->create();
        $channels = Broadcast::getChannels();
        $identity = $channels->get('App.Models.User.{id}');
        $owner = $channels->get('events.{eventId}.owner');
        $this->assertTrue($identity($user, $user->id));
        $this->assertFalse($identity($user, $other->id));
        $this->assertTrue($owner($user, $event->id));
        $this->assertFalse($owner($other, $event->id));
        $this->assertFalse($channels->get('admin.events')($user));
    }

    public function test_prepared_archive_rechecks_ownership_moderation_and_expiry(): void
    {
        $user = User::factory()->create();
        $event = Event::factory()->for($user)->for(Package::factory()->state(['allow_zip_download' => true]))->create();
        $wish = Contribution::factory()->for($event)->wish()->create();
        $this->actingAs($user)->post(route('client.events.prepare-zip', $event))->assertRedirect();
        $archive = Cache::get(EventArchive::key($event, $user->id));
        $this->assertSame('ready', $archive['state']);
        $url = route('client.events.download-zip', ['event' => $event, 'archive' => $archive['id']]);
        $show = route('client.events.show', $event);
        try {
            $this->get($show)->assertInertia(fn ($page) => $page
                ->where('archive.state', 'ready')
                ->where('archive.id', $archive['id'])
                ->has('archive.expires_at')
                ->missing('archive.revision'));
            $this->get($url)->assertDownload();
            $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
            $wish->update(['is_approved' => false]);
            $this->actingAs($user)->get($url)->assertConflict();
            $this->get($show)->assertInertia(fn ($page) => $page
                ->where('archive.state', 'stale')
                ->missing('archive.id'));
            $this->travel(16)->minutes();
            $this->get($show)->assertInertia(fn ($page) => $page->where('archive', null));
            $this->get($url)->assertNotFound();
        } finally {
            File::delete(EventArchive::path($archive['id']));
        }
    }
}
