<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name'); // Nombre del alimento
            $table->string('brand')->nullable(); // Marca (opcional)
            $table->decimal('serving_size', 8, 2)->default(100); // Tamaño de porción (gramos)
            $table->decimal('calories', 8, 2); // Calorías por porción
            $table->decimal('protein', 8, 2); // Proteína (g)
            $table->decimal('carbs', 8, 2); // Carbohidratos (g)
            $table->decimal('fat', 8, 2); // Grasas (g)
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods');
    }
};
