<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('contributions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('event_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('frame_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type');
            $table->unsignedTinyInteger('layout')->nullable();
            $table->string('guest_name')->nullable();
            $table->text('message')->nullable();
            $table->string('file_path')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->char('dominant_color', 7)->nullable();
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->string('processing_status')->default('done');
            $table->string('client_upload_id', 36)->nullable()->unique();
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->boolean('is_approved')->default(true);
            $table->string('visibility')->default('public')->index();
            $table->string('file_disk')->default('public');
            $table->timestamps();

            $table->index(['event_id', 'type']);
            $table->index(['event_id', 'created_at', 'id'], 'contributions_event_date_index');
            $table->index(['event_id', 'is_approved', 'visibility', 'created_at'], 'contributions_gallery_index');
        });

        // Keep failed storage deletions retriable even after the contribution is gone.
        Schema::create('media_deletions', function (Blueprint $table): void {
            $table->id();
            $table->string('disk', 32);
            $table->string('path');
            $table->timestamp('created_at');
            $table->unique(['disk', 'path']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media_deletions');
        Schema::dropIfExists('contributions');
    }
};
