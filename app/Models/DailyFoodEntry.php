<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyFoodEntry extends Model
{
    protected $fillable = [
        'user_id',
        'food_id',
        'date',
        'quantity',
        'meal_type',
    ];

    protected $casts = [
        'date' => 'date',
        'quantity' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function food()
    {
        return $this->belongsTo(Food::class);
    }

    // Calculate macros based on quantity
    public function getCalculatedCaloriesAttribute()
    {
        return ($this->food->calories / $this->food->serving_size) * $this->quantity;
    }

    public function getCalculatedProteinAttribute()
    {
        return ($this->food->protein / $this->food->serving_size) * $this->quantity;
    }

    public function getCalculatedCarbsAttribute()
    {
        return ($this->food->carbs / $this->food->serving_size) * $this->quantity;
    }

    public function getCalculatedFatAttribute()
    {
        return ($this->food->fat / $this->food->serving_size) * $this->quantity;
    }
}
