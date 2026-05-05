<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_snapshots', function (Blueprint $table) {
            $table->id();
            $table->string('youtube_video_id');
            $table->unsignedBigInteger('view_count')->default(0);
            $table->unsignedInteger('like_count')->nullable();
            $table->unsignedInteger('comment_count')->nullable();
            $table->dateTime('snapshot_at');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('youtube_video_id')
                ->references('youtube_video_id')
                ->on('youtube_videos')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_snapshots');
    }
};
