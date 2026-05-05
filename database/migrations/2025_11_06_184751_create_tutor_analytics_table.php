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
        Schema::create('tutor_analytics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tutor_session_id')->constrained()->onDelete('cascade');
            $table->string('metric_type'); // wer, cer, self_correction_rate, latency_e2e, network_quality
            $table->decimal('value', 10, 4);
            $table->string('unit')->nullable(); // ms, percentage, score, etc
            $table->json('metadata')->nullable(); // additional context
            $table->timestamp('measured_at');
            $table->timestamps();

            $table->index(['tutor_session_id', 'metric_type']);
            $table->index('measured_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tutor_analytics');
    }
};
