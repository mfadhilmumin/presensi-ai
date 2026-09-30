<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;

class UserResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'student' => $this->whenLoaded('student', function () {
                $student = $this->student;
                $lastAttendance = null;
                if ($student->relationLoaded('attendanceRecords') && $student->attendanceRecords->isNotEmpty()) {
                    $last = $student->attendanceRecords->first();
                    $lastAttendance = [
                        'id' => $last->id,
                        'attendance_date' => $last->attendance_date?->toDateString(),
                        'check_in_at' => $last->check_in_at?->toDateTimeString(),
                        'status' => $last->status,
                        'status_label' => $last->getStatusLabel(),
                    ];
                }
                $todayAttendance = null;
                if ($student->relationLoaded('attendanceRecords') && $student->attendanceRecords->isNotEmpty()) {
                    $today = $student->attendanceRecords->firstWhere('attendance_date', today());
                    if ($today) {
                        $todayAttendance = [
                            'status' => $today->status,
                            'status_label' => $today->getStatusLabel(),
                        ];
                    }
                }
                return [
                    'id' => $student->id,
                    'nis' => $student->nis,
                    'nisn' => $student->nisn,
                    'class_id' => $student->class_id,
                    'status' => $student->status,
                    'class' => $student->relationLoaded('class') && $student->class ? [
                        'id' => $student->class->id,
                        'name' => $student->class->name,
                        'grade' => $student->class->grade,
                        'major' => $student->class->major,
                        'academic_year' => $student->class->academic_year,
                    ] : null,
                    'last_attendance' => $lastAttendance,
                    'today_attendance' => $todayAttendance,
                ];
            }),
        ];
    }
}