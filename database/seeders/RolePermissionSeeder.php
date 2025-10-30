<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            // Product management
            'view products',
            'create products',
            'edit products',
            'delete products',

            // Order management
            'view orders',
            'create orders',
            'edit orders',
            'delete orders',
            'manage own orders',

            // User management
            'view users',
            'create users',
            'edit users',
            'delete users',

            // Table/Waiter specific
            'manage tables',
            'serve customers',
            'process payments',
        ];

        foreach ($permissions as $permission) {
            \Spatie\Permission\Models\Permission::create(['name' => $permission]);
        }

        // Create roles and assign permissions
        $adminRole = \Spatie\Permission\Models\Role::create(['name' => 'Administrador']);
        $adminRole->givePermissionTo(\Spatie\Permission\Models\Permission::all());

        $meseroRole = \Spatie\Permission\Models\Role::create(['name' => 'Mesero']);
        $meseroRole->givePermissionTo([
            'view products',
            'view orders',
            'create orders',
            'edit orders',
            'manage tables',
            'serve customers',
            'process payments',
        ]);

        $usuarioRole = \Spatie\Permission\Models\Role::create(['name' => 'Usuario']);
        $usuarioRole->givePermissionTo([
            'view products',
            'manage own orders',
        ]);
    }
}
