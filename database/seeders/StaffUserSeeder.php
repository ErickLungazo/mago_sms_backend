<?php

namespace Database\Seeders;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StaffUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $staffMembers = Staff::all();

        foreach ($staffMembers as $staff) {
            // Check if user already exists by email or staff_id
            $user = User::where('email', $staff->email)
                ->orWhere('staff_id', $staff->id)
                ->first();

            if (!$user) {
                $user = User::create([
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'password' => Hash::make('password'),
                    'staff_id' => $staff->id,
                ]);

                // Map staff role titles to system roles
                $roleName = strtolower($staff->role_title);
                
                // Ensure role exists
                if (Role::where('name', $roleName)->exists()) {
                    $user->assignRole($roleName);
                } else {
                    // Fallback to teacher or hod if not found
                    if (str_contains($roleName, 'hod')) {
                        $user->assignRole('hod');
                    } else {
                        $user->assignRole('teacher');
                    }
                }
            }
        }
    }
}
