<?php

namespace App\Http\Resources\Api\V1;

class ParentResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'relationship' => $this->relationship,
            'is_primary' => $this->is_primary,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'students' => $this->whenLoaded('students', function () {
                return $this->students->map(function ($student) {
                    return [
                        'id' => $student->id,
                        'nis' => $student->nis,
                        'name' => $student->user->name ?? null,
                        'class_id' => $student->class_id,
                        'status' => $student->status,
                    ];
                });
            }),
            'students_count' => $this->whenLoaded('students', function () {
                return $this->students->count();
            }, 0),
        ];
    }
}