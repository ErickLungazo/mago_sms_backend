<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Staff;
use App\Models\Course;
use App\Models\CourseUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class MagoSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles
        $roles = ['admin', 'principal', 'hod', 'teacher', 'career_officer', 'counsellor', 'student'];
        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        // Create permissions (simplified)
        Permission::firstOrCreate(['name' => 'view_all_students']);
        Permission::firstOrCreate(['name' => 'manage_departments']);

        // Create admin user
        $admin = User::firstOrCreate(
            ['email' => 'admin@mago.test'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('password'),
            ]
        );
        $admin->assignRole('admin');

        // Create departments
        $engDept = Department::firstOrCreate(
            ['code' => 'ENG'],
            [
                'name' => 'Engineering & Technology',
                'color' => '#1a6eb5',
                'created_by' => $admin->id,
            ]
        );

        $hospDept = Department::firstOrCreate(
            ['code' => 'HOSP'],
            [
                'name' => 'Hospitality & Beauty',
                'color' => '#b54e1a',
                'created_by' => $admin->id,
            ]
        );

        $agriDept = Department::firstOrCreate(
            ['code' => 'AGR'],
            [
                'name' => 'Agriculture',
                'color' => '#2e7d32',
                'created_by' => $admin->id,
            ]
        );

        $ictDept = Department::firstOrCreate(
            ['code' => 'ICT'],
            [
                'name' => 'ICT & Digital',
                'color' => '#6a1a9e',
                'created_by' => $admin->id,
            ]
        );

        // Create HOD staff
        $engHod = Staff::firstOrCreate(
            ['email' => 'hod.eng@mago.test'],
            [
                'name' => 'Mr. Otieno James',
                'department_id' => $engDept->id,
                'role_title' => 'HOD',
                'phone' => '+254712345678',
                'specialisation' => 'Electrical Engineering',
                'created_by' => $admin->id,
            ]
        );

        $engDept->update(['hod_id' => $engHod->id]);

        $hospHod = Staff::firstOrCreate(
            ['email' => 'hod.hosp@mago.test'],
            [
                'name' => 'Ms. Akinyi Grace',
                'department_id' => $hospDept->id,
                'role_title' => 'HOD',
                'phone' => '+254723456789',
                'specialisation' => 'Hospitality Management',
                'created_by' => $admin->id,
            ]
        );

        $hospDept->update(['hod_id' => $hospHod->id]);

        // Create courses
        $courses = [
            ['dept' => $engDept, 'name' => 'Electrical Installation', 'duration' => '1 year', 'cert' => 'NITA'],
            ['dept' => $engDept, 'name' => 'Solar PV Technology', 'duration' => '1 year', 'cert' => 'NITA'],
            ['dept' => $engDept, 'name' => 'Motor Vehicle Mechanics', 'duration' => '2 years', 'cert' => 'NITA'],
            ['dept' => $hospDept, 'name' => 'Food & Beverages', 'duration' => '1 year', 'cert' => 'KNEC'],
            ['dept' => $hospDept, 'name' => 'Hairdressing', 'duration' => '1 year', 'cert' => 'NITA'],
            ['dept' => $ictDept, 'name' => 'Computer Skills', 'duration' => '6 months', 'cert' => 'NITA'],
            ['dept' => $agriDept, 'name' => 'Crop Farming', 'duration' => '1 year', 'cert' => 'KNEC'],
        ];

        foreach ($courses as $courseData) {
            $course = Course::firstOrCreate(
                ['name' => $courseData['name']],
                [
                    'department_id' => $courseData['dept']->id,
                    'duration' => $courseData['duration'],
                    'certification_type' => $courseData['cert'],
                    'created_by' => $admin->id,
                ]
            );
        }

        // Create test students
        $students = [
            ['id' => 'MG2024001', 'name' => 'Amina Wanjiku', 'course' => 'Solar PV Technology'],
            ['id' => 'MG2024002', 'name' => 'Brian Ochieng', 'course' => 'Food & Beverages'],
            ['id' => 'MG2023045', 'name' => 'Christine Aloo', 'course' => 'Electrical Installation'],
            ['id' => 'MG2024018', 'name' => 'David Kipkemboi', 'course' => 'Computer Skills'],
            ['id' => 'MG2023089', 'name' => 'Esther Mukhwana', 'course' => 'Crop Farming'],
        ];

        foreach ($students as $studentData) {
            $course = Course::where('name', $studentData['course'])->first();
            if ($course) {
                $student = Student::firstOrCreate(
                    ['id' => $studentData['id']],
                    [
                        'name' => $studentData['name'],
                        'course_id' => $course->id,
                        'national_id_or_birth_cert' => '123456789' . rand(1000, 9999),
                        'phone' => '0712' . rand(100000, 999999),
                        'county' => 'Vihiga',
                        'gender' => rand(0, 1) ? 'Male' : 'Female',
                        'intake_year' => 2024,
                        'status' => 'Active',
                        'satisfaction' => 'Happy',
                        'created_by' => $admin->id,
                    ]
                );

                // Create a user account for the student
                $user = User::firstOrCreate(
                    ['student_id' => $student->id],
                    [
                        'name' => $student->name,
                        'email' => strtolower(str_replace(' ', '.', $student->name)) . '@mago.test',
                        'password' => Hash::make('password'),
                    ]
                );
                $user->assignRole('student');
            }
        }
    }
}
