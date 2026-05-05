<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_channels', function (Blueprint $table) {
            $table->id();
            $table->string('youtube_channel_id')->unique();
            $table->string('title');
            $table->unsignedBigInteger('subscriber_count')->default(0);
            $table->unsignedInteger('video_count')->default(0);
            $table->unsignedBigInteger('total_view_count')->default(0);
            $table->unsignedBigInteger('average_views')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('country', 10)->nullable();
            $table->dateTime('fetched_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_channels');
    }
};
