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
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 30)->index();
            $table->unsignedSmallInteger('release_year')->index();
            $table->json('genres');
            $table->text('description')->nullable();
            $table->decimal('rating', 3, 1)->nullable();
            $table->unsignedSmallInteger('episode_count')->nullable();
            $table->unsignedSmallInteger('chapter_count')->nullable();
            $table->unsignedSmallInteger('volume_count')->nullable();
            $table->string('origin_country', 80)->nullable();
            $table->string('creator_name')->nullable();
            $table->string('cover_path')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
