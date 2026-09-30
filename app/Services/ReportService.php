<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use Illuminate\Http\Request;

class ReportService
{
    /**
     * Get daily attendance report.
     *
     * @param  string|null  $date
     * @param  int|null     $classId
     * @param  int|null     $scheduleId
     * @return array
     */
    public function getDailyReport(?string $date = null, ?int $classId = null, ?int $scheduleId = null): array
    {
        $date = $date ?? now()->toDateString();

        $studentQuery = Student::where('status', 'active');
        if ($classId) {
            $studentQuery->where('class_id', $classId);
        }
        $totalStudents = $studentQuery->count();

        $recordQuery = AttendanceRecord::whereDate('attendance_date', $date)
            ->whereHas('student', function ($q) use ($classId) {
                $q->where('status', 'active');
                if ($classId) {
                    $q->where('class_id', $classId);
                }
            });

        if ($scheduleId) {
            $recordQuery->where('session_id', $scheduleId);
        }

        $records = $recordQuery->with(['student.user', 'session'])->get();

        $priority = [
            'absent' => 5,
            'sick' => 4,
            'permission' => 3,
            'provisional' => 2,
            'late' => 1,
            'present' => 0,
        ];

        $studentStatuses = [];
        $studentRecords = [];
        foreach ($records as $record) {
            $sid = $record->student_id;
            if (! isset($studentStatuses[$sid])) {
                $studentStatuses[$sid] = $record->status;
                $studentRecords[$sid] = $record;
            } else {
                $current = $studentStatuses[$sid];
                $new = $record->status;
                if ($priority[$new] > $priority[$current]) {
                    $studentStatuses[$sid] = $new;
                    $studentRecords[$sid] = $record;
                }
            }
        }

        $hadir = 0;
        $late = 0;
        $absent = 0;
        $permission = 0;
        $sick = 0;
        $provisional = 0;

        foreach ($studentStatuses as $status) {
            switch ($status) {
                case 'present':    $hadir++; break;
                case 'late':       $late++; break;
                case 'absent':     $absent++; break;
                case 'permission': $permission++; break;
                case 'sick':       $sick++; break;
                case 'provisional': $provisional++; break;
            }
        }

        $studentsWithRecord = count($studentStatuses);
        $alpa = $totalStudents - $studentsWithRecord;

        $activeStudents = $studentQuery->get();

        $rows = [];
        $no = 1;
        foreach ($activeStudents as $student) {
            $sid = $student->id;
            $row = [
                'no' => $no++,
                'name' => $student->user->name ?? '-',
                'check_in_time' => '-',
                'status' => 'Alpa',
            ];

            if (isset($studentRecords[$sid])) {
                $record = $studentRecords[$sid];
                $row['check_in_time'] = $record->check_in_at?->toIso8601String() ?? '-';
                $row['status'] = $record->getStatusLabel();
            }

            $rows[] = $row;
        }

        return [
            'date' => $date,
            'total_students' => $totalStudents,
            'attendance' => [
                'hadir' => $hadir,
                'terlambat' => $late,
                'sakit' => $sick,
                'izin' => $permission,
                'alpa' => $alpa,
            ],
            'attendance_rate' => $totalStudents > 0
                ? round((($hadir + $late) / $totalStudents) * 100, 2)
                : 0,
            'rows' => $rows,
        ];
    }

