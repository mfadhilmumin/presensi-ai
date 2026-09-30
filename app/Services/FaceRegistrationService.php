<?php

namespace App\Services;

use App\Models\FaceEmbedding;
use App\Models\Student;

class FaceRegistrationService
{
    /**
     * Get face registration status for a student.
     * Read-only operation. Does NOT call AI service or process images.
     */
    public function getStatus(int $studentId): array
    {
        $embedding = FaceEmbedding::where('student_id', $studentId)->first();

        if (! $embedding) {
            return [
                'student_id' => $studentId,
                'face_registered' => false,
                'face_ready' => false,
                'embedding_id' => null,
                'quality_score' => null,
                'enrollment_count' => 0,
                'is_active' => null,
                'enrolled_at' => null,
                'message' => 'Face registration not yet completed.',
            ];
        }

        $isRegistered = $embedding->is_active && $embedding->quality_score > 0.500;

        return [
            'student_id' => $studentId,
            'face_registered' => $isRegistered,
            'face_ready' => $isRegistered,
            'embedding_id' => $embedding->id,
            'quality_score' => (float) $embedding->quality_score,
            'enrollment_count' => $embedding->enrollment_count,
            'is_active' => $embedding->is_active,
            'enrolled_at' => $embedding->enrolled_at?->toIso8601String(),
            'message' => $isRegistered
                ? 'Face registration completed.'
                : 'Face registration pending. Quality score below threshold.',
        ];
    }

    /**
     * Check if student has any face embedding record.
     */
    public function hasEmbedding(int $studentId): bool
    {
        return FaceEmbedding::where('student_id', $studentId)->exists();
    }

    /**
     * Check if face embedding is ready for recognition.
     */
    public function isReady(int $studentId): bool
    {
        $embedding = FaceEmbedding::where('student_id', $studentId)->first();

        if (! $embedding) {
            return false;
        }

        return $embedding->is_active && $embedding->quality_score > 0.500;
    }
}