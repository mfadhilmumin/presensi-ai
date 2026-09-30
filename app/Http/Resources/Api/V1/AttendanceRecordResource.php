<?php

namespace App\Http\Resources\Api\V1;

class AttendanceRecordResource extends ApiResource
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
            'status_label' => $this->getLabel(),
            'check_in_at' => $this->check_in_at?->toIso8601String(),
            'check_out_at' => $this->check_out_at?->toIso8601String(),
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'distance_meters' => $this->distance_meters,
            'face_similarity' => $this->face_similarity,
            'liveness_score' => $this->liveness_score,
            'verified_by' => $this->verified_by,
            'notes' => $this->notes,
            'created_at' => $this->created_at?->toIso8601String(),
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
                    'start_time' => $this->session->start_time?->format('H:i'),
                    'end_time' => $this->session->end_time?->format('H:i'),
                ];
            }),
            'school_location' => $this->whenLoaded('schoolLocation', function () {
                return [
                    'id' => $this->schoolLocation->id,
                    'name' => $this->schoolLocation->name,
                    'address' => $this->schoolLocation->address,
                ];
            }),
        ];
    }

    protected function getLabel(): string
    {
        return match ($this->status) {
            'present' => 'Hadir',
            'late' => 'Telat',
            'absent' => 'Alpa',
            'sick' => 'Sakit',
            'permission' => 'Izin',
            default => $this->status,
        };
    }
}