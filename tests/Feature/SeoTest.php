<?php

namespace Tests\Feature;

use App\Enums\EventStatus;
use App\Enums\GalleryVisibility;
use App\Models\Event;
use App\Support\SeoMeta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_complete_seo_open_graph_and_json_ld_tags(): void
    {
        $response = $this->get('/');

        $response->assertOk()->assertInertia(fn ($page) => $page
            ->component('Welcome')
            ->where('faqs', SeoMeta::FAQS)
            ->where('canRegister', Route::has('register')));
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('property="og:title"', false);
        $response->assertSee('property="og:description"', false);
        $response->assertSee('/images/og-image.jpg', false);
        $response->assertSee('/images/og-logo-square.png', false);
        $response->assertSee('/favicon-48x48.png', false);
        $response->assertSee('/site.webmanifest', false);
        $response->assertSee('"@type":"Organization"', false);
        $response->assertSee('"@type":"WebSite"', false);
        $response->assertSee('"@type":"SoftwareApplication"', false);
        $response->assertSee('"@type":"FAQPage"', false);
    }

    public function test_public_policy_pages_and_missing_links_do_not_require_an_account(): void
    {
        $this->get(route('terms'))->assertOk()->assertInertia(fn ($page) => $page->component('TermsOfService'));
        $this->get(route('privacy'))->assertOk()->assertInertia(fn ($page) => $page->component('PrivacyPolicy'));
        $this->get('/missing-public-page')->assertNotFound()->assertInertia(fn ($page) => $page
            ->component('Error')->where('status', 404)->missing('message'));
        $this->assertGuest();
    }

    public function test_unexpected_failures_do_not_expose_internal_details(): void
    {
        config(['app.debug' => true]);
        Route::middleware('web')->get('/test-failure', fn () => throw new RuntimeException('internal-host.example.test'));

        $this->get('/test-failure')->assertServerError()->assertDontSee('internal-host.example.test')
            ->assertInertia(fn ($page) => $page->component('Error')->where('status', 500)->missing('message'));
        $this->getJson('/test-failure')->assertServerError()->assertJsonStructure(['message'])
            ->assertDontSee('internal-host.example.test')->assertJsonMissingPath('trace');
    }

    public function test_private_gallery_excludes_event_metadata_and_uses_a_script_nonce(): void
    {
        $event = Event::factory()->create(['gallery_visibility' => GalleryVisibility::Private]);
        $response = $this->get(route('event.show', $event))->assertOk()
            ->assertSee('content="noindex, nofollow"', false)
            ->assertDontSee('"@type":"Event"', false);
        $policy = $response->headers->get('Content-Security-Policy');
        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[^']+'/", $policy);
        $this->assertStringNotContainsString('unsafe-eval', $policy);
        $this->assertStringNotContainsString('wss://*', $policy);
    }

    public function test_public_event_page_renders_dynamic_whatsapp_and_search_meta_tags(): void
    {
        $event = Event::factory()->create([
            'slug' => 'demo-wedding',
            'party_one_name' => 'Anisa',
            'party_two_name' => 'Rizky',
            'venue' => 'Gedung Arsip Nasional, Jakarta',
            'status' => EventStatus::Active,
            'gallery_visibility' => GalleryVisibility::Public,
        ]);

        $response = $this->get("/e/{$event->slug}");

        $response->assertOk();
        $response->assertSee('Anisa &amp; Rizky — Photobooth &amp; Album Kenangan Digital | titip.moment', false);
        $response->assertSee('Gedung Arsip Nasional, Jakarta', false);
        $response->assertSee('/images/og-image.jpg', false);
        $response->assertSee('/images/og-logo-square.png', false);
        $response->assertSee('content="index, follow', false);
        $response->assertSee('"@type":"Event"', false);
    }

    public function test_owner_event_route_sets_noindex_nofollow(): void
    {
        $event = Event::factory()->create([
            'slug' => 'private-owner-check',
            'owner_access_token' => 'secret-owner-token-123',
            'status' => EventStatus::Active,
        ]);

        $response = $this->followingRedirects()->get("/e/{$event->slug}/owner/secret-owner-token-123");

        $response->assertOk();
        $response->assertSee('content="noindex, nofollow"', false);
    }

    public function test_sitemap_xml_lists_public_pages_and_public_active_events(): void
    {
        $publicEvent = Event::factory()->create([
            'slug' => 'public-wedding-event',
            'status' => EventStatus::Active,
            'gallery_visibility' => GalleryVisibility::Public,
        ]);

        $privateEvent = Event::factory()->create([
            'slug' => 'private-wedding-event',
            'status' => EventStatus::Active,
            'gallery_visibility' => GalleryVisibility::Private,
        ]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $response->assertSee('/e/'.$publicEvent->slug, false);
        $response->assertDontSee('/e/'.$privateEvent->slug, false);
    }
}
