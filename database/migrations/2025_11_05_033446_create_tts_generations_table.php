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
        Schema::create('tts_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->text('text'); // Original text
            $table->string('voice'); // alloy, echo, fable, onyx, nova, shimmer
            $table->string('format'); // mp3, opus, aac, flac, wav, pcm
            $table->string('audio_path'); // Path to audio file
            $table->string('srt_path')->nullable(); // Path to SRT file
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tts_generations');
    }
};
