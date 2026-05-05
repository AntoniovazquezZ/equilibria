<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CalorieGoal extends Model
{
    protected $fillable = [
        'user_id',
        'current_weight',
        'target_weight',
        'height',
        'age',
        'gender',
        'body_fat_percentage',
        'has_weighed_over_81kg',
        'recent_weight_trend',
        'activity_level',
        'weekly_training_sessions',
        'daily_steps_level',
        'training_type',
        'weight_training_experience',
        'cardio_experience',
        'athletic_level',
        'diet_type',
        'protein_preference',
        'objective',
        'progress_rate_percentage',
        'progress_rate_kg',
        'goal_type',
        'daily_calorie_goal',
        'protein_goal',
        'carbs_goal',
        'fat_goal',
        'bmr',
        'tdee',
        'metabolic_adaptation_factor',
        'neat_calories',
        'tea_calories',
        'deficit_surplus',
        'is_active',
    ];

    protected $casts = [
        'current_weight' => 'decimal:2',
        'target_weight' => 'decimal:2',
        'height' => 'decimal:2',
        'body_fat_percentage' => 'decimal:2',
        'has_weighed_over_81kg' => 'boolean',
        'progress_rate_percentage' => 'decimal:2',
        'progress_rate_kg' => 'decimal:2',
        'daily_calorie_goal' => 'decimal:2',
        'protein_goal' => 'decimal:2',
        'carbs_goal' => 'decimal:2',
        'fat_goal' => 'decimal:2',
        'bmr' => 'decimal:2',
        'tdee' => 'decimal:2',
        'metabolic_adaptation_factor' => 'decimal:3',
        'neat_calories' => 'decimal:2',
        'tea_calories' => 'decimal:2',
        'deficit_surplus' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Calculate BMR using Mifflin-St Jeor or Katch-McArdle formulas
     */
    public static function calculateBMR($weight, $height, $age, $gender, $bodyFatPercentage = null)
    {
        // Si hay porcentaje de grasa, usar Katch-McArdle
        if ($bodyFatPercentage !== null && $bodyFatPercentage > 0) {
            $leanBodyMass = $weight * (1 - $bodyFatPercentage / 100);
            return 370 + (21.6 * $leanBodyMass);
        }

        // Sino, usar Mifflin-St Jeor
        $bmr = (10 * $weight) + (6.25 * $height) - (5 * $age);

        if ($gender === 'male') {
            $bmr += 5;
        } elseif ($gender === 'female') {
            $bmr -= 161;
        }

        return $bmr;
    }

    /**
     * Calculate NEAT (Non-Exercise Activity Thermogenesis) based on daily steps
     */
    public static function calculateNEAT($bmr, $dailyStepsLevel, $weight)
    {
        // NEAT base: 15% of BMR for sedentary, scales with activity
        $neatMultipliers = [
            'sedentary' => 0.15,    // <5000 pasos: ~200-300 kcal
            'moderate' => 0.25,     // 5000-15000 pasos: ~300-500 kcal
            'very_active' => 0.40,  // >15000 pasos: ~500-800 kcal
        ];

        $baseNeat = $bmr * ($neatMultipliers[$dailyStepsLevel] ?? 0.25);

        // Ajuste por peso (personas más pesadas gastan más en NEAT)
        $weightFactor = 1 + (($weight - 70) * 0.003); // +0.3% por cada kg sobre 70kg

        return $baseNeat * $weightFactor;
    }

    /**
     * Calculate TEA (Thermic Effect of Activity) - exercise energy expenditure
     */
    public static function calculateTEA($weight, $weeklyTrainingSessions, $trainingType, $weightExperience, $cardioExperience, $athleticLevel)
    {
        // Calorías base por sesión según tipo de entrenamiento
        $caloriesPerSession = [
            'none' => 0,
            'weights' => 250,  // Sesión típica de pesas: 200-300 kcal
            'cardio' => 350,   // Sesión típica de cardio: 300-400 kcal
            'both' => 300,     // Promedio de ambos
        ];

        $baseCals = $caloriesPerSession[$trainingType] ?? 0;

        // Ajuste por peso (personas más pesadas gastan más)
        $weightFactor = $weight / 70; // Normalizado a 70kg

        // Ajuste por número de sesiones semanales
        $sessionsMultiplier = [
            '0' => 0,
            '1-3' => 2,    // Promedio 2 sesiones
            '4-6' => 5,    // Promedio 5 sesiones
            '7+' => 7,     // 7+ sesiones
        ];

        $sessions = $sessionsMultiplier[$weeklyTrainingSessions] ?? 0;

        // Ajuste por experiencia (principiantes gastan más energía, menos eficientes)
        $experienceFactor = 1.0;
        if ($trainingType === 'weights' || $trainingType === 'both') {
            $weightExpFactors = [
                'none' => 1.0,
                'beginner' => 1.15,      // +15% gasto (menos eficientes)
                'intermediate' => 1.0,
                'advanced' => 0.95,      // -5% gasto (más eficientes)
            ];
            $experienceFactor *= $weightExpFactors[$weightExperience] ?? 1.0;
        }

        if ($trainingType === 'cardio' || $trainingType === 'both') {
            $cardioExpFactors = [
                'none' => 1.0,
                'beginner' => 1.10,
                'intermediate' => 1.0,
                'advanced' => 0.90,      // -10% gasto (muy eficientes)
            ];
            $experienceFactor *= $cardioExpFactors[$cardioExperience] ?? 1.0;
        }

        // Ajuste por nivel atlético
        $athleticFactors = [
            'recreational' => 1.0,
            'athlete' => 1.10,           // Atletas pueden entrenar más intenso
            'professional' => 1.15,      // Profesionales entrenan muy intenso
        ];

        $athleticFactor = $athleticFactors[$athleticLevel] ?? 1.0;

        // TEA diario = (calorías por sesión × sesiones por semana) / 7
        $weeklyTEA = $baseCals * $weightFactor * $sessions * $experienceFactor * $athleticFactor;

        return $weeklyTEA / 7; // Convertir a promedio diario
    }

    /**
     * Calculate metabolic adaptation factor
     */
    public static function calculateMetabolicAdaptation($hasWeighedOver81kg, $recentWeightTrend, $objective)
    {
        $adaptationFactor = 1.0;

        // Adaptación metabólica por historial de obesidad
        // Investigación muestra que personas con historial de obesidad tienen ~3-5% menor TDEE
        if ($hasWeighedOver81kg) {
            $adaptationFactor *= 0.97; // -3% TDEE
        }

        // Adaptación metabólica por tendencia reciente de peso
        // Déficit prolongado reduce TDEE hasta 15-20%
        if ($recentWeightTrend === 'losing' && $objective === 'lose') {
            $adaptationFactor *= 0.95; // -5% adicional (metabolismo adaptado a déficit)
        } elseif ($recentWeightTrend === 'gaining' && $objective === 'lose') {
            $adaptationFactor *= 1.02; // +2% (metabolismo no adaptado)
        } elseif ($recentWeightTrend === 'losing' && $objective === 'gain') {
            $adaptationFactor *= 1.03; // +3% (recuperación metabólica)
        }

        return $adaptationFactor;
    }

    /**
     * Calculate TDEE with advanced precision
     */
    public static function calculateAdvancedTDEE($bmr, $neatCalories, $teaCalories, $metabolicAdaptation)
    {
        // TEF (Thermic Effect of Food) ~10% del total
        $tef = ($bmr + $neatCalories + $teaCalories) * 0.10;

        // TDEE = BMR + NEAT + TEA + TEF
        $rawTDEE = $bmr + $neatCalories + $teaCalories + $tef;

        // Aplicar factor de adaptación metabólica
        return $rawTDEE * $metabolicAdaptation;
    }

    /**
     * Calculate deficit or surplus based on progress rate
     */
    public static function calculateDeficitSurplus($weight, $progressRatePercentage = null, $progressRateKg = null)
    {
        // Si se proporciona porcentaje, usarlo
        if ($progressRatePercentage !== null && $progressRatePercentage > 0) {
            $kgPerWeek = ($weight * $progressRatePercentage) / 100;
        } else {
            $kgPerWeek = $progressRateKg ?? 0;
        }

        // 7700 kcal = 1 kg de grasa
        return ($kgPerWeek * 7700) / 7;
    }

    /**
     * Calculate protein goal based on preference
     */
    public static function calculateProtein($weight, $proteinPreference)
    {
        $proteinMultipliers = [
            'low' => 1.6,
            'moderate' => 2.0,
            'high' => 2.4,
            'extra_high' => 2.7,
        ];

        return $weight * ($proteinMultipliers[$proteinPreference] ?? 2.0);
    }

    /**
     * Calculate fat goal based on diet type and calories
     */
    public static function calculateFat($calories, $dietType)
    {
        $fatPercentages = [
            'balanced' => 0.30,
            'low_fat' => 0.20,
            'low_carb' => 0.35,
            'keto' => 0.70,
        ];

        $fatPercentage = $fatPercentages[$dietType] ?? 0.30;
        $fatCalories = $calories * $fatPercentage;

        return $fatCalories / 9; // 9 kcal por gramo de grasa
    }

    /**
     * Calculate carbs goal (remaining calories)
     */
    public static function calculateCarbs($calories, $proteinGrams, $fatGrams)
    {
        $proteinCalories = $proteinGrams * 4;
        $fatCalories = $fatGrams * 9;
        $carbCalories = $calories - $proteinCalories - $fatCalories;

        return max(0, $carbCalories / 4); // 4 kcal por gramo de carbohidratos
    }

    /**
     * Calculate all macros and goals with advanced precision
     */
    public static function calculateAllMacros($data)
    {
        // 1. Calcular BMR (Tasa Metabólica Basal)
        $bmr = self::calculateBMR(
            $data['current_weight'],
            $data['height'],
            $data['age'],
            $data['gender'],
            $data['body_fat_percentage'] ?? null
        );

        // 2. Calcular NEAT (Non-Exercise Activity Thermogenesis)
        $neatCalories = self::calculateNEAT(
            $bmr,
            $data['daily_steps_level'] ?? 'moderate',
            $data['current_weight']
        );

        // 3. Calcular TEA (Thermic Effect of Activity - ejercicio)
        $teaCalories = self::calculateTEA(
            $data['current_weight'],
            $data['weekly_training_sessions'] ?? '0',
            $data['training_type'] ?? 'none',
            $data['weight_training_experience'] ?? 'none',
            $data['cardio_experience'] ?? 'none',
            $data['athletic_level'] ?? 'recreational'
        );

        // 4. Calcular factor de adaptación metabólica
        $metabolicAdaptation = self::calculateMetabolicAdaptation(
            $data['has_weighed_over_81kg'] ?? false,
            $data['recent_weight_trend'] ?? 'unknown',
            $data['objective'] ?? 'maintain'
        );

        // 5. Calcular TDEE avanzado
        $tdee = self::calculateAdvancedTDEE(
            $bmr,
            $neatCalories,
            $teaCalories,
            $metabolicAdaptation
        );

        // 6. Calcular déficit o superávit basado en ritmo de progreso
        $deficitSurplus = 0;
        if ($data['objective'] === 'lose') {
            $deficitSurplus = -self::calculateDeficitSurplus(
                $data['current_weight'],
                null, // Ya no usamos porcentaje
                $data['progress_rate_kg'] ?? null
            );
        } elseif ($data['objective'] === 'gain') {
            $deficitSurplus = self::calculateDeficitSurplus(
                $data['current_weight'],
                null,
                $data['progress_rate_kg'] ?? null
            );
        }

        // 7. Calorías objetivo con piso mínimo
        $targetCalories = $tdee + $deficitSurplus;
        $minCalories = 1382;
        if ($targetCalories < $minCalories) {
            $targetCalories = $minCalories;
        }

        // 8. Calcular macros
        $protein = self::calculateProtein($data['current_weight'], $data['protein_preference'] ?? 'moderate');
        $fat = self::calculateFat($targetCalories, $data['diet_type'] ?? 'balanced');
        $carbs = self::calculateCarbs($targetCalories, $protein, $fat);

        return [
            'bmr' => round($bmr, 2),
            'tdee' => round($tdee, 2),
            'metabolic_adaptation_factor' => round($metabolicAdaptation, 3),
            'neat_calories' => round($neatCalories, 2),
            'tea_calories' => round($teaCalories, 2),
            'deficit_surplus' => round($deficitSurplus, 2),
            'daily_calorie_goal' => round($targetCalories, 2),
            'protein_goal' => round($protein, 2),
            'fat_goal' => round($fat, 2),
            'carbs_goal' => round($carbs, 2),
        ];
    }
}
