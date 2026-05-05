<?php

namespace App\Http\Controllers;

use App\Models\CalorieGoal;
use App\Models\DailyFoodEntry;
use App\Models\DietPlan;
use App\Models\Food;
use App\Models\MealPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class CalorieController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $selectedDate = $request->get('date', now()->toDateString());

        // Get active calorie goal
        $calorieGoal = CalorieGoal::where('user_id', $user->id)
            ->where('is_active', true)
            ->first();

        // Get all foods for this user
        $foods = Food::where('user_id', $user->id)
            ->orderBy('is_favorite', 'desc')
            ->orderBy('name')
            ->get();

        // Get daily entries for selected date
        $dailyEntries = DailyFoodEntry::with('food')
            ->where('user_id', $user->id)
            ->whereDate('date', $selectedDate)
            ->orderBy('meal_type')
            ->orderBy('created_at')
            ->get();

        // Calculate totals
        $totals = [
            'calories' => 0,
            'protein' => 0,
            'carbs' => 0,
            'fat' => 0,
        ];

        foreach ($dailyEntries as $entry) {
            $multiplier = $entry->quantity / $entry->food->serving_size;
            $totals['calories'] += $entry->food->calories * $multiplier;
            $totals['protein'] += $entry->food->protein * $multiplier;
            $totals['carbs'] += $entry->food->carbs * $multiplier;
            $totals['fat'] += $entry->food->fat * $multiplier;
        }

        // Calculate difference from goal
        $difference = null;
        if ($calorieGoal) {
            $difference = $totals['calories'] - $calorieGoal->daily_calorie_goal;
        }

        // Ensure all numeric values are properly cast
        if ($calorieGoal) {
            $calorieGoal->makeVisible(['neat_calories', 'tea_calories', 'metabolic_adaptation_factor']);
        }

        return Inertia::render('Calories/Index', [
            'calorieGoal' => $calorieGoal,
            'foods' => $foods,
            'dailyEntries' => $dailyEntries,
            'selectedDate' => $selectedDate,
            'totals' => $totals,
            'difference' => $difference,
        ]);
    }

    // CRUD for Foods
    public function storeFood(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'serving_size' => 'required|numeric|min:0.01',
            'calories' => 'required|numeric|min:0',
            'protein' => 'required|numeric|min:0',
            'carbs' => 'required|numeric|min:0',
            'fat' => 'required|numeric|min:0',
        ]);

        $food = Food::create([
            'user_id' => $request->user()->id,
            ...$validated,
        ]);

        return response()->json($food, 201);
    }

    public function updateFood(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'brand' => 'nullable|string|max:255',
            'serving_size' => 'required|numeric|min:0.01',
            'calories' => 'required|numeric|min:0',
            'protein' => 'required|numeric|min:0',
            'carbs' => 'required|numeric|min:0',
            'fat' => 'required|numeric|min:0',
        ]);

        $food = Food::where('user_id', $request->user()->id)->findOrFail($id);
        $food->update($validated);

        return response()->json($food);
    }

    public function destroyFood(Request $request, $id)
    {
        $food = Food::where('user_id', $request->user()->id)->findOrFail($id);
        $food->delete();

        return response()->json(['message' => 'Alimento eliminado exitosamente']);
    }

    public function toggleFavoriteFood(Request $request, $id)
    {
        $food = Food::where('user_id', $request->user()->id)->findOrFail($id);
        $food->update(['is_favorite' => !$food->is_favorite]);

        return response()->json($food);
    }

    // CRUD for Daily Entries
    public function storeDailyEntry(Request $request)
    {
        $request->validate([
            'food_id' => 'required|exists:foods,id',
            'date' => 'required|date',
            'quantity' => 'required|numeric|min:0.01',
            'meal_type' => 'required|in:desayuno,comida,cena,snack',
        ]);

        DailyFoodEntry::create([
            'user_id' => $request->user()->id,
            'food_id' => $request->food_id,
            'date' => $request->date,
            'quantity' => $request->quantity,
            'meal_type' => $request->meal_type,
        ]);

        return redirect()->back();
    }

    public function updateDailyEntry(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|numeric|min:0.01',
            'meal_type' => 'required|in:desayuno,comida,cena,snack',
        ]);

        $entry = DailyFoodEntry::where('user_id', $request->user()->id)->findOrFail($id);

        $entry->update([
            'quantity' => $request->quantity,
            'meal_type' => $request->meal_type,
        ]);

        return redirect()->back();
    }

    public function destroyDailyEntry(Request $request, $id)
    {
        $entry = DailyFoodEntry::where('user_id', $request->user()->id)->findOrFail($id);
        $entry->delete();

        return redirect()->back();
    }

    // CRUD for Calorie Goal
    public function storeGoal(Request $request)
    {
        \Log::info('Storing goal - Request data:', $request->all());

        $validated = $request->validate([
            'current_weight' => 'required|numeric|min:1',
            'target_weight' => 'nullable|numeric|min:1',
            'height' => 'required|numeric|min:1',
            'age' => 'required|integer|min:1',
            'gender' => 'required|in:male,female,other',
            'body_fat_percentage' => 'nullable|numeric|min:0|max:100',
            'has_weighed_over_81kg' => 'required|boolean',
            'recent_weight_trend' => 'required|in:losing,maintaining,gaining,unknown',
            'weekly_training_sessions' => 'required|in:0,1-3,4-6,7+',
            'daily_steps_level' => 'required|in:sedentary,moderate,very_active',
            'training_type' => 'required|in:weights,cardio,both,none',
            'weight_training_experience' => 'required|in:none,beginner,intermediate,advanced',
            'cardio_experience' => 'required|in:none,beginner,intermediate,advanced',
            'athletic_level' => 'required|in:recreational,athlete,professional',
            'diet_type' => 'required|in:balanced,low_fat,low_carb,keto',
            'protein_preference' => 'required|in:low,moderate,high,extra_high',
            'objective' => 'required|in:maintain,lose,gain',
            'progress_rate_kg' => 'nullable|numeric|min:0|max:3',
        ]);

        \Log::info('Validated data:', $validated);

        // Calcular todos los macros y valores
        $calculations = CalorieGoal::calculateAllMacros($validated);

        \Log::info('Calculations:', $calculations);

        // Determinar goal_type basado en objective
        $goalType = match ($validated['objective']) {
            'lose' => 'deficit',
            'gain' => 'surplus',
            default => 'maintenance',
        };

        // Deactivate all previous goals
        CalorieGoal::where('user_id', $request->user()->id)->update(['is_active' => false]);

        try {
            $goal = CalorieGoal::create([
                'user_id' => $request->user()->id,
                'current_weight' => $validated['current_weight'],
                'target_weight' => $validated['target_weight'] ?? null,
                'height' => $validated['height'],
                'age' => $validated['age'],
                'gender' => $validated['gender'],
                'body_fat_percentage' => $validated['body_fat_percentage'] ?? null,
                'has_weighed_over_81kg' => $validated['has_weighed_over_81kg'],
                'recent_weight_trend' => $validated['recent_weight_trend'],
                'activity_level' => 'moderate', // Valor por defecto, ya no se usa
                'weekly_training_sessions' => $validated['weekly_training_sessions'],
                'daily_steps_level' => $validated['daily_steps_level'],
                'training_type' => $validated['training_type'],
                'weight_training_experience' => $validated['weight_training_experience'],
                'cardio_experience' => $validated['cardio_experience'],
                'athletic_level' => $validated['athletic_level'],
                'diet_type' => $validated['diet_type'],
                'protein_preference' => $validated['protein_preference'],
                'objective' => $validated['objective'],
                'progress_rate_kg' => $validated['progress_rate_kg'] ?? null,
                'goal_type' => $goalType,
                'bmr' => $calculations['bmr'],
                'tdee' => $calculations['tdee'],
                'metabolic_adaptation_factor' => $calculations['metabolic_adaptation_factor'],
                'neat_calories' => $calculations['neat_calories'],
                'tea_calories' => $calculations['tea_calories'],
                'deficit_surplus' => $calculations['deficit_surplus'],
                'daily_calorie_goal' => $calculations['daily_calorie_goal'],
                'protein_goal' => $calculations['protein_goal'],
                'carbs_goal' => $calculations['carbs_goal'],
                'fat_goal' => $calculations['fat_goal'],
                'is_active' => true,
            ]);

            \Log::info('Goal created successfully:', ['id' => $goal->id]);
        } catch (\Exception $e) {
            \Log::error('Error creating goal:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }

        return redirect()->back();
    }

    public function updateGoal(Request $request, $id)
    {
        $validated = $request->validate([
            'current_weight' => 'required|numeric|min:1',
            'target_weight' => 'nullable|numeric|min:1',
            'height' => 'required|numeric|min:1',
            'age' => 'required|integer|min:1',
            'gender' => 'required|in:male,female,other',
            'body_fat_percentage' => 'nullable|numeric|min:0|max:100',
            'has_weighed_over_81kg' => 'required|boolean',
            'recent_weight_trend' => 'required|in:losing,maintaining,gaining,unknown',
            'weekly_training_sessions' => 'required|in:0,1-3,4-6,7+',
            'daily_steps_level' => 'required|in:sedentary,moderate,very_active',
            'training_type' => 'required|in:weights,cardio,both,none',
            'weight_training_experience' => 'required|in:none,beginner,intermediate,advanced',
            'cardio_experience' => 'required|in:none,beginner,intermediate,advanced',
            'athletic_level' => 'required|in:recreational,athlete,professional',
            'diet_type' => 'required|in:balanced,low_fat,low_carb,keto',
            'protein_preference' => 'required|in:low,moderate,high,extra_high',
            'objective' => 'required|in:maintain,lose,gain',
            'progress_rate_kg' => 'nullable|numeric|min:0|max:3',
        ]);

        $goal = CalorieGoal::where('user_id', $request->user()->id)->findOrFail($id);

        // Calcular todos los macros y valores
        $calculations = CalorieGoal::calculateAllMacros($validated);

        // Determinar goal_type basado en objective
        $goalType = match ($validated['objective']) {
            'lose' => 'deficit',
            'gain' => 'surplus',
            default => 'maintenance',
        };

        $goal->update([
            'current_weight' => $validated['current_weight'],
            'target_weight' => $validated['target_weight'] ?? null,
            'height' => $validated['height'],
            'age' => $validated['age'],
            'gender' => $validated['gender'],
            'body_fat_percentage' => $validated['body_fat_percentage'] ?? null,
            'has_weighed_over_81kg' => $validated['has_weighed_over_81kg'],
            'recent_weight_trend' => $validated['recent_weight_trend'],
            'activity_level' => 'moderate', // Valor por defecto, ya no se usa
            'weekly_training_sessions' => $validated['weekly_training_sessions'],
            'daily_steps_level' => $validated['daily_steps_level'],
            'training_type' => $validated['training_type'],
            'weight_training_experience' => $validated['weight_training_experience'],
            'cardio_experience' => $validated['cardio_experience'],
            'athletic_level' => $validated['athletic_level'],
            'diet_type' => $validated['diet_type'],
            'protein_preference' => $validated['protein_preference'],
            'objective' => $validated['objective'],
            'progress_rate_kg' => $validated['progress_rate_kg'] ?? null,
            'goal_type' => $goalType,
            'bmr' => $calculations['bmr'],
            'tdee' => $calculations['tdee'],
            'metabolic_adaptation_factor' => $calculations['metabolic_adaptation_factor'],
            'neat_calories' => $calculations['neat_calories'],
            'tea_calories' => $calculations['tea_calories'],
            'deficit_surplus' => $calculations['deficit_surplus'],
            'daily_calorie_goal' => $calculations['daily_calorie_goal'],
            'protein_goal' => $calculations['protein_goal'],
            'carbs_goal' => $calculations['carbs_goal'],
            'fat_goal' => $calculations['fat_goal'],
        ]);

        return redirect()->back();
    }

    // AI Meal Plan Generation
    public function generateMealPlan(Request $request)
    {
        $request->validate([
            'calorie_goal_id' => 'required|exists:calorie_goals,id',
            'plan_date' => 'required|date',
        ]);

        $user = $request->user();
        $calorieGoal = CalorieGoal::where('user_id', $user->id)
            ->findOrFail($request->calorie_goal_id);

        // Get all user's foods
        $foods = Food::where('user_id', $user->id)->get();

        if ($foods->isEmpty()) {
            return back()->withErrors(['error' => 'No tienes alimentos registrados. Por favor agrega algunos alimentos primero.']);
        }

        // Prepare food data for AI
        $foodsData = $foods->map(function ($food) {
            return [
                'id' => $food->id,
                'name' => $food->name,
                'brand' => $food->brand,
                'serving_size' => $food->serving_size,
                'calories' => $food->calories,
                'protein' => $food->protein,
                'carbs' => $food->carbs,
                'fat' => $food->fat,
            ];
        })->toArray();

        // Build prompt for ChatGPT
        $prompt = "Eres un nutriólogo experto. Necesito que generes un plan alimentario para un día completo usando ÚNICAMENTE los alimentos de la siguiente lista.\n\n";
        $prompt .= "ALIMENTOS DISPONIBLES:\n";
        foreach ($foodsData as $food) {
            $brand = $food['brand'] ? " ({$food['brand']})" : '';
            $prompt .= "- ID: {$food['id']}, Nombre: {$food['name']}{$brand}, Porción: {$food['serving_size']}g, ";
            $prompt .= "Calorías: {$food['calories']}, Proteína: {$food['protein']}g, Carbohidratos: {$food['carbs']}g, Grasas: {$food['fat']}g\n";
        }

        $prompt .= "\nMETA NUTRICIONAL:\n";
        $prompt .= "- Calorías objetivo: {$calorieGoal->daily_calorie_goal} kcal\n";
        $prompt .= "- Proteína objetivo: {$calorieGoal->protein_goal}g\n";
        $prompt .= "- Carbohidratos objetivo: {$calorieGoal->carbs_goal}g\n";
        $prompt .= "- Grasas objetivo: {$calorieGoal->fat_goal}g\n";
        $prompt .= "- Objetivo: " . ($calorieGoal->objective === 'lose' ? 'Perder peso' : ($calorieGoal->objective === 'gain' ? 'Ganar peso' : 'Mantener peso')) . "\n\n";

        $prompt .= "INSTRUCCIONES:\n";
        $prompt .= "1. Crea un plan alimentario balanceado distribuyendo los alimentos en 4 comidas: desayuno, comida, cena y snack\n";
        $prompt .= "2. DEBES usar ÚNICAMENTE los alimentos de la lista proporcionada\n";
        $prompt .= "3. Especifica cantidades precisas en gramos para cada alimento\n";
        $prompt .= "4. Intenta acercarte lo más posible a las metas nutricionales\n";
        $prompt .= "5. Distribuye las proteínas de manera uniforme a lo largo del día\n";
        $prompt .= "6. El plan debe ser práctico y fácil de seguir\n\n";

        $prompt .= "FORMATO DE RESPUESTA (JSON):\n";
        $prompt .= "{\n";
        $prompt .= '  "meals": [' . "\n";
        $prompt .= '    {"meal_type": "desayuno", "food_id": 1, "quantity": 200},' . "\n";
        $prompt .= '    {"meal_type": "desayuno", "food_id": 3, "quantity": 100},' . "\n";
        $prompt .= '    ...' . "\n";
        $prompt .= '  ],' . "\n";
        $prompt .= '  "reasoning": "Explicación breve de por qué elegiste estos alimentos y cantidades",' . "\n";
        $prompt .= '  "totals": {' . "\n";
        $prompt .= '    "calories": 2300,' . "\n";
        $prompt .= '    "protein": 180,' . "\n";
        $prompt .= '    "carbs": 200,' . "\n";
        $prompt .= '    "fat": 70' . "\n";
        $prompt .= '  }' . "\n";
        $prompt .= "}\n\n";
        $prompt .= "RESPONDE ÚNICAMENTE CON EL JSON, SIN TEXTO ADICIONAL.";

        try {
            // Call OpenAI API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.key'),
                'Content-Type' => 'application/json',
            ])->timeout(60)->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un nutriólogo experto que genera planes alimentarios en formato JSON.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'max_tokens' => 2000,
            ]);

            if (!$response->successful()) {
                \Log::error('OpenAI API Error:', ['response' => $response->body()]);
                return back()->withErrors(['error' => 'Error al comunicarse con la IA. Por favor intenta de nuevo.']);
            }

            $result = $response->json();
            $content = $result['choices'][0]['message']['content'] ?? null;

            if (!$content) {
                return back()->withErrors(['error' => 'La IA no generó una respuesta válida.']);
            }

            // Parse JSON response
            $content = trim($content);
            // Remove markdown code blocks if present
            $content = preg_replace('/```json\s*/', '', $content);
            $content = preg_replace('/```\s*/', '', $content);
            $content = trim($content);

            $planData = json_decode($content, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                \Log::error('JSON Parse Error:', ['content' => $content, 'error' => json_last_error_msg()]);
                return back()->withErrors(['error' => 'Error al procesar la respuesta de la IA.']);
            }

            // Validate plan structure
            if (!isset($planData['meals']) || !isset($planData['totals'])) {
                \Log::error('Invalid plan structure:', ['plan' => $planData]);
                return back()->withErrors(['error' => 'La IA generó un plan con formato inválido.']);
            }

            // Create meal plan
            $mealPlan = MealPlan::create([
                'user_id' => $user->id,
                'calorie_goal_id' => $calorieGoal->id,
                'plan_date' => $request->plan_date,
                'total_calories' => $planData['totals']['calories'],
                'total_protein' => $planData['totals']['protein'],
                'total_carbs' => $planData['totals']['carbs'],
                'total_fat' => $planData['totals']['fat'],
                'meals' => $planData['meals'],
                'ai_reasoning' => $planData['reasoning'] ?? 'Sin explicación',
            ]);

            return redirect()->back()->with('success', 'Plan alimentario generado exitosamente.');

        } catch (\Exception $e) {
            \Log::error('Error generating meal plan:', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return back()->withErrors(['error' => 'Error al generar el plan: ' . $e->getMessage()]);
        }
    }

    public function getMealPlans(Request $request)
    {
        $user = $request->user();
        $mealPlans = MealPlan::with(['calorieGoal'])
            ->where('user_id', $user->id)
            ->orderBy('plan_date', 'desc')
            ->limit(10)
            ->get();

        // Load food details for each meal plan
        $mealPlans->transform(function ($plan) {
            $mealsWithDetails = collect($plan->meals)->map(function ($meal) {
                $food = Food::find($meal['food_id']);
                return [
                    'meal_type' => $meal['meal_type'],
                    'quantity' => $meal['quantity'],
                    'food' => $food ? [
                        'id' => $food->id,
                        'name' => $food->name,
                        'brand' => $food->brand,
                        'serving_size' => $food->serving_size,
                        'calories' => $food->calories,
                        'protein' => $food->protein,
                        'carbs' => $food->carbs,
                        'fat' => $food->fat,
                    ] : null,
                ];
            })->filter(fn($meal) => $meal['food'] !== null);

            $plan->meals_detailed = $mealsWithDetails;
            return $plan;
        });

        return response()->json($mealPlans);
    }

    public function deleteMealPlan(Request $request, $id)
    {
        $mealPlan = MealPlan::where('user_id', $request->user()->id)->findOrFail($id);
        $mealPlan->delete();

        return response()->json(['success' => true]);
    }

    public function optimizeDiet(Request $request)
    {
        $request->validate([
            'foods' => 'required|array',
            'foods.*.id' => 'required|integer',
            'foods.*.name' => 'required|string',
            'foods.*.serving_size' => 'required|numeric',
            'foods.*.calories' => 'required|numeric',
            'foods.*.protein' => 'required|numeric',
            'foods.*.carbs' => 'required|numeric',
            'foods.*.fat' => 'required|numeric',
            'foods.*.current_quantity' => 'nullable|numeric',
            'goal' => 'required|array',
            'goal.calories' => 'required|numeric',
            'goal.protein' => 'required|numeric',
            'goal.carbs' => 'required|numeric',
            'goal.fat' => 'required|numeric',
        ]);

        $foods = $request->input('foods');
        $goal = $request->input('goal');

        // Preparar lista de alimentos para la IA
        $foodsList = collect($foods)->map(function ($food) {
            return sprintf(
                "- %s (ID: %d, Porción: %sg): %s kcal, %sg proteína, %sg carbos, %sg grasa%s",
                $food['name'],
                $food['id'],
                $food['serving_size'],
                $food['calories'],
                $food['protein'],
                $food['carbs'],
                $food['fat'],
                isset($food['current_quantity']) && $food['current_quantity'] > 0
                    ? " [Actual: {$food['current_quantity']}g]"
                    : ""
            );
        })->join("\n");

        $prompt = "Eres un nutricionista experto. Necesito que optimices una dieta para alcanzar estos objetivos nutricionales:

META DIARIA:
- Calorías: {$goal['calories']} kcal
- Proteína: {$goal['protein']}g
- Carbohidratos: {$goal['carbs']}g
- Grasas: {$goal['fat']}g

ALIMENTOS DISPONIBLES:
{$foodsList}

INSTRUCCIONES:
1. Distribuye las cantidades de cada alimento para cumplir lo más cerca posible con TODOS los macronutrientes
3. Trata de usar varios alimentos para crear una dieta balanceada
4. Las cantidades deben ser en gramos (pueden ser 0 si no usas el alimento)
5. Puedes excederte si necesario (máximo 5% de tolerancia)
6. Cuando termines vuelve a revisar las calorias, si estas mas de 100kcal de diferencia o mas, vuelve a hacer el plan
7. No inventes datos

FORMATO DE RESPUESTA (solo JSON, sin texto adicional):
{
  \"optimized_quantities\": {
    \"1\": 150,
    \"2\": 200,
    \"3\": 0
  },
  \"totals\": {
    \"calories\": 2000,
    \"protein\": 150,
    \"carbs\": 200,
    \"fat\": 67
  },
  \"explanation\": \"Breve explicación de la distribución\"
}

