<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::transaction($this->addMissingSchema(...));

            return;
        }

        $this->addMissingSchema();
    }

    private function addMissingSchema(): void
    {
        Schema::whenTableDoesntHaveColumn('events', 'welcome_message', function (Blueprint $table): void {
            $table->text('welcome_message')->nullable();
        });

        Schema::whenTableDoesntHaveColumn('events', 'owner_token_expires_at', function (Blueprint $table): void {
            $table->timestamp('owner_token_expires_at')->nullable();
        });

        Schema::whenTableDoesntHaveIndex('contributions', 'contributions_event_date_index', function (Blueprint $table): void {
            $table->index(['event_id', 'created_at', 'id'], 'contributions_event_date_index');
        });

        if (! Schema::hasTable('media_deletions')) {
            Schema::create('media_deletions', function (Blueprint $table): void {
                $table->id();
                $table->string('disk', 32);
                $table->string('path');
                $table->timestamp('created_at');
                $table->unique(['disk', 'path']);
            });
        }
    }

    public function down(): void
    {
        // Instalasi baru sudah memiliki struktur ini. Menghapusnya juga akan membuang data dan antrean penghapusan.
    }
};
