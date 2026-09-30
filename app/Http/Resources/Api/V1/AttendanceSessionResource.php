<?php

namespace App\Http\Resources\Api\V1;

class AttendanceSessionResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'start_time' => $this->start_time?->format('H:i'),
            'end_time' => $this->end_time?->format('H:i'),
            'late_threshold_minutes' => $this->late_threshold_minutes,
            'class_id' => $this->class_id,
            'class_ids' => $this->whenLoaded('classes', fn () => $this->classes->pluck('id')->all()),
            'type' => $this->type,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'class' => $this->whenLoaded('class', function () {
                return [
                    'id' => $this->class->id,
                    'name' => $this->class->name,
                    'grade' => $this->class->grade,
                    'major' => $this->class->major,
                ];
            }),
            'classes' => $this->whenLoaded('classes', function () {
                return $this->classes->map(function ($class) {
                    return [
                        'id' => $class->id,
                        'name' => $class->name,
                        'grade' => $class->grade,
                        'major' => $class->major,
                    ];
                })->values()->all();
            }),
            'is_check_in' => $this->whenLoaded('class', function () {
                return $this->type === 'check_in';
            }, fn () => $this->type === 'check_in'),
            'is_check_out' => $this->whenLoaded('class', function () {
                return $this->type === 'check_out';
            }, fn () => $this->type === 'check_out'),
        ];
    }
}