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
        Schema::create('packages', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->unsignedInteger('price')->default(0);
            $table->json('benefits')->nullable();
            $table->unsignedSmallInteger('gallery_days')->default(30);
            $table->unsignedTinyInteger('max_frames')->default(1);
            $table->boolean('allow_zip_download')->default(false);
            $table->boolean('allow_custom_theme')->default(false);
            $table->boolean('allow_video')->default(false);
            $table->unsignedSmallInteger('max_video_seconds')->default(0);
            $table->unsignedInteger('max_video_kb')->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
