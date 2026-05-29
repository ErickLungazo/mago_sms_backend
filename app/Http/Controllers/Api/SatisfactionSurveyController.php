<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SatisfactionSurvey;
use App\Models\Student;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SatisfactionSurveyController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', SatisfactionSurvey::class);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        // Career officers see all, teachers see none
        if ($user?->hasRole('teacher')) {
            return $this->errorResponse('Unauthorized to view surveys', [], 403);
        }

        $query = SatisfactionSurvey::with('student.course.department', 'student.course');

        // Career officers filter by their department students
        if ($user?->hasRole('career_officer')) {
            $query->whereHas('student.course.department', function ($q) use ($user) {
                $q->where('id', $user->staff->department_id);
            });
        }

        if ($request->has('student_id')) {
            $query->where('student_id', $request->student_id);
        }
        if ($request->has('satisfaction_rating')) {
            $query->where('satisfaction_rating', $request->satisfaction_rating);
        }
        if ($request->has('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->has('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $surveys = $query->latest()->paginate($request->get('per_page', 15));

        return $this->successResponse($surveys, 'Satisfaction surveys retrieved successfully');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'satisfaction_rating' => 'required|in:Happy,Neutral,Unhappy',
            'influencer' => 'required|string|max:100',
            'retention_intent' => 'required|in:Yes,No,Uncertain', // Standardized from Unsure to Uncertain
            'preferred_course' => 'nullable|string|max:255',
            'alternative_course_id' => 'nullable|exists:courses,id',
            'primary_challenge' => 'required|string|max:255',
            'reason_text' => 'nullable|string',
            // Course-specific structural fields
            'practical_theory_ratio' => 'nullable|string|max:100',
            'workshop_equipment_status' => 'nullable|string|max:100',
            'learning_materials_access' => 'nullable|boolean',
            'curriculum_pace' => 'nullable|string|max:100',
            'attachment_confidence' => 'nullable|integer|min:1|max:5',
            'primary_academic_roadblock' => 'nullable|string|max:255',
        ]);

        return DB::transaction(function () use ($validated) {
            $validated['created_by'] = Auth::check() ? Auth::id() : null;

            // Determine if survey should be flagged based on structural concerns
            $shouldFlag = ($validated['satisfaction_rating'] !== 'Happy') ||
                         (($validated['workshop_equipment_status'] ?? null) === 'Severely Deficient / Broken') ||
                         (($validated['primary_academic_roadblock'] ?? null) === 'Lack of Workshop Time');

            $validated['is_flagged'] = $shouldFlag;

            $survey = SatisfactionSurvey::create($validated);

            $student = Student::find($validated['student_id']);
            if ($student) {
                $student->update(['satisfaction' => $validated['satisfaction_rating']]);
            }

            // Auto-create intervention for unhappy surveys, no retention intent, or structural concerns
            if ($validated['satisfaction_rating'] === 'Unhappy' ||
                $validated['retention_intent'] === 'No' ||
                $shouldFlag) {

                $interventionNotes = "Auto-flagged from survey.\n";

                if ($validated['satisfaction_rating'] !== 'Happy') {
                    $interventionNotes .= "Satisfaction Rating: {$validated['satisfaction_rating']}\n";
                }

                if (($validated['workshop_equipment_status'] ?? null) === 'Severely Deficient / Broken') {
                    $interventionNotes .= "CRITICAL: Workshop Equipment Status - Severely Deficient/Broken\n";
                }

                if (($validated['primary_academic_roadblock'] ?? null) === 'Lack of Workshop Time') {
                    $interventionNotes .= "URGENT: Academic Roadblock - Lack of Workshop Time\n";
                }

                $challenge = $validated['primary_challenge'] ?? 'Unknown challenge';
                $inf = $validated['influencer'] ?? 'Unknown influencer';
                $interventionNotes .= "Challenge: {$challenge}\nInfluencer: {$inf}";

                Intervention::create([
                    'student_id' => $validated['student_id'],
                    'type' => 'One-on-one counselling',
                    'action_notes' => $interventionNotes,
                    'logged_by_staff_id' => Auth::user()?->staff?->id ?? null, // Fixed unsafe object accessor
                    'status' => 'Pending',
                    'created_by' => Auth::check() ? Auth::id() : null,
                ]);
            }

            $survey->load('student.course.department');

            return $this->successResponse($survey, 'Survey recorded successfully', 201);
        });
    }

    public function show(SatisfactionSurvey $satisfactionSurvey)
    {
        $this->authorize('view', $satisfactionSurvey);

        $satisfactionSurvey->load('student.course.department');

        return $this->successResponse($satisfactionSurvey, 'Survey retrieved successfully');
    }

    public function publicStore(Request $request)
    {
        try {
            $studentId = $request->input('student_id') ?? $request->input('admission_number');
            $studentExists = Student::where('id', $studentId)->exists();

            // Registration fields are strictly marked conditional 'sometimes' if the profile already exists!
            $rules = [
                'admission_number' => $studentExists ? 'nullable|string|max:50' : 'required|string|max:50',
                'full_name' => $studentExists ? 'nullable|string|max:255' : 'required|string|max:255',
                'phone' => $studentExists ? 'nullable|string|max:20' : 'required|string|max:20',
                'national_id_or_birth_cert' => 'nullable|string|max:50',
                'gender' => $studentExists ? 'nullable|in:Male,Female,Other' : 'required|in:Male,Female,Other',
                'age' => $studentExists ? 'nullable|integer|min:10|max:100' : 'required|integer|min:10|max:100',
                'dob' => 'nullable|date',
                'location' => $studentExists ? 'nullable|string|max:100' : 'required|string|max:100',
                'home_address' => $studentExists ? 'nullable|string|max:255' : 'required|string|max:255',
                'residence' => $studentExists ? 'nullable|string|max:50' : 'required|string|max:50',
                'funding' => $studentExists ? 'nullable|string|max:50' : 'required|string|max:50',
                'course_id' => $studentExists ? 'nullable|exists:courses,id' : 'required|exists:courses,id',
                'email' => 'nullable|email|max:255',
                'intake_year' => 'nullable|integer|min:2000|max:2100',

                // Survey Fields
                'is_satisfied' => 'sometimes|boolean',
                'satisfaction_rating' => 'sometimes|in:Happy,Neutral,Unhappy',
                'influencer' => 'required|string|max:100',
                'retention_intent' => 'required|in:Yes,No,Uncertain',
                'preferred_course' => 'nullable|string|max:255',
                'alternative_course_id' => 'nullable|exists:courses,id',
                'primary_challenge' => 'required|string|max:255',
                'reason_text' => 'nullable|string',

                // Course-specific structural fields
                'practical_theory_ratio' => 'nullable|string|max:100',
                'workshop_equipment_status' => 'nullable|string|max:100',
                'learning_materials_access' => 'nullable|boolean',
                'curriculum_pace' => 'nullable|string|max:100',
                'attachment_confidence' => 'nullable|integer|min:1|max:5',
                'primary_academic_roadblock' => 'nullable|string|max:255',
            ];

            $validated = $request->validate($rules);

            // Determine the final satisfaction rating string
            $rating = 'Happy';
            $isSatisfiedBool = true;

            if (isset($validated['satisfaction_rating'])) {
                $rating = $validated['satisfaction_rating'];
                $isSatisfiedBool = ($rating === 'Happy');
            } elseif (isset($validated['is_satisfied'])) {
                $isSatisfiedBool = (bool)$validated['is_satisfied'];
                $rating = $isSatisfiedBool ? 'Happy' : 'Unhappy';
            }

            // Check for duplicate submission using the normalized variable
            $existing = SatisfactionSurvey::where('student_id', $studentId)->first();
            if ($existing) {
                return response()->json([
                    'success' => false,
                    'message' => 'You have already completed this survey.',
                    'errors' => ['admission_number' => ['You have already completed this survey.']]
                ], 422);
            }

            return DB::transaction(function () use ($validated, $rating, $isSatisfiedBool, $studentId) {
                // Ensure Student exists or create them
                $student = Student::find($studentId);

                if (!$student) {
                    $student = Student::create([
                        'id' => $validated['admission_number'],
                        'name' => $validated['full_name'],
                        'phone' => $validated['phone'],
                        'national_id_or_birth_cert' => $validated['national_id_or_birth_cert'] ?? null,
                        'gender' => $validated['gender'],
                        'age' => $validated['age'],
                        'dob' => $validated['dob'] ?? null,
                        'county' => $validated['location'],
                        'home_address' => $validated['home_address'],
                        'residence' => $validated['residence'],
                        'funding' => $validated['funding'],
                        'course_id' => $validated['course_id'],
                        'intake_year' => $validated['intake_year'] ?? date('Y'),
                        'status' => 'Active',
                        'satisfaction' => $rating,
                    ]);
                } else {
                    $student->update(['satisfaction' => $rating]);
                }

                $user = User::firstOrNew(['student_id' => $student->id]);
                $fallbackEmail = strtolower($student->id . '@noemail.mago');
                $user->name = $student->name;
                $user->email = $validated['email'] ?? $user->email ?? $fallbackEmail;

                $isNewUser = !$user->exists;
                if ($isNewUser) {
                    $user->password = Hash::make('password');
                }

                $user->save();
                if (!$user->hasRole('student')) {
                    $user->assignRole('student');
                }

                $credentials = [
                    'admission_number' => $student->id,
                    'password' => 'password',
                ];

                // Determine if survey should be flagged based on structural concerns
                $shouldFlag = !$isSatisfiedBool ||
                             (($validated['workshop_equipment_status'] ?? null) === 'Severely Deficient / Broken') ||
                             (($validated['primary_academic_roadblock'] ?? null) === 'Lack of Workshop Time');

                $surveyData = [
                    'student_id' => $student->id,
                    'satisfaction_rating' => $rating,
                    'influencer' => $validated['influencer'] ?? 'Self',
                    'retention_intent' => $validated['retention_intent'] ?? 'Yes',
                    'preferred_course' => $validated['preferred_course'] ?? null,
                    'alternative_course_id' => $validated['alternative_course_id'] ?? null,
                    'primary_challenge' => $validated['primary_challenge'] ?? 'None',
                    'reason_text' => $validated['reason_text'] ?? null,
                    'is_flagged' => $shouldFlag,
                    'created_by' => null,
                    // Course-specific fields
                    'practical_theory_ratio' => $validated['practical_theory_ratio'] ?? 'Perfect Balance (70/30)',
                    'workshop_equipment_status' => $validated['workshop_equipment_status'] ?? 'Sufficient & Modern',
                    'learning_materials_access' => $validated['learning_materials_access'] ?? true,
                    'curriculum_pace' => $validated['curriculum_pace'] ?? 'Optimal Pace',
                    'attachment_confidence' => $validated['attachment_confidence'] ?? 5,
                    'primary_academic_roadblock' => $validated['primary_academic_roadblock'] ?? 'None',
                ];

                $survey = SatisfactionSurvey::create($surveyData);

                if ($shouldFlag) {
                    $interventionNotes = "Auto-flagged from public survey.\n";

                    if (!$isSatisfiedBool) {
                        $reason = $validated['reason_text'] ?? 'No reason provided';
                        $interventionNotes .= "General Dissatisfaction: {$reason}\n";
                    }

                    if (($validated['workshop_equipment_status'] ?? null) === 'Severely Deficient / Broken') {
                        $interventionNotes .= "CRITICAL: Workshop Equipment Status - Severely Deficient/Broken\n";
                    }

                    if (($validated['primary_academic_roadblock'] ?? null) === 'Lack of Workshop Time') {
                        $interventionNotes .= "URGENT: Academic Roadblock - Lack of Workshop Time\n";
                    }

                    $challenge = $validated['primary_challenge'] ?? 'Unknown challenge';
                    $inf = $validated['influencer'] ?? 'Unknown influencer';
                    $interventionNotes .= "Challenge: {$challenge}\nInfluencer: {$inf}";

                    Intervention::create([
                        'student_id' => $student->id,
                        'type' => 'One-on-one counselling',
                        'action_notes' => $interventionNotes,
                        'status' => 'Pending',
                    ]);
                }

                return $this->successResponse([
                    'survey' => $survey,
                    'credentials' => $credentials,
                ], 'Survey recorded successfully', 201);
            });
        } catch (\Throwable $e) {
            error_log('SURVEY ERROR: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return response()->json([
                'success' => false,
                'message' => 'CRITICAL ERROR: ' . $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function update(Request $request, SatisfactionSurvey $satisfactionSurvey)
    {
        $this->authorize('update', $satisfactionSurvey);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (!$user || !$user->hasRole('student')) {
            $this->authorizeRoles(['admin', 'principal', 'career_officer']);
        }

        $validated = $request->validate([
            'satisfaction_rating' => 'sometimes|in:Happy,Neutral,Unhappy',
            'influencer' => 'sometimes|string|max:100',
            'retention_intent' => 'sometimes|in:Yes,No,Uncertain', // Standardized configuration
            'preferred_course' => 'sometimes|nullable|string|max:255',
            'alternative_course_id' => 'nullable|exists:courses,id',
            'primary_challenge' => 'sometimes|string|max:255',
            'reason_text' => 'nullable|string',
            'is_satisfied' => 'sometimes|boolean',
        ]);

        if (isset($validated['is_satisfied'])) {
            $validated['satisfaction_rating'] = $validated['is_satisfied'] ? 'Happy' : 'Unhappy';
        }

        $oldRating = $satisfactionSurvey->satisfaction_rating;
        $validated['updated_by'] = Auth::id();

        if (isset($validated['satisfaction_rating'])) {
            if ($oldRating === 'Unhappy' && $validated['satisfaction_rating'] !== 'Unhappy') {
                $validated['is_flagged'] = false;
            } elseif ($validated['satisfaction_rating'] === 'Unhappy') {
                $validated['is_flagged'] = true;
            }
        }

        $satisfactionSurvey->update($validated);

        if (isset($validated['satisfaction_rating'])) {
            Student::where('id', $satisfactionSurvey->student_id)
                ->update(['satisfaction' => $validated['satisfaction_rating']]);
        }

        $satisfactionSurvey->load('student.course.department');

        return $this->successResponse($satisfactionSurvey, 'Survey updated successfully');
    }

    public function destroy(SatisfactionSurvey $satisfactionSurvey)
    {
        $this->authorize('delete', $satisfactionSurvey);
        $this->authorizeRoles(['admin', 'principal']);

        $satisfactionSurvey->delete();

        return $this->successResponse(null, 'Survey deleted successfully', 204);
    }
}
