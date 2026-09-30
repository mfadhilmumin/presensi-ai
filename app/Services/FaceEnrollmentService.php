<?php

namespace App\Services;

use App\Models\FaceEmbedding;
use App\Models\Student;
use Illuminate\Support\Facades\Log;

class FaceEnrollmentService
{
    public function __construct(
        protected AiServiceClient $aiClient
    ) {
    }

    /**
     * Enroll a student's face by extracting an embedding from their photo
     * and persisting it to the face_embeddings table.
     *
     * @param  Student  $student
     * @param  string   $faceImageBase64  Base64-encoded face image (data URL or raw base64)
     * @return array
     */
    public function enroll(Student $student, string $faceImageBase64): array
    {
        // Extract embedding via AI service
        $result = $this->aiClient->extractEmbedding($faceImageBase64);

        $embedding = $result['embedding'] ?? [];
        $qualityScore = (float) ($result['quality_score'] ?? 0.0);
        $dimension = (int) ($result['dimension'] ?? 512);
        $faceCount = (int) ($result['face_count'] ?? 0);
        $modelVersion = (string) ($result['model_version'] ?? 'unknown');

        if ($faceCount === 0) {
            return [
                'success' => false,
                'status' => 'failed',
                'message' => 'No face detected in the provided image.',
                'student_id' => $student->id,
            ];
        }

        if (empty($embedding)) {
            return [
                'success' => false,
                'status' => 'failed',
                'message' => 'Failed to extract face embedding.',
                'student_id' => $student->id,
            ];
        }

        $expectedDimension = (int) config('ai.defaults.embedding_dimension', 512);
        $validationMessage = $this->validateEmbedding($embedding, $expectedDimension);
        if ($validationMessage !== true) {
            return [
                'success' => false,
                'status' => 'failed',
                'message' => $validationMessage,
                'student_id' => $student->id,
            ];
        }

        $qualityThreshold = (float) config('ai.defaults.quality_threshold', 0.50);

        if ($qualityScore < $qualityThreshold) {
            return [
                'success' => false,
                'status' => 'failed',
                'message' => 'Kualitas wajah terlalu rendah. Silakan ambil foto ulang dengan pencahayaan lebih baik.',
                'student_id' => $student->id,
            ];
        }

        // Upsert embedding record
        $embeddingRecord = FaceEmbedding::updateOrCreate(
            ['student_id' => $student->id],
            [
                'embedding' => $embedding,
                'quality_score' => round($qualityScore, 3),
                'enrollment_count' => $this->incrementEnrollmentCount($student->id),
                'metadata' => [
                    'model_version' => $modelVersion,
                    'dimension' => $dimension,
                    'extracted_at' => now()->toIso8601String(),
                ],
                'is_active' => true,
                'enrolled_at' => now(),
            ]
        );

        Log::info('FaceEnrollmentService: face enrolled', [
            'student_id' => $student->id,
            'embedding_id' => $embeddingRecord->id,
            'quality_score' => $qualityScore,
            'dimension' => $dimension,
        ]);

        return [
            'success' => true,
            'status' => 'active',
            'message' => 'Face enrollment completed successfully.',
            'student_id' => $student->id,
            'embedding_id' => $embeddingRecord->id,
            'quality_score' => $qualityScore,
            'dimension' => $dimension,
        ];
    }

    /**
     * Increment the enrollment count for a student's existing embedding.
     */
    protected function incrementEnrollmentCount(int $studentId): int
    {
        $existing = FaceEmbedding::where('student_id', $studentId)->first();

        return $existing ? $existing->enrollment_count + 1 : 1;
    }

