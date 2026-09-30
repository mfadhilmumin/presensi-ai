<?php

namespace App\Http\Resources\Api\V1;

class ClassResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'grade' => $this->grade,
            'major' => $this->major,
            'academic_year' => $this->academic_year,
            'capacity' => $this->capacity,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'homeroom_teacher' => $this->whenLoaded('homeroomTeacher', function () {
                return [
                    'id' => $this->homeroomTeacher->id,
                    'name' => $this->homeroomTeacher->name,
                    'email' => $this->homeroomTeacher->email,
                ];
            }),
            'students_count' => $this->whenLoaded('students', function () {
                return $this->students->where('status', 'active')->count();
            }, 0),
            'students' => $this->whenLoaded('students', function () {
                return $this->students->map(function ($student) {
                    return [
                        'id' => $student->id,
                        'nis' => $student->nis,
                        'name' => $student->user->name ?? null,
                        'gender' => $student->gender,
                        'status' => $student->status,
                    ];
                });
            }),
        ];
    }
}