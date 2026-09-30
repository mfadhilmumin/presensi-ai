<?php

namespace App\Http\Resources\Api\V1;

class FaceEmbeddingResource extends ApiResource
{
    protected function resourceArray(): array
    {
        $qualityThreshold = (float) config('ai.defaults.quality_threshold', 0.50);

        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'is_active' => $this->is_active,
            'quality_score' => $this->quality_score,
            'enrollment_count' => $this->enrollment_count,
            'metadata' => $this->metadata,
            'enrolled_at' => $this->enrolled_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            // Computed field — convenience indicator for consumers
            'face_ready' => $this->is_active && (float) $this->quality_score > $qualityThreshold,
        ];
    }
}
