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
        Schema::create('tutor_turns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_session_id')->constrained()->onDelete('cascade');
            $table->integer('turn_number');
            $table->enum('speaker', ['user', 'tutor']);
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->integer('duration_ms')->nullable();
            $table->text('original_text')->nullable();
            $table->text('corrected_text')->nullable();
            $table->text('translation')->nullable();
            $table->decimal('fluency_score', 5, 2)->nullable(); // 0-100
            $table->decimal('response_time_ms', 8, 2)->nullable();
            $table->json('audio_metadata')->nullable(); // audio_url, format, duration, etc
            $table->boolean('was_interrupted')->default(false);
            $table->string('audio_url')->nullable();
            $table->timestamps();

            $table->index(['tutor_session_id', 'turn_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor_turns');
    }
};
