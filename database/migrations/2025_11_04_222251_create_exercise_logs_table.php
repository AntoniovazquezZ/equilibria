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
        Schema::create('exercise_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exercise_id')->constrained()->onDelete('cascade');
            $table->date('date'); // Fecha del registro
            $table->integer('sets'); // Número de series
            $table->integer('reps'); // Número de repeticiones
            $table->decimal('weight', 8, 2)->nullable(); // Peso usado (kg)
            $table->text('notes')->nullable(); // Notas del día
            $table->timestamps();

            $table->index(['exercise_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercise_logs');
    }
};
