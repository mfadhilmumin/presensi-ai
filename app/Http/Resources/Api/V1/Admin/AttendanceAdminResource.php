<?php

namespace App\Http\Resources\Api\V1\Admin;

use App\Http\Resources\Api\V1\ApiResource;

class AttendanceAdminResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'student_name' => $this->student?->user?->name ?? '-',
            'nis' => $this->student?->nis ?? '-',
            'class' => $this->student?->class?->name ?? '-',
            'attendance_date' => $this->attendance_date?->toDateString(),
            'status' => $this->status,
            'check_in_at' => $this->check_in_at?->format('H:i'),
            'face_similarity' => $this->face_similarity,
            'liveness_score' => $this->liveness_score,
        ];
    }
}
