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
        Schema::create('tutor_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('mode'); // free_conversation, role_play, drills, flashcards
            $table->string('language')->default('en');
            $table->string('difficulty_level')->default('B1'); // A1-C2
            $table->string('tutor_voice')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_seconds')->default(0);
            $table->string('end_reason')->nullable(); // completed, limit_exceeded, user_ended, error
            $table->string('cefr_estimated')->nullable(); // A1-C2
            $table->text('cefr_justification')->nullable();
            $table->decimal('average_fluency', 5, 2)->nullable(); // 0-100
            $table->integer('total_turns')->default(0);
            $table->integer('interruptions_count')->default(0);
            $table->decimal('average_response_time_ms', 8, 2)->nullable();
            $table->decimal('average_jitter_ms', 8, 2)->nullable();
            $table->integer('vad_frames')->default(0);
            $table->integer('total_tokens_used')->default(0);
            $table->json('session_config')->nullable();
            $table->text('progress_summary')->nullable();
            $table->json('recommendations')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'started_at']);
            $table->index('session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor_sessions');
    }
};
