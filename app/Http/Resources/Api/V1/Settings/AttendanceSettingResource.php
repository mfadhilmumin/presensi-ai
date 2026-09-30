<?php

namespace App\Http\Resources\Api\V1\Settings;

use App\Http\Resources\Api\V1\ApiResource;

class AttendanceSettingResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'entry_time' => $this->entry_time?->format('H:i'),
            'late_limit' => $this->late_limit?->format('H:i'),
            'exit_time' => $this->exit_time?->format('H:i'),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}