    /**
     * Validate embedding vector integrity before storage.
     *
     * Rejects embeddings that:
     * - Do not match the expected dimension (default 512)
     * - Contain all zero values (indicates mock/dummy embedding)
     * - Contain NaN or Infinite values (invalid vector)
     *
     * @param  array  $embedding
     * @param  int    $expectedDimension
     * @return true|string  Returns true if valid, error message string if invalid
     */
    protected function validateEmbedding(array $embedding, int $expectedDimension = 512): true|string
    {
        $length = count($embedding);

        if ($length !== $expectedDimension) {
            return "Embedding dimension mismatch: expected {$expectedDimension}, got {$length}.";
        }

        $nonZeroCount = 0;

        foreach ($embedding as $value) {
            if (! is_numeric($value)) {
                return 'Embedding contains non-numeric values.';
            }

            $floatValue = (float) $value;

            if (is_nan($floatValue) || is_infinite($floatValue)) {
                return 'Embedding contains invalid numeric values (NaN or Infinite).';
            }

            if ($floatValue != 0.0) {
                $nonZeroCount++;
            }
        }

        if ($nonZeroCount === 0) {
            return 'Embedding is all zeros — face vector is invalid. The AI service may be running in mock mode without a loaded model. Please ensure a real face embedding model is available.';
        }

        return true;
    }

    /**
     * Get enrollment status (read-only).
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

        $qualityThreshold = (float) config('ai.defaults.quality_threshold', 0.50);
        $isReady = $embedding->is_active
            && (float) $embedding->quality_score > $qualityThreshold;

        return [
            'student_id' => $studentId,
            'face_registered' => $embedding->enrollment_count > 0,
            'face_ready' => $isReady,
            'embedding_id' => $embedding->id,
            'quality_score' => (float) $embedding->quality_score,
            'enrollment_count' => (int) $embedding->enrollment_count,
            'is_active' => (bool) $embedding->is_active,
            'enrolled_at' => $embedding->enrolled_at?->toIso8601String(),
            'message' => $isReady
                ? 'Face registration completed.'
                : 'Face registration pending. Quality score below threshold.',
        ];
    }

    /**
     * Toggle the active status of a student's face embedding.
     *
     * @param  Student  $student
     * @param  bool|null  $active  Explicit desired state (null = toggle)
     * @return array
     */
    public function toggleActive(Student $student, ?bool $active = null): array
    {
        $embedding = FaceEmbedding::where('student_id', $student->id)->first();

        if (! $embedding) {
            return [
                'success' => false,
                'message' => 'No face embedding found for this student.',
                'student_id' => $student->id,
                'is_active' => false,
            ];
        }

        $embedding->update([
            'is_active' => $active ?? ! $embedding->is_active,
        ]);

        $embedding->refresh();

        $qualityThreshold = (float) config('ai.defaults.quality_threshold', 0.50);

        return [
            'success' => true,
            'message' => $embedding->is_active
                ? 'Face embedding activated.'
                : 'Face embedding deactivated.',
            'student_id' => $student->id,
            'embedding_id' => $embedding->id,
            'is_active' => $embedding->is_active,
            'face_ready' => $embedding->is_active
                && (float) $embedding->quality_score > $qualityThreshold,
        ];
    }

    /**
     * Reset (deactivate) a student's face embedding.
     *
     * Does NOT delete the student record. Sets the embedding as inactive
     * and clears the enrollment data, allowing re-enrollment.
     *
     * @param  Student  $student
     * @return array
     */
    public function reset(Student $student): array
    {
        $embedding = FaceEmbedding::where('student_id', $student->id)->first();

        if (! $embedding) {
            return [
                'success' => false,
                'message' => 'No face embedding found for this student.',
                'student_id' => $student->id,
            ];
        }

        $embedding->update([
            'is_active' => false,
            'quality_score' => 0,
            'enrollment_count' => 0,
            'metadata' => null,
            'enrolled_at' => null,
        ]);

        Log::info('FaceEnrollmentService: face embedding reset', [
            'student_id' => $student->id,
            'embedding_id' => $embedding->id,
        ]);

        return [
            'success' => true,
            'message' => 'Face embedding has been reset. Student can re-enroll.',
            'student_id' => $student->id,
            'embedding_id' => $embedding->id,
            'is_active' => false,
        ];
    }
}
