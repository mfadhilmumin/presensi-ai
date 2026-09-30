<?php

namespace App\Jobs;

use App\Events\AttendanceFailed;
use App\Events\AttendanceRecorded;
use App\Exceptions\AiServiceException;
use App\Exceptions\AiServiceTimeoutException;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Services\AiServiceClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessAttendanceQueueJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    public int $tries = 3;
    public int $backoff = 60;

    public function __construct(
        public AttendanceQueue $attendanceQueue
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(AiServiceClient $aiClient): void
    {
        Log::info('ProcessAttendanceQueueJob START', [
            'queue_id' => $this->attendanceQueue->id,
        ]);

        $queue = $this->attendanceQueue->fresh();

        if (! $queue) {
            Log::warning('ProcessAttendanceQueueJob: queue entry not found', [
                'queue_id' => $this->attendanceQueue->id,
            ]);
            return;
        }

        Log::info('ProcessAttendanceQueueJob: status before markProcessing', [
            'queue_id' => $queue->id,
            'status' => $queue->status,
            'attempts' => $queue->attempts,
        ]);

        if ($queue->status !== 'pending') {
            Log::info('ProcessAttendanceQueueJob: queue entry already processed', [
                'queue_id' => $queue->id,
                'status' => $queue->status,
            ]);
            return;
        }

        $queue->markProcessing();

        Log::info('ProcessAttendanceQueueJob: status after markProcessing', [
            'queue_id' => $queue->id,
            'status' => $queue->status,
            'attempts' => $queue->attempts,
        ]);

        $payload = $queue->payload ?? [];
        $faceImageBase64 = $payload['face_image_base64'] ?? null;

        if (! $faceImageBase64) {
            $queue->markFailed('No face image provided in queue payload.');
            try {
                event(new AttendanceFailed($queue));
            } catch (\Throwable $e) {
                Log::warning('ProcessAttendanceQueueJob: failure notification dispatch failed', [
                    'queue_id' => $queue->id,
                    'error' => $e->getMessage(),
                ]);
            }
            return;
        }

        $referenceEmbedding = $payload['reference_embedding'] ?? null;
        $embeddingDimension = $payload['embedding_dimension'] ?? config('ai.defaults.embedding_dimension', 512);

        if (! $referenceEmbedding) {
            // Student has no enrolled face embedding — cannot verify
            Log::warning('ProcessAttendanceQueueJob: no reference embedding found', [
                'queue_id' => $queue->id,
                'student_id' => $queue->student_id,
            ]);

            $queue->update([
                'status' => 'failed',
                'error_message' => 'Student has no enrolled face embedding. Cannot verify identity.',
            ]);
            $this->updateRecordForFailedVerification($queue, $payload, 'No face embedding enrolled for student.');
            try {
                event(new AttendanceFailed($queue));
            } catch (\Throwable $e) {
                Log::warning('ProcessAttendanceQueueJob: failure notification dispatch failed', [
                    'queue_id' => $queue->id,
                    'error' => $e->getMessage(),
                ]);
            }
            return;
        }

        try {
            $aiPayload = [
                'student_id' => $queue->student_id,
                'face_image_base64' => $faceImageBase64,
                'reference_embedding' => $referenceEmbedding,
                'embedding_dimension' => $embeddingDimension,
                'metadata' => [
                    'queue_id' => $queue->id,
                    'record_id' => $payload['record_id'] ?? null,
                    'session_id' => $queue->session_id,
                    'attendance_date' => $queue->attendance_date?->toDateString(),
                    'captured_at' => now()->toIso8601String(),
                    'latitude' => $payload['latitude'] ?? null,
                    'longitude' => $payload['longitude'] ?? null,
                ],
                'timestamp' => now()->toIso8601String(),
            ];

            $result = $aiClient->verifyFace($aiPayload);

            $this->processResult($queue, $payload, $result);

        } catch (AiServiceTimeoutException $e) {
            $this->handleFailure($queue, $e, 'timeout');
        } catch (AiServiceException $e) {
            $this->handleFailure($queue, $e, 'service_error');
        } catch (\Throwable $e) {
            $this->handleFailure($queue, $e, 'unknown_error');
        }
    }

    /**
     * Process successful AI verification result.
     */
    protected function processResult(AttendanceQueue $queue, array $payload, array $result): void
    {
        $matched = (bool) ($result['matched'] ?? false);
        $similarity = (float) ($result['similarity'] ?? 0.0);
        $livenessScore = (float) ($result['liveness_score'] ?? 0.0);
        $livenessPassed = (bool) ($result['liveness_passed'] ?? false);
        $faceDetected = (bool) ($result['face_detected'] ?? false);
        $faceCount = (int) ($result['face_count'] ?? 0);
        $faceQuality = (float) ($result['face_quality'] ?? 0.0);
        $processingTimeMs = (int) ($result['processing_time_ms'] ?? 0);
        $modelVersion = (string) ($result['model_version'] ?? 'unknown');

        $aiResult = [
            'matched' => $matched,
            'similarity' => $similarity,
            'liveness_score' => $livenessScore,
            'liveness_passed' => $livenessPassed,
            'face_detected' => $faceDetected,
            'face_count' => $faceCount,
            'face_quality' => $faceQuality,
            'processing_time_ms' => $processingTimeMs,
            'model_version' => $modelVersion,
            'processed_at' => now()->toIso8601String(),
        ];

        // Create or update attendance record with AI verification results
        $verificationPassed = $matched && $livenessPassed;
        $record = $this->createOrUpdateAttendanceRecord(
            $queue,
            $payload,
            $verificationPassed,
            $similarity,
            $livenessScore,
            $verificationPassed
                ? null
                : $this->buildFailureNote($matched, $livenessPassed, $similarity, $livenessScore)
        );

        $queue->markCompleted($aiResult);

        Log::info('ProcessAttendanceQueueJob: verification completed', [
            'queue_id' => $queue->id,
            'matched' => $matched,
            'similarity' => $similarity,
            'liveness_passed' => $livenessPassed,
            'processing_time_ms' => $processingTimeMs,
        ]);

        // Fire event for successful processing
        if ($record) {
            try {
                event(new AttendanceRecorded($record->fresh()));
            } catch (\Throwable $e) {
                Log::warning('ProcessAttendanceQueueJob: notification dispatch failed', [
                    'queue_id' => $queue->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Create or update attendance record based on AI verification result.
     *
     * If a record already exists (from initiateCheckIn or a prior attempt),
     * update it with verification scores and appropriate status.
     * If no record exists yet, create a new one following the existing schema.
     *
     * Duplicate prevention: checks the unique constraint on
     * (student_id, session_id, attendance_date) before creating.
     */
    protected function createOrUpdateAttendanceRecord(
        AttendanceQueue $queue,
        array $payload,
        bool $verificationPassed,
        float $similarity,
        float $livenessScore,
        ?string $failureNote = null
    ): ?AttendanceRecord {
        $recordId = $payload['record_id'] ?? null;
        $record = $recordId ? AttendanceRecord::find($recordId) : null;

        $attendanceDate = $queue->attendance_date instanceof \Carbon\CarbonInterface
            ? $queue->attendance_date->toDateString()
            : $queue->attendance_date;

        if (! $record) {
            $record = AttendanceRecord::where('student_id', $queue->student_id)
                ->where('session_id', $queue->session_id)
                ->whereDate('attendance_date', $attendanceDate)
                ->first();
        }

        if ($record) {
            $updates = [
                'face_similarity' => $similarity,
                'liveness_score' => $livenessScore,
                'verified_by' => null,
            ];

            if ($verificationPassed) {
                if ($record->status === 'provisional') {
                    $updates['status'] = 'present';
                }
            } else {
                $updates['status'] = 'absent';
                $updates['notes'] = $failureNote ?? $this->buildFailureNote(false, false, $similarity, $livenessScore);
            }

            $record->update($updates);
        } else {
            $record = AttendanceRecord::create([
                'student_id' => $queue->student_id,
                'session_id' => $queue->session_id,
                'school_location_id' => $queue->school_location_id,
                'attendance_date' => $attendanceDate,
                'status' => $verificationPassed ? 'present' : 'absent',
                'check_in_at' => now(),
                'face_similarity' => $similarity,
                'liveness_score' => $livenessScore,
                'verified_by' => null,
                'notes' => $failureNote,
            ]);
        }

        return $record;
    }

    /**
     * Update attendance record when verification cannot proceed (e.g., no embedding).
     * Creates a failed record if one does not already exist.
     */
    protected function updateRecordForFailedVerification(AttendanceQueue $queue, array $payload, string $reason): void
    {
        $recordId = $payload['record_id'] ?? null;
        $record = $recordId ? AttendanceRecord::find($recordId) : null;

        $attendanceDate = $queue->attendance_date instanceof \Carbon\CarbonInterface
            ? $queue->attendance_date->toDateString()
            : $queue->attendance_date;

        if (! $record) {
            $record = AttendanceRecord::where('student_id', $queue->student_id)
                ->where('session_id', $queue->session_id)
                ->whereDate('attendance_date', $attendanceDate)
                ->first();
        }

        if ($record) {
            if ($record->status === 'provisional') {
                $record->update([
                    'status' => 'absent',
                    'notes' => $record->notes ? $record->notes . ' | ' . $reason : $reason,
                ]);
            }
        } else {
            AttendanceRecord::create([
                'student_id' => $queue->student_id,
                'session_id' => $queue->session_id,
                'school_location_id' => $queue->school_location_id,
                'attendance_date' => $attendanceDate,
                'status' => 'absent',
                'check_in_at' => now(),
                'verified_by' => null,
                'notes' => $reason,
            ]);
        }
    }

    /**
     * Handle job failure.
     */
    protected function handleFailure(AttendanceQueue $queue, \Throwable $exception, string $failureType): void
    {
        $errorMessage = $exception->getMessage();
        $permanentFailure =
            str_contains($errorMessage, 'MULTIPLE_FACES') ||
            str_contains($errorMessage, 'NO_FACE') ||
            str_contains($errorMessage, 'NO_FACE_DETECTED') ||
            str_contains($errorMessage, 'LOW_QUALITY');

        if (! $permanentFailure && $exception instanceof AiServiceException) {
            $body = $exception->getResponseBody();
            $bodyJson = $body ? json_encode($body) : '';
            $permanentFailure =
                str_contains($bodyJson, 'MULTIPLE_FACES') ||
                str_contains($bodyJson, 'NO_FACE') ||
                str_contains($bodyJson, 'NO_FACE_DETECTED') ||
                str_contains($bodyJson, 'LOW_QUALITY');
        }

        $queue->markFailed(
            $errorMessage,
            $permanentFailure
        );
        Log::error('ProcessAttendanceQueueJob: verification failed', [
            'queue_id' => $queue->id,
            'failure_type' => $failureType,
            'error' => $errorMessage,
            'attempts' => $queue->attempts,
            'max_attempts' => $queue->max_attempts,
        ]);

        try {
            event(new AttendanceFailed($queue));
        } catch (\Throwable $e) {
            Log::warning('ProcessAttendanceQueueJob: failure notification dispatch failed', [
                'queue_id' => $queue->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Re-throw if retryable
        if (! $permanentFailure && $queue->attempts < $queue->max_attempts) {
            $this->fail($exception);
        }
    }

    /**
     * Build human-readable failure note.
     */
    protected function buildFailureNote(bool $matched, bool $livenessPassed, float $similarity, float $livenessScore): string
    {
        $notes = [];

        if (! $matched) {
            $notes[] = "Face not matched (similarity: " . number_format($similarity, 4) . ")";
        }

        if (! $livenessPassed) {
            $notes[] = "Liveness check failed (score: " . number_format($livenessScore, 4) . ")";
        }

        return implode('; ', $notes) ?: 'Verification failed.';
    }

    /**
     * Handle a job failure.
     */
    public function failed(?\Throwable $exception): void
    {
        Log::error('ProcessAttendanceQueueJob: job failed permanently', [
            'queue_id' => $this->attendanceQueue->id,
            'exception' => $exception?->getMessage(),
        ]);

        $queue = $this->attendanceQueue->fresh();
        if ($queue) {
            $queue->markFailed($exception?->getMessage() ?? 'Job failed permanently.');
            event(new AttendanceFailed($queue));
        }
    }
}
