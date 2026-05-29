<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\SatisfactionSurvey;
use App\Models\JobPlacement;
use App\Models\Intervention;
use App\Models\Department;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function getCareerInsights()
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'hod']);

        // Employment rate
        $totalGraduated = Student::where('status', 'Graduated')->count();
        $totalPlaced = JobPlacement::distinct('student_id')->count();
        $employmentRate = $totalGraduated > 0 ? round(($totalPlaced / $totalGraduated) * 100, 2) : 0;

        // Satisfaction breakdown
        $satisfactionStats = Student::select('satisfaction', DB::raw('count(*) as count'))
            ->whereNotNull('satisfaction')
            ->groupBy('satisfaction')
            ->pluck('count', 'satisfaction')
            ->toArray();

        // Departmental stats
        $deptStats = Department::with('courses')
            ->get()
            ->map(function ($dept) {
                $students = $dept->students()->count();
                $happy = $dept->students()->where('satisfaction', 'Happy')->count();
                $neutral = $dept->students()->where('satisfaction', 'Neutral')->count();
                $unhappy = $dept->students()->where('satisfaction', 'Unhappy')->count();

                return [
                    'department' => $dept->name,
                    'code' => $dept->code,
                    'student_count' => $students,
                    'course_count' => $dept->courses()->count(),
                    'satisfaction' => [
                        'happy' => $happy,
                        'neutral' => $neutral,
                        'unhappy' => $unhappy,
                    ],
                ];
            });

        // Intervention stats
        $interventionStats = Intervention::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        // Placement by type
        $placementStats = JobPlacement::select('placement_type', DB::raw('count(*) as count'), DB::raw('AVG(salary) as avg_salary'))
            ->groupBy('placement_type')
            ->get()
            ->map(function ($placement) {
                return [
                    'type' => $placement->placement_type,
                    'count' => $placement->count,
                    'avg_salary' => round($placement->avg_salary ?? 0, 2),
                ];
            });

        // Enrolment trend (by intake year)
        $enrollmentTrend = Student::select('intake_year', DB::raw('count(*) as count'))
            ->groupBy('intake_year')
            ->orderBy('intake_year')
            ->get()
            ->map(function ($enrollment) {
                return [
                    'year' => $enrollment->intake_year,
                    'count' => $enrollment->count,
                ];
            });

        return $this->successResponse([
            'employment_rate' => $employmentRate,
            'total_graduated' => $totalGraduated,
            'total_placed' => $totalPlaced,
            'satisfaction_stats' => $satisfactionStats,
            'departmental_stats' => $deptStats,
            'intervention_stats' => $interventionStats,
            'placement_stats' => $placementStats,
            'enrollment_trend' => $enrollmentTrend,
        ], 'Career insights retrieved successfully');
    }
}
