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
        Schema::table('calorie_goals', function (Blueprint $table) {
            // Historial de peso
            $table->boolean('has_weighed_over_81kg')->default(false)->after('body_fat_percentage');
            $table->enum('recent_weight_trend', ['losing', 'maintaining', 'gaining', 'unknown'])->default('unknown')->after('has_weighed_over_81kg');

            // Actividad estructurada (sesiones de entrenamiento)
            $table->enum('weekly_training_sessions', ['0', '1-3', '4-6', '7+'])->default('0')->after('activity_level');

            // NEAT (actividad diaria no estructurada)
            $table->enum('daily_steps_level', ['sedentary', 'moderate', 'very_active'])->default('moderate')->after('weekly_training_sessions');

            // Experiencia en entrenamiento
            $table->enum('weight_training_experience', ['none', 'beginner', 'intermediate', 'advanced'])->default('none')->after('training_type');
            $table->enum('cardio_experience', ['none', 'beginner', 'intermediate', 'advanced'])->default('none')->after('weight_training_experience');

            // Nivel atlético
            $table->enum('athletic_level', ['recreational', 'athlete', 'professional'])->default('recreational')->after('cardio_experience');

            // Ajustes metabólicos calculados
            $table->decimal('metabolic_adaptation_factor', 5, 3)->default(1.000)->after('tdee'); // Factor de adaptación metabólica
            $table->decimal('neat_calories', 8, 2)->default(0)->after('metabolic_adaptation_factor'); // Calorías por NEAT
            $table->decimal('tea_calories', 8, 2)->default(0)->after('neat_calories'); // Calorías por ejercicio (TEA)
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('calorie_goals', function (Blueprint $table) {
            $table->dropColumn([
                'has_weighed_over_81kg',
                'recent_weight_trend',
                'weekly_training_sessions',
                'daily_steps_level',
                'weight_training_experience',
                'cardio_experience',
                'athletic_level',
                'metabolic_adaptation_factor',
                'neat_calories',
                'tea_calories',
            ]);
        });
    }
};
