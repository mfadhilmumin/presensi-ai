<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ReportResource;
use App\Models\AttendanceRecord;
use App\Models\Student;
use App\Services\ReportService;
use App\Exports\DailyAttendanceExport;
use App\Exports\WeeklyAttendanceExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {
    }

    /**
     * Get daily attendance report.
     *
     * GET /api/v1/admin/reports/daily
     *
     * Query params:
     *   - date (optional): YYYY-MM-DD, defaults to today
     *   - class_id (optional): filter by class
     */
    public function dailyReport(Request $request): JsonResponse
    {
        Gate::authorize('viewReport', AttendanceRecord::class);

        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'schedule_id' => ['nullable', 'exists:attendance_sessions,id'],
        ]);

        $report = $this->reportService->getDailyReport(
            $request->query('date'),
            $request->query('class_id') !== null ? (int) $request->query('class_id') : null,
            $request->query('schedule_id') !== null ? (int) $request->query('schedule_id') : null
        );

        return response()->json([
            'data' => new ReportResource($report),
            'meta' => [],
        ]);
    }

    public function weeklyReport(Request $request): JsonResponse
    {
        Gate::authorize(
            'viewReport',
            AttendanceRecord::class
        );

        $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'schedule_id' => ['nullable', 'exists:attendance_sessions,id'],
        ]);

        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $classId = $request->query('class_id') !== null ? (int) $request->query('class_id') : null;
        $scheduleId = $request->query('schedule_id') !== null ? (int) $request->query('schedule_id') : null;

        $report = $this->reportService->getWeeklyReport(
            $startDate,
            $endDate,
            $classId,
            $scheduleId
        );

        return response()->json([
            'data' => new ReportResource($report),
            'meta' => [],
        ]);
    }

    /**
     * Get monthly attendance report.
     *
     * GET /api/v1/admin/reports/monthly
     *
     * Query params:
     *   - start_date (required): YYYY-MM-DD
     *   - end_date (required): YYYY-MM-DD
     *   - class_id (optional): filter by class
     */
    public function monthlyReport(Request $request): JsonResponse
    {
        Gate::authorize('viewReport', AttendanceRecord::class);

        $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'exists:classes,id'],
        ]);

        $report = $this->reportService->getMonthlyReport(
            $request->query('start_date'),
            $request->query('end_date'),
            $request->query('class_id')
        );

        return response()->json([
            'data' => new ReportResource($report),
            'meta' => [],
        ]);
    }

    /**
     * Get attendance history for a specific student.
     *
     * GET /api/v1/admin/reports/student/{student}
     */
    public function studentReport(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $report = $this->reportService->getStudentReport($student);

        return response()->json([
            'data' => new ReportResource($report),
            'meta' => [],
        ]);
    }

    /**
     * Get export preview before generating export.
     *
     * GET /api/v1/admin/reports/export-preview
     *
     * Query params:
     *   - type (required): daily, monthly, student
     *   - date (optional): YYYY-MM-DD
     *   - class_id (optional): for daily/monthly filter, or student_id for student export
     */
    public function exportPreview(Request $request): JsonResponse
    {
        Gate::authorize('exportPreview', AttendanceRecord::class);

        $request->validate([
            'type' => ['required', 'string', 'in:daily,monthly,student'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'class_id' => ['nullable', 'numeric'],
        ]);

        $preview = $this->reportService->getExportPreview(
            $request->query('type'),
            $request->query('date'),
            $request->query('class_id')
        );

        return response()->json([
            'data' => new ReportResource($preview),
            'meta' => [],
        ], $preview['success'] ? 200 : 422);
    }

    /**
     * Download PDF report.
     *
     * GET /api/v1/admin/reports/download-pdf
     *
     * Query params:
     *   - type (required): daily, weekly
     *   - date (required for daily): YYYY-MM-DD
     *   - start_date (required for weekly): YYYY-MM-DD
     *   - end_date (required for weekly): YYYY-MM-DD
     *   - class_id (optional): filter by class
     *   - schedule_id (optional): filter by schedule
     */
    public function downloadPdf(Request $request)
    {
        Gate::authorize('exportPreview', AttendanceRecord::class);

        $request->validate([
            'type' => ['required', 'string', 'in:daily,weekly'],
            'date' => ['required_if:type,daily', 'date_format:Y-m-d'],
            'start_date' => ['required_if:type,weekly', 'date_format:Y-m-d'],
            'end_date' => ['required_if:type,weekly', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'schedule_id' => ['nullable', 'exists:attendance_sessions,id'],
        ]);

        $type = $request->query('type');
        $classId = $request->query('class_id') !== null ? (int) $request->query('class_id') : null;
        $scheduleId = $request->query('schedule_id') !== null ? (int) $request->query('schedule_id') : null;

        $className = null;
        if ($classId) {
            $class = \App\Models\ClassModel::find($classId);
            $className = $class?->name;
        }

        $scheduleName = null;
        if ($scheduleId) {
            $schedule = \App\Models\AttendanceSession::find($scheduleId);
            $scheduleName = $schedule?->name;
        }

        $schoolName = config('school.profile.name', 'School');

        if ($type === 'daily') {
            $date = $request->query('date');
            $report = $this->reportService->getDailyReport($date, $classId, $scheduleId);

            $pdf = Pdf::loadView('admin.reports.pdf.daily', [
                'schoolName' => $schoolName,
                'reportDate' => $date,
                'className' => $className,
                'scheduleName' => $scheduleName,
                'rows' => $report['rows'] ?? [],
                'totalStudents' => count($report['rows'] ?? []),
            ])->setPaper('A4', 'portrait');

            return $pdf->download('daily-attendance-report-' . $date . '.pdf');
        }

        if ($type === 'weekly') {
            $startDate = $request->query('start_date');
            $endDate = $request->query('end_date');
            $report = $this->reportService->getWeeklyReport($startDate, $endDate, $classId, $scheduleId);

            $pdf = Pdf::loadView('admin.reports.pdf.weekly', [
                'schoolName' => $schoolName,
                'startDate' => $startDate,
                'endDate' => $endDate,
                'className' => $className,
                'scheduleName' => $scheduleName,
                'rows' => $report['rows'] ?? [],
                'totalStudents' => count($report['rows'] ?? []),
            ])->setPaper('A4', 'landscape');

            return $pdf->download('weekly-attendance-report-' . $startDate . '-to-' . $endDate . '.pdf');
        }

        return response()->json([
            'success' => false,
            'message' => 'Unsupported export type for PDF.',
        ], 422);
    }

    /**
     * Download Excel report.
     *
     * GET /api/v1/admin/reports/download-excel
     *
     * Query params:
     *   - type (required): daily, weekly
     *   - date (required for daily): YYYY-MM-DD
     *   - start_date (required for weekly): YYYY-MM-DD
     *   - end_date (required for weekly): YYYY-MM-DD
     *   - class_id (optional): filter by class
     *   - schedule_id (optional): filter by schedule
     */
    public function downloadExcel(Request $request)
    {
        Gate::authorize('exportPreview', AttendanceRecord::class);

        $request->validate([
            'type' => ['required', 'string', 'in:daily,weekly'],
            'date' => ['required_if:type,daily', 'date_format:Y-m-d'],
            'start_date' => ['required_if:type,weekly', 'date_format:Y-m-d'],
            'end_date' => ['required_if:type,weekly', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'class_id' => ['nullable', 'exists:classes,id'],
            'schedule_id' => ['nullable', 'exists:attendance_sessions,id'],
        ]);

        $type = $request->query('type');
        $classId = $request->query('class_id') !== null ? (int) $request->query('class_id') : null;
        $scheduleId = $request->query('schedule_id') !== null ? (int) $request->query('schedule_id') : null;

        if ($type === 'daily') {
            $date = $request->query('date');
            $export = new DailyAttendanceExport($this->reportService, $date, $classId, $scheduleId);
            return Excel::download($export, 'daily-attendance-report-' . $date . '.xlsx');
        }

        if ($type === 'weekly') {
            $startDate = $request->query('start_date');
            $endDate = $request->query('end_date');
            $export = new WeeklyAttendanceExport($this->reportService, $startDate, $endDate, $classId, $scheduleId);
            return Excel::download($export, 'weekly-attendance-report-' . $startDate . '-to-' . $endDate . '.xlsx');
        }

        return response()->json([
            'success' => false,
            'message' => 'Unsupported export type for Excel.',
        ], 422);
    }
}
