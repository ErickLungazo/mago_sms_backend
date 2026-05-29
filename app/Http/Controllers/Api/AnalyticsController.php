<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SatisfactionSurvey;
use App\Models\Student;
use App\Models\Department;
use App\Models\JobPlacement;
use App\Models\Intervention;
use App\Models\CounsellingSession;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function getCareerInsights()
    {
        $this->authorize('viewAny', Student::class);
        $this->authorizeRoles(['admin', 'principal', 'career_officer']);

        // Employment rate metrics
        $totalGraduated = Student::where('status', 'Graduated')->count();
        $totalPlacements = JobPlacement::count();
        $employmentRate = $totalGraduated > 0 
            ? round(($totalPlacements / $totalGraduated) * 100, 1) 
            : 0;

        // Satisfaction breakdown by rating
        $satisfactionBreakdown = SatisfactionSurvey::select('satisfaction_rating', DB::raw('count(*) as count'))
            ->groupBy('satisfaction_rating')
            ->get()
            ->keyBy('satisfaction_rating')
            ->map(function ($item) {
                return $item->count;
            });

        // Influencer distribution
        $influencerDistribution = SatisfactionSurvey::select('influencer', DB::raw('count(*) as count'))
            ->groupBy('influencer')
            ->orderByDesc('count')
            ->get();

        // High-risk trends (Unhappy ratings)
        $highRiskTrends = SatisfactionSurvey::where('satisfaction_rating', 'Unhappy')
            ->select('influencer', DB::raw('count(*) as count'))
            ->groupBy('influencer')
            ->orderByDesc('count')
            ->get();

        // Departmental statistics
        $departmentalStats = Department::withCount([
            'students as total_students',
            'students as unhappy_students' => fn($q) => $q->where('satisfaction', 'Unhappy'),
            'students as happy_students' => fn($q) => $q->where('satisfaction', 'Happy'),
        ])
            ->with('courses')
            ->get()
            ->map(function ($dept) {
                $totalStudents = $dept->total_students;
                return [
                    'id' => $dept->id,
                    'name' => $dept->name,
                    'code' => $dept->code,
                    'total_students' => $totalStudents,
                    'happy_count' => $dept->happy_students,
                    'unhappy_count' => $dept->unhappy_students,
                    'neutral_count' => $totalStudents - $dept->happy_students - $dept->unhappy_students,
                    'risk_level' => $totalStudents > 0 
                        ? round(($dept->unhappy_students / $totalStudents) * 100, 1) 
                        : 0,
                    'course_count' => $dept->courses->count(),
                ];
            });

        // Intervention statistics
        $interventionStats = [
            'total_interventions' => Intervention::count(),
            'pending' => Intervention::where('status', 'Pending')->count(),
            'ongoing' => Intervention::where('status', 'Ongoing')->count(),
            'resolved' => Intervention::where('status', 'Resolved')->count(),
            'closed' => Intervention::where('status', 'Closed')->count(),
        ];

        // Counselling statistics
        $counsellingStats = [
            'total_sessions' => CounsellingSession::count(),
            'scheduled' => CounsellingSession::where('status', 'Scheduled')->count(),
            'completed' => CounsellingSession::where('status', 'Completed')->count(),
            'follow_up_needed' => CounsellingSession::where('status', 'Follow-up Needed')->count(),
        ];

        // Retention trends
        $retentionTrends = SatisfactionSurvey::select('retention_intent', DB::raw('count(*) as count'))
            ->groupBy('retention_intent')
            ->get()
            ->keyBy('retention_intent')
            ->map(function ($item) {
                return $item->count;
            });

        // Student status breakdown
        $statusBreakdown = Student::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->keyBy('status')
            ->map(function ($item) {
                return $item->count;
            });

        return $this->successResponse([
            'employment_rate' => $employmentRate,
            'total_placements' => $totalPlacements,
            'total_graduated' => $totalGraduated,
            'satisfaction_breakdown' => $satisfactionBreakdown,
            'influencer_distribution' => $influencerDistribution,
            'high_risk_trends' => $highRiskTrends,
            'departmental_stats' => $departmentalStats,
            'intervention_stats' => $interventionStats,
            'counselling_stats' => $counsellingStats,
            'retention_trends' => $retentionTrends,
            'status_breakdown' => $statusBreakdown,
        ], 'Career insights retrieved successfully');
    }
}
