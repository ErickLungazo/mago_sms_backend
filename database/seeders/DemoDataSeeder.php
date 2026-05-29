<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Department;
use App\Models\Course;
use App\Models\Staff;
use App\Models\Student;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $depts = [
            ['name' => 'Automotive Engineering', 'code' => 'AUTO', 'color' => '#1e40af'],
            ['name' => 'Electrical & Electronics', 'code' => 'ELEC', 'color' => '#f59e0b'],
            ['name' => 'Building & Civil Engineering', 'code' => 'BLDG', 'color' => '#b45309'],
            ['name' => 'Fashion & Design', 'code' => 'FASH', 'color' => '#db2777'],
            ['name' => 'Health Records Management', 'code' => 'HLTH', 'color' => '#059669'],
            ['name' => 'Social Work & Community Dev', 'code' => 'SOCW', 'color' => '#7c3aed'],
            ['name' => 'ICT & Computer Science', 'code' => 'ICT', 'color' => '#2563eb'],
            ['name' => 'Office Administration', 'code' => 'OFFC', 'color' => '#4b5563'],
            ['name' => 'Accounting & Finance', 'code' => 'ACCT', 'color' => '#111827'],
            ['name' => 'Human Resource Management', 'code' => 'HRM', 'color' => '#6366f1'],
            ['name' => 'Food & Beverage', 'code' => 'FNB', 'color' => '#ea580c'],
            ['name' => 'Welding & Fabrication', 'code' => 'WELD', 'color' => '#374151'],
            ['name' => 'Plumbing & Water Tech', 'code' => 'PLUM', 'color' => '#0891b2'],
            ['name' => 'Cosmetology & Hairdressing', 'code' => 'COSM', 'color' => '#be185d'],
            ['name' => 'Agriculture', 'code' => 'AGRI', 'color' => '#15803d'],
        ];

        foreach ($depts as $deptData) {
            $dept = Department::create($deptData);

            // Add a sample staff member (HOD) for each dept
            $staff = Staff::create([
                'department_id' => $dept->id,
                'name' => 'HOD ' . $deptData['name'],
                'role_title' => 'HOD',
                'email' => strtolower($deptData['code']) . '.hod@mago.com',
                'phone' => '0700000000'
            ]);

            $dept->update(['hod_id' => $staff->id]);

            // Add a sample course for some depts
            if ($deptData['code'] === 'ELEC') {
                Course::create([
                    'department_id' => $dept->id,
                    'name' => 'Electrical Installation',
                    'duration' => '1 Year',
                    'certification_type' => 'NITA'
                ]);
            }
            if ($deptData['code'] === 'AUTO') {
                Course::create([
                    'department_id' => $dept->id,
                    'name' => 'Motor Vehicle Mechanics',
                    'duration' => '2 Years',
                    'certification_type' => 'NITA'
                ]);
            }
            if ($deptData['code'] === 'ICT') {
                Course::create([
                    'department_id' => $dept->id,
                    'name' => 'Computer Science',
                    'duration' => '2 Years',
                    'certification_type' => 'KNEC'
                ]);
            }
        }
    }
}
