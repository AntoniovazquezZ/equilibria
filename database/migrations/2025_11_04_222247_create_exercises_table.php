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
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Nombre del ejercicio (ej: "Press de banca")
            $table->string('image_path')->nullable(); // Ruta de la imagen
            $table->string('day_of_week'); // Día de la semana: Lunes, Martes, etc.
            $table->integer('order')->default(0); // Orden de aparición en el día
            $table->text('notes')->nullable(); // Notas adicionales
            $table->timestamps();

            $table->index(['user_id', 'day_of_week']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exercises');
    }
};