    /**
     * Get monthly attendance report.
     *
     * @param  string     $startDate
     * @param  string     $endDate
     * @param  int|null   $classId
     * @return array
     */
    public function getMonthlyReport(string $startDate, string $endDate, ?int $classId = null): array
    {
        $query = AttendanceRecord::whereDate('attendance_date', '>=', $startDate)
            ->whereDate('attendance_date', '<=', $endDate);

        $classInfo = null;
        if ($classId) {
            $class = ClassModel::find($classId);
            if ($class) {
                $classInfo = [
                    'id' => $class->id,
                    'name' => $class->name,
                    'grade' => $class->grade,
                ];
            }

            $query->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        $records = $query->get();

        // Group by date for daily breakdown
        $dailyBreakdown = $records->groupBy(function ($record) {
            return $record->attendance_date instanceof \Carbon\Carbon
                ? $record->attendance_date->toDateString()
                : (string) $record->attendance_date;
        })->map(function ($dayRecords) {
            return [
                'date' => $dayRecords->first()->attendance_date instanceof \Carbon\Carbon
                    ? $dayRecords->first()->attendance_date->toDateString()
                    : (string) $dayRecords->first()->attendance_date,
                'hadir' => $dayRecords->where('status', 'present')->count(),
                'terlambat' => $dayRecords->where('status', 'late')->count(),
                'tidak_hadir' => $dayRecords->where('status', 'absent')->count(),
                'izin' => $dayRecords->where('status', 'permission')->count(),
                'sakit' => $dayRecords->where('status', 'sick')->count(),
                'provisional' => $dayRecords->where('status', 'provisional')->count(),
            ];
        })->values()->all();

        $total = $records->count();

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'class' => $classInfo,
            ],
            'summary' => [
                'total_records' => $total,
                'hadir' => $records->where('status', 'present')->count(),
                'terlambat' => $records->where('status', 'late')->count(),
                'tidak_hadir' => $records->where('status', 'absent')->count(),
                'izin' => $records->where('status', 'permission')->count(),
                'sakit' => $records->where('status', 'sick')->count(),
                'provisional' => $records->where('status', 'provisional')->count(),
            ],
            'daily_breakdown' => $dailyBreakdown,
        ];
    }

    public function getWeeklyReport(
        string $startDate,
        string $endDate,
        ?int $classId = null,
        ?int $scheduleId = null
    ): array {
        $records = AttendanceRecord::query()
            ->whereDate('attendance_date', '>=', $startDate)
            ->whereDate('attendance_date', '<=', $endDate)
            ->with(['student.user', 'student.class']);

        if ($classId !== null) {
            $records->whereHas('student', function ($query) use ($classId) {
                $query->where('class_id', $classId);
            });
        }

        if ($scheduleId !== null) {
            $records->where('session_id', $scheduleId);
        }

        $records = $records->get();

        $studentQuery = Student::active();
        if ($classId !== null) {
            $studentQuery->where('class_id', $classId);
        }

        $totalStudents = $studentQuery->count();
        $hadir = $records->where('status', 'present')->count();
        $terlambat = $records->where('status', 'late')->count();
        $sakit = $records->where('status', 'sick')->count();
        $izin = $records->where('status', 'permission')->count();
        $alpa = $totalStudents - $records->pluck('student_id')->unique()->count();
        $attendanceRate = $totalStudents > 0
            ? round((($hadir + $terlambat) / $totalStudents) * 100, 2)
            : 0;

        $summary = [
            'total_students' => $totalStudents,
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'sakit' => $sakit,
            'izin' => $izin,
            'alpa' => $alpa,
            'attendance_rate' => $attendanceRate,
        ];

        $dayLabels = [
            'monday' => 'Sen',
            'tuesday' => 'Sel',
            'wednesday' => 'Rab',
            'thursday' => 'Kam',
            'friday' => 'Jum',
            'saturday' => 'Sab',
            'sunday' => 'Min',
        ];

        $weeklyBreakdown = [];
        $currentDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        $lastDate = \Carbon\Carbon::parse($endDate)->startOfDay();

        while ($currentDate->lessThanOrEqualTo($lastDate)) {
            $dateKey = $currentDate->toDateString();
            $dayRecords = $records->filter(function ($record) use ($dateKey) {
                $recordDate = $record->attendance_date instanceof \Carbon\Carbon
                    ? $record->attendance_date->toDateString()
                    : (string) $record->attendance_date;

                return $recordDate === $dateKey;
            });
            $dayKey = strtolower($currentDate->format('l'));
            $studentsWithRecord = $dayRecords->pluck('student_id')->unique()->count();

            $weeklyBreakdown[] = [
                'day_key' => $dayKey,
                'date' => $dateKey,
                'day_label' => $dayLabels[$dayKey] ?? $dayKey,
                'hadir' => $dayRecords->where('status', 'present')->count(),
                'terlambat' => $dayRecords->where('status', 'late')->count(),
                'sakit' => $dayRecords->where('status', 'sick')->count(),
                'izin' => $dayRecords->where('status', 'permission')->count(),
                'alpa' => max(0, $totalStudents - $studentsWithRecord),
            ];

            $currentDate->addDay();
        }

        $dayKeyNames = [
            'monday' => 'senin',
            'tuesday' => 'selasa',
            'wednesday' => 'rabu',
            'thursday' => 'kamis',
            'friday' => 'jumat',
            'saturday' => 'sabtu',
            'sunday' => 'minggu',
        ];

        $dateByDay = [];
        $rowDate = \Carbon\Carbon::parse($startDate)->startOfDay();
        $rowLastDate = \Carbon\Carbon::parse($endDate)->startOfDay();
        while ($rowDate->lessThanOrEqualTo($rowLastDate)) {
            $dateByDay[$dayKeyNames[strtolower($rowDate->format('l'))]] = $rowDate->toDateString();
            $rowDate->addDay();
        }

        $statusPriority = [
            'absent' => 5,
            'sick' => 4,
            'permission' => 3,
            'provisional' => 2,
            'late' => 1,
            'present' => 0,
        ];

        $statusLabels = [
            'present' => 'Hadir',
            'late' => 'Telat',
            'sick' => 'Sakit',
            'permission' => 'Izin',
        ];

        $rowsStudentQuery = Student::active()->with('user');
        if ($classId !== null) {
            $rowsStudentQuery->where('class_id', $classId);
        }

        $rows = [];
        $rowNo = 1;

        foreach ($rowsStudentQuery->get() as $student) {
            $recordByDate = $records
                ->where('student_id', $student->id)
                ->groupBy(function ($record) {
                    return $record->attendance_date instanceof \Carbon\Carbon
                        ? $record->attendance_date->toDateString()
                        : (string) $record->attendance_date;
                })
                ->map(function ($dateRecords) use ($statusPriority) {
                    $selected = $dateRecords->first();
                    foreach ($dateRecords as $dateRecord) {
                        if (($statusPriority[$dateRecord->status] ?? 0) > ($statusPriority[$selected->status] ?? 0)) {
                            $selected = $dateRecord;
                        }
                    }

                    return $selected;
                });

            $row = [
                'no' => $rowNo++,
                'name' => $student->user->name ?? '-',
            ];
            $totals = [
                'hadir' => 0,
                'terlambat' => 0,
                'sakit' => 0,
                'izin' => 0,
                'alpa' => 0,
            ];

            foreach ($dayKeyNames as $key) {
                $dateKey = $dateByDay[$key] ?? null;
                if ($dateKey === null) {
                    $row[$key] = '-';
                    continue;
                }

                $record = $recordByDate->get($dateKey);
                if ($record !== null) {
                    $status = $record->status;
                } else {
                    $status = 'absent';
                }

                if ($status === 'present') {
                    $totals['hadir']++;
                } elseif ($status === 'late') {
                    $totals['terlambat']++;
                } elseif ($status === 'sick') {
                    $totals['sakit']++;
                } elseif ($status === 'permission') {
                    $totals['izin']++;
                } else {
                    $totals['alpa']++;
                }

                $row[$key] = $statusLabels[$status] ?? 'Alpa';
            }

            $row['total'] = $totals;
            $rows[] = $row;
        }

        return [
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'summary' => $summary,
            'weekly_breakdown' => $weeklyBreakdown,
            'rows' => $rows,
        ];
    }

    /**
     * Get attendance history for a specific student.
     *
     * @param  Student  $student
     * @return array
     */
    public function getStudentReport(Student $student): array
    {
        $records = AttendanceRecord::where('student_id', $student->id)
            ->with(['session', 'schoolLocation'])
            ->orderBy('attendance_date', 'desc')
            ->latest('check_in_at')
            ->get();

        $history = $records->map(function ($record) {
            return [
                'date' => $record->attendance_date instanceof \Carbon\Carbon
                    ? $record->attendance_date->toDateString()
                    : (string) $record->attendance_date,
                'session' => $record->session ? [
                    'id' => $record->session->id,
                    'name' => $record->session->name,
                    'type' => $record->session->type,
                ] : null,
                'status' => $record->status,
                'status_label' => $record->getStatusLabel(),
                'check_in_at' => $record->check_in_at?->toIso8601String(),
                'check_out_at' => $record->check_out_at?->toIso8601String(),
            ];
        })->values()->all();

        $total = $records->count();
        $present = $records->whereIn('status', ['present', 'late'])->count();
        $absent = $records->where('status', 'absent')->count();
        $late = $records->where('status', 'late')->count();
        $permission = $records->where('status', 'permission')->count();
        $sick = $records->where('status', 'sick')->count();

        return [
            'student' => [
                'id' => $student->id,
                'nis' => $student->nis,
                'name' => $student->user->name ?? null,
                'class' => $student->class ? [
                    'id' => $student->class->id,
                    'name' => $student->class->name,
                ] : null,
            ],
            'summary' => [
                'total_records' => $total,
                'hadir' => $present,
                'terlambat' => $late,
                'tidak_hadir' => $absent,
                'izin' => $permission,
                'sakit' => $sick,
                'attendance_rate' => $total > 0 ? round(($present / $total) * 100, 2) : 0,
            ],
            'history' => $history,
        ];
    }

    /**
     * Get a preview of data that would be exported.
     *
     * @param  string    $type   export type (daily, monthly, student)
     * @param  string|null $date
     * @param  int|null  $classId
     * @return array
     */
    public function getExportPreview(string $type, ?string $date = null, ?int $classId = null): array
    {
        $recordCount = 0;
        $previewData = [];

        switch ($type) {
            case 'daily':
                $date = $date ?? now()->toDateString();
                $query = AttendanceRecord::whereDate('attendance_date', $date);

                if ($classId) {
                    $query->whereHas('student', function ($q) use ($classId) {
                        $q->where('class_id', $classId);
                    });
                }

                $recordCount = $query->count();
                $previewData = [
                    'type' => 'daily',
                    'date' => $date,
                    'filters' => ['class_id' => $classId],
                ];
                break;

            case 'monthly':
                $date = $date ?? now()->toDateString();
                $query = AttendanceRecord::whereDate('attendance_date', $date);

                if ($classId) {
                    $query->whereHas('student', function ($q) use ($classId) {
                        $q->where('class_id', $classId);
                    });
                }

                $recordCount = $query->count();
                $previewData = [
                    'type' => 'monthly',
                    'month' => $date,
                    'filters' => ['class_id' => $classId],
                ];
                break;

            case 'student':
                $student = $classId
                    ? Student::find($classId)
                    : null;

                $recordCount = $student
                    ? AttendanceRecord::where('student_id', $student->id)->count()
                    : 0;

                $previewData = [
                    'type' => 'student',
                    'student_id' => $classId,
                    'student_name' => $student?->user?->name,
                ];
                break;

            default:
                return [
                    'success' => false,
                    'message' => "Unknown export type: {$type}.",
                ];
        }

        return [
            'success' => true,
            'preview' => $previewData,
            'record_count' => $recordCount,
            'message' => "Export preview ready. {$recordCount} records will be exported.",
        ];
    }
}
