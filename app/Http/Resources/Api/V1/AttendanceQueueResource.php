<?php

namespace App\Http\Resources\Api\V1;

class AttendanceQueueResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'session_id' => $this->session_id,
            'school_location_id' => $this->school_location_id,
            'attendance_date' => $this->attendance_date?->toDateString(),
            'status' => $this->status,
            'attempts' => $this->attempts,
            'max_attempts' => $this->max_attempts,
            'error_message' => $this->error_message,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'student' => $this->whenLoaded('student', function () {
                return [
                    'id' => $this->student->id,
                    'nis' => $this->student->nis,
                    'name' => $this->student->user->name ?? null,
                ];
            }),
            'session' => $this->whenLoaded('session', function () {
                return [
                    'id' => $this->session->id,
                    'name' => $this->session->name,
                    'type' => $this->session->type,
                ];
            }),
        ];
    }
}