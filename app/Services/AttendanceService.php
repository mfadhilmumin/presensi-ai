<?php

namespace App\Services;

use App\Jobs\ProcessAttendanceQueueJob;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\FaceEmbedding;
use App\Models\SchoolLocation;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    /**
     * Initialize check-in process.
     * Creates attendance queue entry (pending) and/or attendance record.
     * Does NOT call AI service or process face images.
     */
    public function initiateCheckIn(
        Student $student,
        AttendanceSession $session,
        ?int $schoolLocationId = null,
        ?string $latitude = null,
        ?string $longitude = null,
        ?string $faceImageBase64 = null
    ): array {
        return DB::transaction(function () use ($student, $session, $schoolLocationId, $latitude, $longitude, $faceImageBase64) {
            $today = now()->toDateString();

            // Check if attendance record already exists for this student + session + date
            $existing = AttendanceRecord::where('student_id', $student->id)
                ->where('session_id', $session->id)
                ->where('attendance_date', $today)
                ->first();

            if ($existing) {
                return [
                    'record' => $existing,
                    'queue' => null,
                    'already_recorded' => true,
                    'message' => 'Attendance already recorded for this session.',
                ];
            }

            // Determine status: provisional when face image provided (awaiting AI verification),
            // otherwise based on time (late/present)
            if ($faceImageBase64) {
                $status = 'provisional';
            } else {
                $status = $session->isLate(now()->toTimeString()) ? 'late' : 'present';
            }

            // Calculate distance to school location if coordinates and location are available
            $distanceMeters = null;
            if ($schoolLocationId && $latitude !== null && $longitude !== null) {
                $schoolLocation = SchoolLocation::find($schoolLocationId);
                if ($schoolLocation) {
                    $distanceMeters = (int) round(
                        $this->calculateDistance(
                            (float) $schoolLocation->latitude,
                            (float) $schoolLocation->longitude,
                            (float) $latitude,
                            (float) $longitude
                        )
                    );
                }
            }

            // Create attendance record
            $record = AttendanceRecord::create([
                'student_id' => $student->id,
                'session_id' => $session->id,
                'school_location_id' => $schoolLocationId,
                'attendance_date' => $today,
                'status' => $status,
                'check_in_at' => now(),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance_meters' => $distanceMeters,
            ]);

            // Create queue entry for AI processing (face verification)
            $queue = null;
            if ($faceImageBase64) {
                $referenceData = $this->getStudentReferenceEmbedding($student);

                $payload = [
                    'face_image_base64' => $faceImageBase64,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'record_id' => $record->id,
                    'distance_meters' => $distanceMeters,
                ];

                if ($referenceData) {
                    $payload = array_merge($payload, $referenceData);
                }

                $queue = AttendanceQueue::create([
                    'student_id' => $student->id,
                    'session_id' => $session->id,
                    'school_location_id' => $schoolLocationId,
                    'attendance_date' => $today,
                    'payload' => $payload,
                    'status' => 'pending',
                    'attempts' => 0,
                    'max_attempts' => 3,
                ]);

                // Dispatch AI processing job
                ProcessAttendanceQueueJob::dispatch($queue);
            }

            return [
                'record' => $record,
                'queue' => $queue,
                'already_recorded' => false,
                'message' => 'Check-in successful.',
            ];
        });
    }

    /**
     * Load the student's face embedding to pass to the AI service for verification.
     */
    public function getStudentReferenceEmbedding(Student $student): ?array
    {
        $embedding = FaceEmbedding::where('student_id', $student->id)
            ->where('is_active', true)
            ->first();

        if (! $embedding) {
            return null;
        }

        $embeddingArray = $embedding->getEmbeddingArray();

        if (empty($embeddingArray)) {
            return null;
        }

        return [
            'reference_embedding' => $embeddingArray,
            'embedding_dimension' => count($embeddingArray),
            'quality_score' => (float) $embedding->quality_score,
        ];
    }

    /**
     * Initialize check-out process.
     */
    public function initiateCheckOut(
        Student $student,
        AttendanceSession $session,
        ?int $schoolLocationId = null,
        ?string $latitude = null,
        ?string $longitude = null
    ): array {
        return DB::transaction(function () use ($student, $session, $schoolLocationId, $latitude, $longitude) {
            $today = now()->toDateString();

            $record = AttendanceRecord::where('student_id', $student->id)
                ->where('session_id', $session->id)
                ->where('attendance_date', $today)
                ->first();

            if (! $record) {
                return [
                    'record' => null,
                    'message' => 'No check-in record found for this session.',
                ];
            }

            if ($record->check_out_at) {
                return [
                    'record' => $record,
                    'message' => 'Already checked out.',
                ];
            }

            $record->update([
                'check_out_at' => now(),
                'school_location_id' => $schoolLocationId ?? $record->school_location_id,
                'latitude' => $latitude ?? $record->latitude,
                'longitude' => $longitude ?? $record->longitude,
            ]);

            return [
                'record' => $record,
                'message' => 'Check-out successful.',
            ];
        });
    }

    /**
     * Get attendance records for a student.
     */
    public function getStudentAttendance(int $studentId, ?string $startDate = null, ?string $endDate = null)
    {
        $query = AttendanceRecord::where('student_id', $studentId)
            ->with(['session', 'schoolLocation', 'student.user']);

        if ($startDate) {
            $query->where('attendance_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('attendance_date', '<=', $endDate);
        }

        return $query->latest('attendance_date')->get();
    }

    /**
     * Get attendance summary for a student.
     */
    public function getStudentSummary(int $studentId, ?string $startDate = null, ?string $endDate = null): array
    {
        $query = AttendanceRecord::where('student_id', $studentId);

        if ($startDate) {
            $query->where('attendance_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->where('attendance_date', '<=', $endDate);
        }

        $records = $query->get();

        return [
            'total' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'late' => $records->where('status', 'late')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'sick' => $records->where('status', 'sick')->count(),
            'permission' => $records->where('status', 'permission')->count(),
            'attendance_rate' => $records->count() > 0
                ? round(($records->where('status', 'present')->count() + $records->where('status', 'late')->count()) / $records->count() * 100, 2)
                : 0,
        ];
    }

    /**
     * Get admin attendance list.
     *
     * Supported filters:
     *   - date (Y-m-d): filter by attendance date.
     *   - class_id: filter by the student's class.
     *   - status: filter by attendance status
     *     ('present' matches present+late, 'absent', 'permission', 'sick', 'late', 'provisional').
     */
    public function getAdminAttendance(array $filters = []): Collection
    {
        $query = AttendanceRecord::with(['student.user', 'student.class'])
            ->orderByDesc('attendance_date')
            ->orderByDesc('check_in_at');

        if (! empty($filters['date'])) {
            $query->whereDate('attendance_date', $filters['date']);
        }

        if (! empty($filters['class_id'])) {
            $query->byClass($filters['class_id']);
        }

        if (! empty($filters['status'])) {
            $query->byAdminStatus($filters['status']);
        }

        return $query->get();
    }

    /**
     * Calculate distance between two coordinates using Haversine formula.
     *
     * @param float $lat1 Origin latitude
     * @param float $lng1 Origin longitude
     * @param float $lat2 Destination latitude
     * @param float $lng2 Destination longitude
     * @return float Distance in meters
     */
    public function calculateDistance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadius = 6371000; // meters
        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lng1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lng2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }

    /**
     * Get attendance records for a class on a specific date.
     */
    public function getClassAttendance(int $classId, string $date)
    {
        return AttendanceRecord::whereHas('student', function ($q) use ($classId) {
            $q->where('class_id', $classId);
        })
            ->where('attendance_date', $date)
            ->with(['student.user', 'session', 'schoolLocation'])
            ->latest()
            ->get();
    }
}
