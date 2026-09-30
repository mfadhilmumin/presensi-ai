<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceQueue extends Model
{
    protected $table = 'attendance_queue';

    protected $fillable = [
        'student_id',
        'session_id',
        'school_location_id',
        'attendance_date',
        'payload',
        'status',
        'attempts',
        'max_attempts',
        'error_message',
        'result',
        'processed_at',
    ];

    protected $casts = [
        'attendance_date' => 'date',
        'payload' => 'array',
        'attempts' => 'integer',
        'max_attempts' => 'integer',
        'result' => 'array',
        'processed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AttendanceSession::class, 'session_id');
    }

    public function schoolLocation(): BelongsTo
    {
        return $this->belongsTo(SchoolLocation::class, 'school_location_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeProcessing($query)
    {
        return $query->where('status', 'processing');
    }

    public function scopeFailed($query)
    {
        return $query->where('status', 'failed');
    }

    public function scopeRetryable($query)
    {
        return $query->where('status', 'failed')
            ->where('attempts', '<', 'max_attempts');
    }

    public function markProcessing(): void
    {
        $this->update([
            'status' => 'processing',
            'attempts' => $this->attempts + 1,
        ]);
    }

    public function markCompleted(array $result): void
    {
        // Strip biometric data from payload on successful completion
        $cleanPayload = $this->stripBiometricPayload();

        $this->update([
            'status' => 'processed',
            'result' => $result,
            'processed_at' => now(),
            'payload' => $cleanPayload,
        ]);
    }

public function markFailed(string $error, bool $permanentFailure = false): void
{
    $updateData = [
        'status' => ($permanentFailure || $this->attempts >= $this->max_attempts)
            ? 'failed'
            : 'pending',

        'error_message' => $error,
    ];

    if ($permanentFailure || $this->attempts >= $this->max_attempts) {
        $updateData['payload'] = $this->stripBiometricPayload();
    }

    $this->update($updateData);
}

    /**
     * Remove biometric data (face_image_base64) from payload for storage efficiency.
     * Keeps non-sensitive metadata (record_id, latitude, longitude).
     */
    protected function stripBiometricPayload(): array
    {
        $payload = $this->payload ?? [];

        return [
            'record_id' => $payload['record_id'] ?? null,
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
        ];
    }
}
