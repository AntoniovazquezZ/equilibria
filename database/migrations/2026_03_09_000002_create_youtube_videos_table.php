<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_videos', function (Blueprint $table) {
            $table->id();
            $table->string('youtube_video_id')->unique();
            $table->string('title');
            $table->string('channel_id');
            $table->string('channel_title');
            $table->unsignedBigInteger('channel_subscribers')->nullable();
            $table->dateTime('published_at');
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('like_count')->nullable();
            $table->unsignedInteger('comment_count')->nullable();
            $table->string('thumbnail_url');
            $table->string('language', 10)->nullable();
            $table->json('tags')->nullable();
            $table->dateTime('fetched_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_videos');
    }
};
