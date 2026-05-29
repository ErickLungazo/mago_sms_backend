<?php
/**
 * Setup script to create all Form Request files
 * Run: cd mago-backend && php setup_all_requests.php
 */

$baseDir = __DIR__;
$requestsDir = $baseDir . '/app/Http/Requests';

// Create directory
if (!is_dir($requestsDir)) {
    if (!mkdir($requestsDir, 0755, true)) {
        die("Failed to create Requests directory\n");
    }
}

$requests = [
    'StudentRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $studentId = $this->route('student');
        $idRule = $this->isMethod('post') 
            ? 'required|string|unique:students,id' 
            : 'sometimes|string|unique:students,id,' . ($studentId ? $studentId->id : 'NULL') . ',id';

        return [
            'id' => $idRule,
            'name' => 'required|string|max:255',
            'national_id_or_birth_cert' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'county' => 'required|string|max:100',
            'gender' => 'required|in:Male,Female,Other',
            'intake_year' => 'required|integer|min:2000|max:2100',
            'course_id' => 'required|exists:courses,id',
            'special_needs_notes' => 'nullable|string',
            'status' => 'sometimes|in:Active,Suspended,Graduated',
            'satisfaction' => 'sometimes|in:Happy,Neutral,Unhappy',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Student name is required',
            'national_id_or_birth_cert.required' => 'National ID or birth certificate is required',
            'phone.required' => 'Phone number is required',
            'county.required' => 'County is required',
            'gender.required' => 'Gender is required',
            'intake_year.required' => 'Intake year is required',
            'course_id.required' => 'Course is required',
            'course_id.exists' => 'Selected course does not exist',
        ];
    }
}
PHP,

    'DepartmentRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $departmentId = $this->route('department');
        $codeRule = $this->isMethod('post')
            ? 'required|string|unique:departments,code'
            : 'sometimes|string|unique:departments,code,' . ($departmentId ? $departmentId->id : 'NULL');

        return [
            'name' => 'required|string|max:255',
            'code' => $codeRule,
            'hod_id' => 'nullable|exists:staff,id',
            'color' => 'nullable|string|max:7|regex:/^#[0-9A-Fa-f]{6}$/',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Department name is required',
            'code.required' => 'Department code is required',
            'code.unique' => 'Department code must be unique',
            'hod_id.exists' => 'Selected HOD does not exist',
            'color.regex' => 'Color must be a valid hex color code',
        ];
    }
}
PHP,

    'CourseRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'duration' => 'required|integer|min:1|max:10',
            'certification_type' => 'required|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Course name is required',
            'department_id.required' => 'Department is required',
            'department_id.exists' => 'Selected department does not exist',
            'duration.required' => 'Course duration is required',
            'duration.integer' => 'Course duration must be a number',
            'certification_type.required' => 'Certification type is required',
        ];
    }
}
PHP,

    'CourseUnitRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CourseUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'course_id' => 'required|exists:courses,id',
            'name' => 'required|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'course_id.required' => 'Course is required',
            'course_id.exists' => 'Selected course does not exist',
            'name.required' => 'Unit name is required',
        ];
    }
}
PHP,

    'StaffRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $staffId = $this->route('staff');
        $emailRule = $this->isMethod('post')
            ? 'required|email|unique:staff,email'
            : 'sometimes|email|unique:staff,email,' . ($staffId ? $staffId->id : 'NULL');

        return [
            'name' => 'required|string|max:255',
            'department_id' => 'required|exists:departments,id',
            'role_title' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => $emailRule,
            'specialisation' => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Staff name is required',
            'department_id.required' => 'Department is required',
            'department_id.exists' => 'Selected department does not exist',
            'role_title.required' => 'Role title is required',
            'phone.required' => 'Phone number is required',
            'email.required' => 'Email is required',
            'email.unique' => 'Email must be unique',
        ];
    }
}
PHP,

    'SurveyRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SurveyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'satisfaction_rating' => 'required|in:Happy,Neutral,Unhappy',
            'influencer' => 'required|string|max:100',
            'retention_intent' => 'required|in:Yes,No,Unsure',
            'primary_challenge' => 'required|string|max:255',
            'reason_text' => 'nullable|string',
            'alternative_course_id' => 'nullable|exists:courses,id',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'satisfaction_rating.required' => 'Satisfaction rating is required',
            'satisfaction_rating.in' => 'Invalid satisfaction rating',
            'influencer.required' => 'Influencer is required',
            'retention_intent.required' => 'Retention intent is required',
            'primary_challenge.required' => 'Primary challenge is required',
            'alternative_course_id.exists' => 'Selected alternative course does not exist',
        ];
    }
}
PHP,

    'InterventionRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'type' => 'required|string|max:100',
            'action_notes' => 'required|string',
            'logged_by_staff_id' => 'required|exists:staff,id',
            'status' => 'required|in:Pending,Ongoing,Resolved,Closed',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'type.required' => 'Intervention type is required',
            'action_notes.required' => 'Action notes are required',
            'logged_by_staff_id.required' => 'Staff member is required',
            'logged_by_staff_id.exists' => 'Selected staff member does not exist',
            'status.required' => 'Status is required',
        ];
    }
}
PHP,

    'CounsellingRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CounsellingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'session_date' => 'required|date',
            'session_type' => 'required|string|max:100',
            'confidential_notes' => 'required|string',
            'follow_up_date' => 'nullable|date|after_or_equal:session_date',
            'status' => 'required|in:Scheduled,Completed,Cancelled,Follow-up Needed',
            'counsellor_staff_id' => 'required|exists:staff,id',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'session_date.required' => 'Session date is required',
            'session_date.date' => 'Session date must be a valid date',
            'session_type.required' => 'Session type is required',
            'confidential_notes.required' => 'Confidential notes are required',
            'follow_up_date.after_or_equal' => 'Follow-up date must be on or after the session date',
            'status.required' => 'Status is required',
            'counsellor_staff_id.required' => 'Counsellor is required',
            'counsellor_staff_id.exists' => 'Selected counsellor does not exist',
        ];
    }
}
PHP,

    'JobPlacementRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JobPlacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => 'required|exists:students,id',
            'employer_name' => 'required|string|max:255',
            'position_role' => 'required|string|max:255',
            'start_date' => 'required|date',
            'salary' => 'required|numeric|min:0',
            'placement_type' => 'required|in:Permanent,Contract,Temporary,Self-Employed',
        ];
    }

    public function messages(): array
    {
        return [
            'student_id.required' => 'Student is required',
            'student_id.exists' => 'Selected student does not exist',
            'employer_name.required' => 'Employer name is required',
            'position_role.required' => 'Position role is required',
            'start_date.required' => 'Start date is required',
            'start_date.date' => 'Start date must be a valid date',
            'salary.required' => 'Salary is required',
            'salary.numeric' => 'Salary must be a number',
            'placement_type.required' => 'Placement type is required',
        ];
    }
}
PHP,

    'ClubRequest' => <<<'PHP'
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClubRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'department_scope' => 'nullable|exists:departments,id',
            'patron_staff_id' => 'nullable|exists:staff,id',
            'student_leader_id' => 'nullable|exists:students,id',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Club name is required',
            'department_scope.exists' => 'Selected department does not exist',
            'patron_staff_id.exists' => 'Selected patron does not exist',
            'student_leader_id.exists' => 'Selected student leader does not exist',
        ];
    }
}
PHP,
];

$created = 0;
$failed = 0;

foreach ($requests as $name => $content) {
    $file = $requestsDir . '/' . $name . '.php';
    if (file_put_contents($file, $content)) {
        echo "✓ Created $name.php\n";
        $created++;
    } else {
        echo "✗ Failed to create $name.php\n";
        $failed++;
    }
}

echo "\n" . str_repeat('=', 50) . "\n";
echo "Form Request Files Setup Complete\n";
echo "Created: $created | Failed: $failed\n";
echo str_repeat('=', 50) . "\n";

if ($failed === 0) {
    echo "\n✓ All Form Request files created successfully!\n";
    echo "You can now run: php artisan serve\n";
} else {
    echo "\n✗ Some files failed to create. Please check permissions.\n";
}
