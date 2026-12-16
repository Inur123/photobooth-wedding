<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Support\EventAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class EventMediaMigrationTest extends TestCase
{
    private Migration $migration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->migration = require database_path('migrations/2026_12_16_000001_upgrade_event_and_media_schema.php');

        Schema::create('events', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('status');
            $table->string('owner_access_token')->nullable()->unique();
            $table->timestamp('expires_at')->nullable();
            $table->text('notes')->nullable();
        });
        Schema::create('contributions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function test_upgrade_preserves_legacy_data_without_extending_owner_access(): void
    {
        $event = ['id' => 'e1', 'status' => 'active', 'owner_access_token' => 'legacy', 'notes' => 'Catatan pribadi'];
        $media = ['id' => 'm1', 'event_id' => 'e1', 'file_path' => 'photos/1.webp'];
        DB::table('events')->insert($event);
        DB::table('contributions')->insert($media);

        $this->migration->up();

        $this->assertDatabaseHas('events', $event + ['welcome_message' => null, 'owner_token_expires_at' => null]);
        $this->assertFalse(EventAccess::linkValid(Event::findOrFail('e1')));
        $this->assertDatabaseHas('contributions', $media);
        $this->assertTrue(Schema::hasIndex('contributions', ['event_id', 'created_at', 'id']));
        $this->assertTrue(Schema::hasIndex('media_deletions', ['disk', 'path'], 'unique'));
        $this->assertDatabaseCount('media_deletions', 0);
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
    }

    public function test_partial_upgrade_and_reruns_keep_new_values_and_pending_deletions(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->text('welcome_message')->nullable();
        });
        DB::table('events')->insert(['id' => 'e2', 'status' => 'closed', 'welcome_message' => 'Selamat datang']);
        $this->migration->up();
        $expiry = '2027-01-01 00:00:00';
        DB::table('events')->where('id', 'e2')->update(['owner_token_expires_at' => $expiry]);
        $pending = ['disk' => 'r2', 'path' => 'old.webp', 'created_at' => now()];
        DB::table('media_deletions')->insert($pending);

        $this->migration->up();
        $this->migration->down();

        $this->assertDatabaseHas('events', ['id' => 'e2', 'welcome_message' => 'Selamat datang', 'owner_token_expires_at' => $expiry]);
        $this->assertDatabaseHas('media_deletions', $pending);
        $this->assertTrue(Schema::hasIndex('contributions', 'contributions_event_date_index'));
    }

    public function test_sqlite_rolls_back_the_columns_if_index_creation_fails(): void
    {
        // SQLite requires index names to be unique across all tables.
        Schema::table('events', function (Blueprint $table): void {
            $table->index('status', 'contributions_event_date_index');
        });
        DB::table('events')->insert(['id' => 'e3', 'status' => 'active']);

        try {
            $this->migration->up();
            $this->fail('Expected the conflicting index to prevent the upgrade.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('contributions_event_date_index', $exception->getSql());
        }

        $this->assertFalse(Schema::hasColumn('events', 'welcome_message'));
        $this->assertFalse(Schema::hasColumn('events', 'owner_token_expires_at'));
        $this->assertDatabaseHas('events', ['id' => 'e3', 'status' => 'active']);
    }
}
