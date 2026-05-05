<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\User;
use Illuminate\Database\Seeder;

class FoodsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first user (you can modify this to get a specific user)
        $user = User::first();

        if (!$user) {
            $this->command->error('No users found. Please create a user first.');
            return;
        }

        $foods = [
            [
                'name' => 'Pechuga de pollo (cocida)',
                'serving_size' => 200,
                'carbs' => 0,
                'calories' => 330,
                'fat' => 7.2,
                'protein' => 62,
            ],
            [
                'name' => 'Jamón de pavo',
                'brand' => 'Fud',
                'serving_size' => 50,
                'carbs' => 2,
                'calories' => 19.4,
                'fat' => 0.52,
                'protein' => 2.6,
            ],
            [
                'name' => 'Huevo revuelto',
                'serving_size' => 100,
                'carbs' => 1,
                'calories' => 123,
                'fat' => 8.5,
                'protein' => 10.5,
            ],
            [
                'name' => 'Leche deslactosada',
                'brand' => 'Lala 100',
                'serving_size' => 600,
                'carbs' => 19.3,
                'calories' => 318,
                'fat' => 12,
                'protein' => 32.4,
            ],
            [
                'name' => 'Aceite de coco',
                'serving_size' => 5,
                'carbs' => 0.1,
                'calories' => 45,
                'fat' => 5,
                'protein' => 0,
            ],
            [
                'name' => 'Proteína',
                'brand' => 'EVO 100',
                'serving_size' => 77,
                'carbs' => 17.5,
                'calories' => 285,
                'fat' => 0,
                'protein' => 47,
            ],
            [
                'name' => 'Mantequilla',
                'serving_size' => 10,
                'carbs' => 0.1,
                'calories' => 72,
                'fat' => 8,
                'protein' => 0,
            ],
            [
                'name' => 'Aguacate (mitad)',
                'serving_size' => 50,
                'carbs' => 4.24,
                'calories' => 80,
                'fat' => 7.5,
                'protein' => 1,
            ],
            [
                'name' => 'Nuez',
                'serving_size' => 30,
                'carbs' => 3.75,
                'calories' => 202,
                'fat' => 19.5,
                'protein' => 4.5,
            ],
            [
                'name' => 'Pan',
                'brand' => 'Nature Own',
                'serving_size' => 25,
                'carbs' => 11,
                'calories' => 60,
                'fat' => 0.5,
                'protein' => 4,
            ],
        ];

        foreach ($foods as $foodData) {
            Food::create([
                'user_id' => $user->id,
                'name' => $foodData['name'],
                'brand' => $foodData['brand'] ?? null,
                'serving_size' => $foodData['serving_size'],
                'calories' => $foodData['calories'],
                'protein' => $foodData['protein'],
                'carbs' => $foodData['carbs'],
                'fat' => $foodData['fat'],
                'is_favorite' => false,
            ]);
        }

        $this->command->info('Successfully seeded ' . count($foods) . ' foods for user: ' . $user->name);
    }
}
