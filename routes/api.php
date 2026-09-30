<?php

use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AttendanceMonitoringController;
use App\Http\Controllers\Api\V1\AttendanceSessionController;
use App\Http\Controllers\Api\V1\AdminAttendanceController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClassController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EmailLogController;
use App\Http\Controllers\Api\V1\FaceEnrollmentController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\ParentController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\SchoolLocationController;
use App\Http\Controllers\Api\V1\SettingsController;
use App\Http\Controllers\Api\V1\StudentController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public routes with auth rate limiting
    Route::middleware('rate_limit:auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/register', [AuthController::class, 'register']);
    });

    // Health check (public, no auth)
    Route::get('/health', [HealthController::class, 'index']);

    // Public school profile (no auth)
    Route::get('/school-profile', [SettingsController::class, 'schoolProfilePublic']);

    // Public active classes for registration form (no auth)
    Route::get('/school-classes', [SettingsController::class, 'activeClassesPublic']);

    // Protected routes with API rate limiting
    Route::middleware(['auth:sanctum', 'rate_limit:api'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);

        // ==========================================
        // Admin Domain (role:admin + rate_limit:admin)
        // ==========================================
        Route::middleware(['role:admin', 'rate_limit:admin'])->prefix('admin')->group(function () {
            Route::get('/test', function () {
                return response()->json(['message' => 'Admin access granted']);
            });

            // Dashboard
            Route::get('/dashboard', [DashboardController::class, 'index']);
            Route::get('/dashboard/recent-activity', [DashboardController::class, 'recentActivity']);

            // Students
            Route::get('/students', [StudentController::class, 'index']);
            Route::post('/students', [StudentController::class, 'store']);
            Route::get('/students/{student}', [StudentController::class, 'show']);
            Route::put('/students/{student}', [StudentController::class, 'update']);
            Route::delete('/students/{student}', [StudentController::class, 'destroy']);
            Route::patch('/students/{student}/status', [StudentController::class, 'updateStatus']);
            Route::get('/students/{student}/face-status', [StudentController::class, 'faceStatus']);
            Route::post('/students/{student}/face-enroll', [FaceEnrollmentController::class, 'adminEnroll']);
            Route::patch('/students/{student}/face-embedding', [FaceEnrollmentController::class, 'toggleEmbedding']);

            // Parents
            Route::get('/parents', [ParentController::class, 'index']);
            Route::post('/parents', [ParentController::class, 'store']);
            Route::get('/parents/{parent}', [ParentController::class, 'show']);
            Route::put('/parents/{parent}', [ParentController::class, 'update']);
            Route::delete('/parents/{parent}', [ParentController::class, 'destroy']);
            Route::post('/parents/{parent}/students', [ParentController::class, 'linkStudent']);
            Route::delete('/parents/{parent}/students/{student}', [ParentController::class, 'unlinkStudent']);

            // Classes
            Route::get('/classes/active', [ClassController::class, 'active']);
            Route::get('/classes', [ClassController::class, 'index']);
            Route::post('/classes', [ClassController::class, 'store']);
            Route::get('/classes/{class}', [ClassController::class, 'show']);
            Route::put('/classes/{class}', [ClassController::class, 'update']);
            Route::delete('/classes/{class}', [ClassController::class, 'destroy']);

        // School Locations
            Route::get('/school-locations', [SchoolLocationController::class, 'index']);
            Route::post('/school-locations', [SchoolLocationController::class, 'store']);

            Route::get('/school-locations/active', [SchoolLocationController::class, 'active']);
            Route::get('/school-locations/default', [SchoolLocationController::class, 'default']);

            Route::get('/school-locations/{schoolLocation}', [SchoolLocationController::class, 'show']);
            Route::put('/school-locations/{schoolLocation}', [SchoolLocationController::class, 'update']);
            Route::delete('/school-locations/{schoolLocation}', [SchoolLocationController::class, 'destroy']);

            Route::patch('/school-locations/{schoolLocation}/toggle-active', [SchoolLocationController::class, 'toggleActive']);
            Route::patch('/school-locations/{schoolLocation}/set-default', [SchoolLocationController::class, 'setDefault']);

            // Attendance Sessions
            Route::get('/sessions', [AttendanceSessionController::class, 'index']);

            // Attendance Admin
            Route::get('/attendance', [AdminAttendanceController::class, 'index']);
            Route::post('/sessions', [AttendanceSessionController::class, 'store']);
            Route::get('/sessions/{session}', [AttendanceSessionController::class, 'show']);
            Route::put('/sessions/{session}', [AttendanceSessionController::class, 'update']);
            Route::delete('/sessions/{session}', [AttendanceSessionController::class, 'destroy']);
            Route::get('/sessions/active/class', [AttendanceSessionController::class, 'activeForClass']);
            Route::get('/sessions/active/now', [AttendanceSessionController::class, 'activeNow']);
            Route::patch('/sessions/{session}/activate', [AttendanceSessionController::class, 'activate']);

            // Attendance Monitoring
            Route::get('/monitoring/today', [AttendanceMonitoringController::class, 'today']);
            Route::get('/monitoring/today/{class}', [AttendanceMonitoringController::class, 'todayByClass']);
            Route::get('/monitoring/queues/stats', [AttendanceMonitoringController::class, 'queueStats']);
            Route::get('/monitoring/queues/pending', [AttendanceMonitoringController::class, 'pendingQueues']);
            Route::get('/monitoring/queues/failed', [AttendanceMonitoringController::class, 'failedQueues']);
            Route::post('/monitoring/queues/{queue}/retry', [AttendanceMonitoringController::class, 'retryQueue']);

            // Reports
            Route::get('/reports/daily', [ReportController::class, 'dailyReport']);
            Route::get('/reports/weekly', [ReportController::class, 'weeklyReport']);
            Route::get('/reports/monthly', [ReportController::class, 'monthlyReport']);
            Route::get('/reports/student/{student}', [ReportController::class, 'studentReport']);
            Route::get('/reports/export-preview', [ReportController::class, 'exportPreview']);
            Route::get('/reports/download-pdf', [ReportController::class, 'downloadPdf']);
            Route::get('/reports/download-excel', [ReportController::class, 'downloadExcel']);

            // Email Logs
            Route::get('/email-logs', [EmailLogController::class, 'index']);
            Route::get('/email-logs/statistics', [EmailLogController::class, 'statistics']);
            Route::get('/email-logs/{emailLog}', [EmailLogController::class, 'show']);
            Route::post('/email-logs/{emailLog}/retry', [EmailLogController::class, 'retry']);

            // Settings
            Route::get('/settings/school-profile', [SettingsController::class, 'schoolProfile']);
            Route::put('/settings/school-profile', [SettingsController::class, 'updateSchoolProfile']);
            Route::get('/settings/attendance', [SettingsController::class, 'attendanceSetting']);
            Route::put('/settings/attendance', [SettingsController::class, 'updateAttendanceSetting']);
        });

        // ==========================================
        // Student Self-Service (role:student)
        // ==========================================
        Route::middleware(['role:student'])->prefix('student')->group(function () {
            Route::get('/test', function () {
                return response()->json(['message' => 'Student access granted']);
            });

            Route::get('/profile', [StudentController::class, 'profile']);
            Route::put('/profile', [StudentController::class, 'updateProfile']);
            Route::get('/face-status', [StudentController::class, 'faceStatus']);

            // Attendance
            Route::get('/session', [AttendanceController::class, 'sessionCheck']);
            Route::post('/check-in', [AttendanceController::class, 'checkIn']);
            Route::post('/check-out', [AttendanceController::class, 'checkOut']);
            Route::post('/attendance', [AttendanceController::class, 'submitAttendance']);
            Route::get('/attendance/history', [AttendanceController::class, 'studentHistory']);
            Route::get('/attendance/summary', [AttendanceController::class, 'studentSummary']);
            Route::get('/attendance/today', [AttendanceController::class, 'checkTodayAttendance']);
            Route::get('/attendance/queue/{queueId}', [AttendanceController::class, 'queueStatus']);

            // Location Validation
            Route::post('/location/validate', [StudentController::class, 'validateLocation']);

            // Face enrollment
            Route::post('/face/enroll', [FaceEnrollmentController::class, 'enroll']);
            Route::get('/face/status', [FaceEnrollmentController::class, 'status']);
        });
    });
});