Donde las claves en optimized_quantities son los IDs de los alimentos.";

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . config('services.openai.api_key'),
                'Content-Type' => 'application/json',
            ])->timeout(60)->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un nutricionista experto que optimiza dietas. Siempre respondes en formato JSON válido.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt
                    ]
                ],
                'temperature' => 0.7,
                'response_format' => ['type' => 'json_object']
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'error' => 'Error al comunicarse con OpenAI',
                    'details' => $response->body()
                ], 500);
            }

            $result = $response->json();
            $content = $result['data']['choices'][0]['message']['content'] ?? $result['choices'][0]['message']['content'];
            $aiResponse = json_decode($content, true);

            return response()->json([
                'success' => true,
                'optimized_quantities' => $aiResponse['optimized_quantities'] ?? [],
                'totals' => $aiResponse['totals'] ?? [],
                'explanation' => $aiResponse['explanation'] ?? 'Dieta optimizada exitosamente'
            ]);

        } catch (\Exception $e) {
            \Log::error('Error optimizing diet with AI: ' . $e->getMessage());
            return response()->json([
                'error' => 'Error al optimizar la dieta',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // CRUD for Diet Plans
    public function getDietPlans(Request $request)
    {
        $plans = DietPlan::where('user_id', $request->user()->id)
            ->orderBy('is_active', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($plans);
    }

    public function storeDietPlan(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'items' => 'required|array',
            'items.*.food_id' => 'required|integer',
            'items.*.quantity' => 'required|numeric|min:0',
            'total_calories' => 'required|numeric|min:0',
            'total_protein' => 'required|numeric|min:0',
            'total_carbs' => 'required|numeric|min:0',
            'total_fat' => 'required|numeric|min:0',
        ]);

        // Filter out items with 0 quantity
        $items = collect($validated['items'])
            ->filter(fn($item) => $item['quantity'] > 0)
            ->values()
            ->all();

        $plan = DietPlan::create([
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'items' => $items,
            'total_calories' => $validated['total_calories'],
            'total_protein' => $validated['total_protein'],
            'total_carbs' => $validated['total_carbs'],
            'total_fat' => $validated['total_fat'],
            'is_active' => false,
        ]);

        return response()->json($plan, 201);
    }

    public function setActiveDietPlan(Request $request, $id)
    {
        $plan = DietPlan::where('user_id', $request->user()->id)->findOrFail($id);

        // Deactivate all other plans
        DietPlan::where('user_id', $request->user()->id)->update(['is_active' => false]);

        // Activate this one
        $plan->update(['is_active' => true]);

        return response()->json($plan);
    }

    public function deleteDietPlan(Request $request, $id)
    {
        $plan = DietPlan::where('user_id', $request->user()->id)->findOrFail($id);
        $plan->delete();

        return response()->json(['message' => 'Plan eliminado exitosamente']);
    }
}
