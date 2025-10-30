<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Expense categories
        $expenseCategories = [
            [
                'name' => 'Alimentos',
                'type' => 'expense',
                'icon' => 'pi-shopping-cart',
                'color' => '#10b981',
                'children' => [
                    ['name' => 'Supermercado', 'icon' => 'pi-shopping-bag'],
                    ['name' => 'Restaurantes', 'icon' => 'pi-star'],
                    ['name' => 'Café', 'icon' => 'pi-coffee'],
                    ['name' => 'Comida Rápida', 'icon' => 'pi-ticket'],
                ],
            ],
            [
                'name' => 'Transporte',
                'type' => 'expense',
                'icon' => 'pi-car',
                'color' => '#3b82f6',
                'children' => [
                    ['name' => 'Gasolina', 'icon' => 'pi-bolt'],
                    ['name' => 'Uber/Taxi', 'icon' => 'pi-directions-car'],
                    ['name' => 'Transporte Público', 'icon' => 'pi-map'],
                    ['name' => 'Mantenimiento', 'icon' => 'pi-wrench'],
                ],
            ],
            [
                'name' => 'Servicios',
                'type' => 'expense',
                'icon' => 'pi-home',
                'color' => '#f59e0b',
                'children' => [
                    ['name' => 'Luz', 'icon' => 'pi-bolt'],
                    ['name' => 'Agua', 'icon' => 'pi-circle'],
                    ['name' => 'Internet', 'icon' => 'pi-wifi'],
                    ['name' => 'Teléfono', 'icon' => 'pi-phone'],
                    ['name' => 'Gas', 'icon' => 'pi-sun'],
                ],
            ],
            [
                'name' => 'Entretenimiento',
                'type' => 'expense',
                'icon' => 'pi-ticket',
                'color' => '#ec4899',
                'children' => [
                    ['name' => 'Cine', 'icon' => 'pi-video'],
                    ['name' => 'Streaming', 'icon' => 'pi-play'],
                    ['name' => 'Eventos', 'icon' => 'pi-calendar'],
                    ['name' => 'Hobbies', 'icon' => 'pi-palette'],
                ],
            ],
            [
                'name' => 'Salud',
                'type' => 'expense',
                'icon' => 'pi-heart',
                'color' => '#ef4444',
                'children' => [
                    ['name' => 'Médico', 'icon' => 'pi-user'],
                    ['name' => 'Farmacia', 'icon' => 'pi-briefcase'],
                    ['name' => 'Gym', 'icon' => 'pi-star'],
                    ['name' => 'Seguros', 'icon' => 'pi-shield'],
                ],
            ],
            [
                'name' => 'Educación',
                'type' => 'expense',
                'icon' => 'pi-book',
                'color' => '#8b5cf6',
                'children' => [
                    ['name' => 'Cursos', 'icon' => 'pi-graduation-cap'],
                    ['name' => 'Libros', 'icon' => 'pi-book'],
                    ['name' => 'Material', 'icon' => 'pi-pencil'],
                ],
            ],
            [
                'name' => 'Hogar',
                'type' => 'expense',
                'icon' => 'pi-home',
                'color' => '#14b8a6',
                'children' => [
                    ['name' => 'Renta', 'icon' => 'pi-key'],
                    ['name' => 'Muebles', 'icon' => 'pi-box'],
                    ['name' => 'Decoración', 'icon' => 'pi-palette'],
                    ['name' => 'Reparaciones', 'icon' => 'pi-wrench'],
                ],
            ],
            [
                'name' => 'Compras',
                'type' => 'expense',
                'icon' => 'pi-shopping-bag',
                'color' => '#a855f7',
                'children' => [
                    ['name' => 'Ropa', 'icon' => 'pi-tag'],
                    ['name' => 'Electrónicos', 'icon' => 'pi-desktop'],
                    ['name' => 'Regalos', 'icon' => 'pi-gift'],
                ],
            ],
            [
                'name' => 'Viajes',
                'type' => 'expense',
                'icon' => 'pi-globe',
                'color' => '#06b6d4',
                'children' => [
                    ['name' => 'Vuelos', 'icon' => 'pi-send'],
                    ['name' => 'Hoteles', 'icon' => 'pi-building'],
                    ['name' => 'Tours', 'icon' => 'pi-map-marker'],
                ],
            ],
            [
                'name' => 'Otros Gastos',
                'type' => 'expense',
                'icon' => 'pi-ellipsis-h',
                'color' => '#6b7280',
                'children' => [],
            ],
        ];

        // Income categories
        $incomeCategories = [
            [
                'name' => 'Salario',
                'type' => 'income',
                'icon' => 'pi-wallet',
                'color' => '#10b981',
                'children' => [],
            ],
            [
                'name' => 'Freelance',
                'type' => 'income',
                'icon' => 'pi-briefcase',
                'color' => '#3b82f6',
                'children' => [],
            ],
            [
                'name' => 'Inversiones',
                'type' => 'income',
                'icon' => 'pi-chart-line',
                'color' => '#8b5cf6',
                'children' => [],
            ],
            [
                'name' => 'Otros Ingresos',
                'type' => 'income',
                'icon' => 'pi-plus-circle',
                'color' => '#6b7280',
                'children' => [],
            ],
        ];

        $allCategories = array_merge($expenseCategories, $incomeCategories);

        foreach ($allCategories as $categoryData) {
            $children = $categoryData['children'] ?? [];
            unset($categoryData['children']);

            // Create parent category (user_id = null for system categories)
            $parent = Category::create([
                'user_id' => null,
                'parent_id' => null,
                'name' => $categoryData['name'],
                'type' => $categoryData['type'],
                'icon' => $categoryData['icon'],
                'color' => $categoryData['color'],
            ]);

            // Create child categories
            foreach ($children as $index => $childData) {
                Category::create([
                    'user_id' => null,
                    'parent_id' => $parent->id,
                    'name' => $childData['name'],
                    'type' => $categoryData['type'],
                    'icon' => $childData['icon'],
                    'color' => $categoryData['color'],
                    'order' => $index,
                ]);
            }
        }

        $this->command->info('✅ Categorías creadas exitosamente');
    }
}
