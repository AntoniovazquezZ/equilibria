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
            $table->decimal('body_fat_percentage', 5, 2)->nullable()->after('gender'); // % de grasa corporal
            $table->enum('training_type', ['weights', 'cardio', 'both', 'none'])->default('none')->after('activity_level'); // Tipo de entrenamiento
            $table->enum('diet_type', ['balanced', 'low_fat', 'low_carb', 'keto'])->default('balanced')->after('training_type'); // Tipo de dieta
            $table->enum('protein_preference', ['low', 'moderate', 'high', 'extra_high'])->default('moderate')->after('diet_type'); // Preferencia proteica
            $table->enum('objective', ['maintain', 'lose', 'gain'])->default('maintain')->after('protein_preference'); // Objetivo
            $table->decimal('progress_rate_percentage', 5, 2)->nullable()->after('objective'); // % de peso corporal por semana
            $table->decimal('progress_rate_kg', 5, 2)->nullable()->after('progress_rate_percentage'); // kg por semana
            $table->decimal('bmr', 8, 2)->nullable()->after('progress_rate_kg'); // BMR calculado
            $table->decimal('tdee', 8, 2)->nullable()->after('bmr'); // TDEE calculado
            $table->decimal('deficit_surplus', 8, 2)->nullable()->after('tdee'); // Déficit o superávit en kcal/día
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('calorie_goals', function (Blueprint $table) {
            $table->dropColumn([
                'body_fat_percentage',
                'training_type',
                'diet_type',
                'protein_preference',
                'objective',
                'progress_rate_percentage',
                'progress_rate_kg',
                'bmr',
                'tdee',
                'deficit_surplus',
            ]);
        });
    }
};
