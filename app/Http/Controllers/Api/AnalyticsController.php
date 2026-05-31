<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SatisfactionSurvey;
use App\Models\Student;
use App\Models\Department;
use App\Models\JobPlacement;
use App\Models\Intervention;
use App\Models\CounsellingSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function getCareerInsights(Request $request)
    {
        $this->authorizeRoles(['admin', 'principal', 'career_officer', 'hod', 'dean']);

        $studentQuery = Student::query();
        $surveyQuery = SatisfactionSurvey::query();
        $placementQuery = JobPlacement::query();
        $interventionQuery = Intervention::query();

        // Apply filters
        if ($request->filled('department_id')) {
            $deptId = $request->department_id;
            $studentQuery->whereHas('course', function($q) use ($deptId) {
                $q->where('department_id', $deptId);
            });
            $surveyQuery->whereHas('student.course', function($q) use ($deptId) {
                $q->where('department_id', $deptId);
            });
            $placementQuery->whereHas('student.course', function($q) use ($deptId) {
                $q->where('department_id', $deptId);
            });
            $interventionQuery->whereHas('student.course', function($q) use ($deptId) {
                $q->where('department_id', $deptId);
            });
        }

        if ($request->filled('gender')) {
            $gender = $request->gender;
            $studentQuery->where('gender', $gender);
            $surveyQuery->whereHas('student', function($q) use ($gender) {
                $q->where('gender', $gender);
            });
            $placementQuery->whereHas('student', function($q) use ($gender) {
                $q->where('gender', $gender);
            });
            $interventionQuery->whereHas('student', function($q) use ($gender) {
                $q->where('gender', $gender);
            });
        }

        if ($request->filled('residence')) {
            $res = $request->residence;
            $studentQuery->where('residence', $res);
            $surveyQuery->whereHas('student', function($q) use ($res) {
                $q->where('residence', $res);
            });
            $placementQuery->whereHas('student', function($q) use ($res) {
                $q->where('residence', $res);
            });
            $interventionQuery->whereHas('student', function($q) use ($res) {
                $q->where('residence', $res);
            });
        }

        if ($request->filled('funding')) {
            $funding = $request->funding;
            $studentQuery->where('funding', $funding);
            $surveyQuery->whereHas('student', function($q) use ($funding) {
                $q->where('funding', $funding);
            });
            $placementQuery->whereHas('student', function($q) use ($funding) {
                $q->where('funding', $funding);
            });
            $interventionQuery->whereHas('student', function($q) use ($funding) {
                $q->where('funding', $funding);
            });
        }

        // Aggregate Metrics
        $totalStudents = $studentQuery->count();
        $happyStudents = (clone $studentQuery)->where('satisfaction', 'Happy')->count();
        $unhappyStudents = (clone $studentQuery)->where('satisfaction', 'Unhappy')->count();
        
        // Coercion / External influence (proxy: influenced by parents/others AND unhappy)
        $externalInfluenceUnhappy = (clone $surveyQuery)
            ->where('satisfaction_rating', 'Unhappy')
            ->whereIn('influencer', ['Parents', 'Relatives', 'Peers'])
            ->count();

        $employmentCount = (clone $placementQuery)->where('placement_type', 'Employment')->count();
        $selfEmploymentCount = (clone $placementQuery)->where('placement_type', 'Self-Employed')->count();
        $totalGraduated = (clone $studentQuery)->where('status', 'Graduated')->count();
        
        $pendingInterventions = (clone $interventionQuery)->whereIn('status', ['Pending', 'In Progress'])->count();

        // Influencer distribution
        $influencerDistribution = (clone $surveyQuery)
            ->select('influencer', DB::raw('count(*) as count'))
            ->groupBy('influencer')
            ->orderByDesc('count')
            ->get()
            ->map(function($item) use ($totalStudents) {
                return [
                    'influencer' => $item->influencer,
                    'count' => $item->count,
                    'percentage' => $totalStudents > 0 ? round(($item->count / $totalStudents) * 100, 1) : 0
                ];
            });

        // Departmental statistics
        $departmentalStats = Department::withCount([
            'students as total_students' => function($q) use ($request) {
                if ($request->has('gender')) $q->where('gender', $request->gender);
                if ($request->has('residence')) $q->where('residence', $request->residence);
                if ($request->has('funding')) $q->where('funding', $request->funding);
            },
            'students as unhappy_count' => function($q) use ($request) {
                $q->where('satisfaction', 'Unhappy');
                if ($request->has('gender')) $q->where('gender', $request->gender);
                if ($request->has('residence')) $q->where('residence', $request->residence);
                if ($request->has('funding')) $q->where('funding', $request->funding);
            }
        ])
        ->get()
        ->map(function($dept) {
            return [
                'name' => $dept->name,
                'total_students' => $dept->total_students,
                'unhappy_count' => $dept->unhappy_count,
                'risk_level' => $dept->total_students > 0 ? round(($dept->unhappy_count / $dept->total_students) * 100, 1) : 0
            ];
        });

        return $this->successResponse([
            'total_students' => $totalStudents,
            'happy_students' => $happyStudents,
            'unhappy_students' => $unhappyStudents,
            'external_influence_unhappy' => $externalInfluenceUnhappy,
            'employment_index' => $employmentCount,
            'self_employment_count' => $selfEmploymentCount,
            'placement_opportunities' => $employmentCount + $selfEmploymentCount + 5, // Static buffer for prototype
            'pending_interventions' => $pendingInterventions,
            'influencer_distribution' => $influencerDistribution,
            'departmental_stats' => $departmentalStats,
        ], 'Career insights retrieved successfully');
    }
}
