<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Certification;
use App\Models\CertificationLevel;
use App\Models\Club;
use App\Models\Intervention;
use App\Models\Student;
use App\Models\Staff;
use App\Models\Department;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create Certifications
        $cdacc = Certification::firstOrCreate(['acronym' => 'CDACC'], [
            'name' => 'TVET CDACC',
            'description' => 'TVET Curriculum Development, Assessment and Certification Council'
        ]);

        $nita = Certification::firstOrCreate(['acronym' => 'NITA'], [
            'name' => 'National Industrial Training Authority',
            'description' => 'Industrial training and certification body'
        ]);

        // 2. Create Certification Levels
        CertificationLevel::firstOrCreate(['name' => 'Level 3', 'certification_id' => $cdacc->id], [
            'duration_type' => 'Months',
            'period_count' => 6,
            'default_modules_count' => 5
        ]);

        CertificationLevel::firstOrCreate(['name' => 'Grade III', 'certification_id' => $nita->id], [
            'duration_type' => 'Months',
            'period_count' => 3,
            'default_modules_count' => 1
        ]);

        // 3. Create Clubs
        $staff = Staff::first();
        $dept = Department::first();

        Club::firstOrCreate(['name' => 'Entrepreneurship Club'], [
            'patron_staff_id' => $staff ? $staff->id : null,
            'department_scope' => $dept ? $dept->id : null
        ]);

        Club::firstOrCreate(['name' => 'Science & Robotics'], [
            'patron_staff_id' => $staff ? $staff->id : null
        ]);

        // 4. Create some Interventions for existing students
        $students = Student::limit(3)->get();
        foreach ($students as $student) {
            Intervention::firstOrCreate(['student_id' => $student->id, 'type' => 'One-on-one counselling'], [
                'action_notes' => 'Student was feeling overwhelmed with the course load. Provided academic guidance and study plan.',
                'status' => 'In Progress',
                'logged_by_staff_id' => $staff ? $staff->id : null,
                'created_by' => 1
            ]);

            \App\Models\JobPlacement::firstOrCreate(['student_id' => $student->id, 'employer_name' => 'Tech Solutions Ltd'], [
                'position_role' => 'Junior Developer',
                'start_date' => now()->subMonths(2),
                'salary' => 45000,
                'placement_type' => 'Employment',
                'created_by' => 1
            ]);
        }
    }
}
