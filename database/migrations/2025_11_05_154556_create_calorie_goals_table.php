<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calorie_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('current_weight', 8, 2); // Peso actual en kg
            $table->decimal('target_weight', 8, 2)->nullable(); // Peso objetivo en kg
            $table->decimal('height', 8, 2)->nullable(); // Altura en cm
            $table->integer('age')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->enum('activity_level', ['sedentary', 'light', 'moderate', 'active', 'very_active'])->default('moderate');
            $table->enum('goal_type', ['deficit', 'maintenance', 'surplus'])->default('maintenance'); // Deficit, mantenimiento o volumen
            $table->decimal('daily_calorie_goal', 8, 2); // Meta de calorías diarias
            $table->decimal('protein_goal', 8, 2)->nullable(); // Meta de proteína en gramos
            $table->decimal('carbs_goal', 8, 2)->nullable(); // Meta de carbohidratos en gramos
            $table->decimal('fat_goal', 8, 2)->nullable(); // Meta de grasas en gramos
            $table->boolean('is_active')->default(true); // Solo puede haber una meta activa
            $table->timestamps();
            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calorie_goals');
    }
};
