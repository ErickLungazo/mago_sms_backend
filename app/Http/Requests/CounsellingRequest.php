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