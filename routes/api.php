<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClubController;
use App\Http\Controllers\Api\CounsellingController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\CourseUnitController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\InterventionController;
use App\Http\Controllers\Api\SatisfactionSurveyController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\JobPlacementController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\CertificationController;
use App\Http\Controllers\Api\CertificationLevelController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\StudentAuthController;

Route::post('/login', [AuthController::class, 'login'])->name('login');
Route::post('/student/login', [StudentAuthController::class, 'login']);

// Public routes for kiosks
Route::post('/public/survey', [SatisfactionSurveyController::class, 'publicStore']);
Route::post('/public/counselling', [CounsellingController::class, 'publicRequest']);
Route::get('/public/departments', [DepartmentController::class, 'publicIndex']);
Route::get('/public/courses', [CourseController::class, 'publicIndex']);

// Public routes for surveys (tablet kiosks) - existing, maybe redundant now but keeping for compatibility
Route::post('/satisfaction-surveys', [SatisfactionSurveyController::class, 'store']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::get('/student/profile', [StudentAuthController::class, 'profile']);

    Route::apiResource('departments', DepartmentController::class);
    Route::apiResource('courses', CourseController::class);
    Route::apiResource('certifications', CertificationController::class);
    Route::apiResource('certification-levels', CertificationLevelController::class);
    Route::apiResource('course-units', CourseUnitController::class);
    Route::apiResource('students', StudentController::class);
    Route::apiResource('staff', StaffController::class);
    // Approval endpoints for staff (admin/principal only)
    Route::post('/staff/{staff}/approve', [StaffController::class, 'approve']);
    Route::post('/staff/bulk-approve', [StaffController::class, 'bulkApprove']);
    Route::apiResource('clubs', ClubController::class);
    Route::apiResource('counselling', CounsellingController::class);
    Route::apiResource('interventions', InterventionController::class);
    Route::apiResource('surveys', SatisfactionSurveyController::class);
    Route::apiResource('job-placements', JobPlacementController::class);

    Route::get('/analytics/career-insights', [AnalyticsController::class, 'getCareerInsights']);
});
