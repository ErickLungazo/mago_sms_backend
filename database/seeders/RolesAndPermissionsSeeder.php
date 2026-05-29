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
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles and assign created permissions
        $roles = [
            'admin' => Permission::all(),
            'principal' => ['view analytics', 'manage staff'],
            'hod' => ['manage courses', 'manage students', 'view analytics'],
            'teacher' => ['manage students'],
            'career_officer' => ['manage career guidance', 'manage students', 'view analytics'],
            'counsellor' => ['manage counselling', 'manage students'],
            'dean' => ['view analytics', 'manage counselling', 'manage career guidance', 'manage students'],
            'student' => [],
        ];

        foreach ($roles as $roleName => $permissionsToAssign) {
            $role = Role::firstOrCreate(['name' => $roleName]);
            $role->syncPermissions($permissionsToAssign);
        }

        // Create a default admin user
        $admin = User::where('email', 'admin@mago.com')->first();
        if (! $admin) {
            $admin = User::factory()->create([
                'name' => 'Admin User',
                'email' => 'admin@mago.com',
                'password' => Hash::make('password'),
            ]);
        }
        $admin->assignRole('admin');
    }
}
