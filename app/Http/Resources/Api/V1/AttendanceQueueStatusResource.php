<?php

namespace App\Http\Resources\Api\V1;

class AttendanceQueueStatusResource extends ApiResource
{
    protected function resourceArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'error_message' => $this->error_message,
            'result' => $this->result,
            'attempts' => $this->attempts,
            'max_attempts' => $this->max_attempts,
            'processed_at' => $this->processed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}