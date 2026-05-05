<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealPlan extends Model
{
    protected $fillable = [
        'user_id',
        'calorie_goal_id',
        'plan_date',
        'total_calories',
        'total_protein',
        'total_carbs',
        'total_fat',
        'meals',
        'ai_reasoning',
    ];

    protected $casts = [
        'plan_date' => 'date',
        'total_calories' => 'decimal:2',
        'total_protein' => 'decimal:2',
        'total_carbs' => 'decimal:2',
        'total_fat' => 'decimal:2',
        'meals' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function calorieGoal(): BelongsTo
    {
        return $this->belongsTo(CalorieGoal::class);
    }
}
