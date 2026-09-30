<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\SchoolLocation;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    /**
     * Get dashboard statistics for admin.
     */
    public function getAdminDashboard(): array
    {
        $today = Carbon::today();
        $thisWeekStart = Carbon::now()->startOfWeek();
        $thisMonthStart = Carbon::now()->startOfMonth();

        return [
            'overview' => $this->getOverviewStats(),
            'attendance_today' => $this->getTodayAttendanceStats($today),
            'attendance_week' => $this->getWeeklyAttendanceStats($thisWeekStart, $today),
            'attendance_month' => $this->getMonthlyAttendanceStats($thisMonthStart, $today),
            'sessions_active' => $this->getActiveSessionsCount(),
            'students_by_class' => $this->getStudentsByClass(),
            'recent_activity' => $this->getRecentActivity(),
        ];
    }

    /**
     * Get overview statistics.
     */
    public function getOverviewStats(): array
    {
        $totalStudents = Student::where('status', 'active')->count();
        $totalClasses = ClassModel::where('is_active', true)->count();
        $totalSessions = AttendanceSession::where('is_active', true)->count();
        $totalLocations = SchoolLocation::where('is_active', true)->count();

        return [
            'total_students' => $totalStudents,
            'total_classes' => $totalClasses,
            'total_active_sessions' => $totalSessions,
            'total_school_locations' => $totalLocations,
        ];
    }

    /**
     * Get today's attendance statistics.
     */
    protected function getTodayAttendanceStats(Carbon $date): array
    {
        $records = AttendanceRecord::where('attendance_date', $date)->get();

        return [
            'date' => $date->toDateString(),
            'total' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'late' => $records->where('status', 'late')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'sick' => $records->where('status', 'sick')->count(),
            'permission' => $records->where('status', 'permission')->count(),
            'provisional' => $records->where('status', 'provisional')->count(),
            'attendance_rate' => $records->count() > 0
                ? round(($records->whereIn('status', ['present', 'late'])->count() / $records->count()) * 100, 2)
                : 0,
        ];
    }

    /**
     * Get weekly attendance statistics.
     */
    protected function getWeeklyAttendanceStats(Carbon $startDate, Carbon $endDate): array
    {
        $records = AttendanceRecord::whereBetween('attendance_date', [$startDate, $endDate])->get();

        $days = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $dayRecords = $records->where('attendance_date', $date->toDateString());
            $days[] = [
                'date' => $date->toDateString(),
                'total' => $dayRecords->count(),
                'present' => $dayRecords->where('status', 'present')->count(),
                'late' => $dayRecords->where('status', 'late')->count(),
                'absent' => $dayRecords->where('status', 'absent')->count(),
            ];
        }

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_records' => $records->count(),
            'days' => $days,
        ];
    }

    /**
     * Get monthly attendance statistics.
     */
    protected function getMonthlyAttendanceStats(Carbon $startDate, Carbon $endDate): array
    {
        $records = AttendanceRecord::whereBetween('attendance_date', [$startDate, $endDate])->get();

        $weeks = [];
        $currentWeekStart = $startDate->copy()->startOfWeek();
        $weekNumber = 1;

        while ($currentWeekStart <= $endDate) {
            $weekEnd = $currentWeekStart->copy()->endOfWeek()->min($endDate);
            $weekRecords = $records->filter(function ($r) use ($currentWeekStart, $weekEnd) {
                $recordDate = Carbon::parse($r->attendance_date);
                return $recordDate->between($currentWeekStart, $weekEnd);
            });

            $weeks[] = [
                'week' => $weekNumber++,
                'start_date' => $currentWeekStart->toDateString(),
                'end_date' => $weekEnd->toDateString(),
                'total' => $weekRecords->count(),
                'present' => $weekRecords->where('status', 'present')->count(),
                'late' => $weekRecords->where('status', 'late')->count(),
                'absent' => $weekRecords->where('status', 'absent')->count(),
            ];

            $currentWeekStart->addWeek();
        }

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_records' => $records->count(),
            'weeks' => $weeks,
        ];
    }

    /**
     * Get count of currently active sessions.
     */
    protected function getActiveSessionsCount(): int
    {
        $now = Carbon::now()->format('H:i:s');

        return AttendanceSession::active()
            ->whereRaw("start_time <= CAST(? AS time) AND end_time >= CAST(? AS time)", [$now, $now])
            ->count();
    }

    /**
     * Get student count grouped by class.
     */
    protected function getStudentsByClass(): array
    {
        return ClassModel::where('is_active', true)
            ->withCount(['students' => function ($query) {
                $query->where('status', 'active');
            }])
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'major', 'capacity', 'students_count'])
            ->map(function ($class) {
                return [
                    'id' => $class->id,
                    'name' => $class->name,
                    'grade' => $class->grade,
                    'major' => $class->major,
                    'capacity' => $class->capacity,
                    'students_count' => $class->students_count,
                    'capacity_percentage' => $class->capacity > 0
                        ? round(($class->students_count / $class->capacity) * 100, 1)
                        : 0,
                ];
            })
            ->toArray();
    }

    /**
     * Get recent attendance activity.
     */
    public function getRecentActivity(int $limit = 10): array
    {
        return AttendanceRecord::with(['student.user', 'student.class', 'session', 'schoolLocation'])
            ->latest('check_in_at')
            ->limit($limit)
            ->get()
            ->map(function ($record) {
                return [
                    'id' => $record->id,
                    'student_name' => $record->student->user->name ?? 'Unknown',
                    'student_nis' => $record->student->nis,
                    'class' => $record->student->class->name ?? null,
                    'session_name' => $record->session->name ?? 'Unknown',
                    'status' => $record->status,
                    'check_in_at' => $record->check_in_at?->toIso8601String(),
                    'school_location' => $record->schoolLocation->name ?? null,
                ];
            })
            ->toArray();
    }
}