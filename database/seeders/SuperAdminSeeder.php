<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@mago.com')->first();
        if ($admin) {
            $roles = Role::all();
            foreach ($roles as $role) {
                if (!$admin->hasRole($role->name)) {
                    $admin->assignRole($role->name);
                }
            }
        }

        $adminTest = User::where('email', 'admin@mago.test')->first();
        if ($adminTest) {
            $roles = Role::all();
            foreach ($roles as $role) {
                if (!$adminTest->hasRole($role->name)) {
                    $adminTest->assignRole($role->name);
                }
            }
        }
    }
}
