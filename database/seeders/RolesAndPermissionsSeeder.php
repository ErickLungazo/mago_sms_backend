<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions
        $permissions = [
            'manage departments',
            'manage courses',
            'manage students',
            'manage staff',
            'view analytics',
            'manage career guidance',
            'manage counselling',
            'manage clubs',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create roles and assign created permissions
        Role::create(['name' => 'admin'])->givePermissionTo(Permission::all());
        Role::create(['name' => 'principal'])->givePermissionTo(['view analytics', 'manage staff']);
        Role::create(['name' => 'hod'])->givePermissionTo(['manage courses', 'manage students', 'view analytics']);
        Role::create(['name' => 'teacher'])->givePermissionTo(['manage students']);
        Role::create(['name' => 'career_officer'])->givePermissionTo(['manage career guidance', 'manage students', 'view analytics']);
        Role::create(['name' => 'counsellor'])->givePermissionTo(['manage counselling', 'manage students']);

        // Create a default admin user
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@mago.com',
            'password' => Hash::make('password'),
        ]);
        $admin->assignRole('admin');
    }
}
