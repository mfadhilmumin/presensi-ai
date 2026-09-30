<?php

namespace App\Http\Controllers\Api\V1;

use App\Jobs\ProcessAttendanceQueueJob;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Attendance\CheckInRequest;
use App\Http\Requests\Api\V1\Attendance\CheckOutRequest;
use App\Http\Requests\Api\V1\Attendance\SubmitAttendanceRequest;
use App\Http\Resources\Api\V1\AttendanceQueueResource;
use App\Http\Resources\Api\V1\AttendanceQueueStatusResource;
use App\Http\Resources\Api\V1\AttendanceRecordResource;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\SchoolLocation;
use App\Models\Student;
use App\Services\AttendanceService;
use App\Services\AttendanceSessionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected AttendanceSessionService $sessionService
    ) {
    }

    /**
     * Student check-in.
     */
    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        $session = AttendanceSession::where('id', $request->input('session_id'))
            ->where('is_active', true)
            ->first();

        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Active attendance session not found.',
                    'details' => [],
                ],
            ], 404);
        }

        if (! $session->isWithinSession()) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'Attendance session is not currently active.',
                    'details' => [],
                ],
            ], 400);
        }

        $result = $this->attendanceService->initiateCheckIn(
            $student,
            $session,
            $request->input('school_location_id'),
            $request->input('latitude'),
            $request->input('longitude'),
            $request->input('face_image')
        );

        $record = $result['record']->load(['student.user', 'session', 'schoolLocation']);
        $queue = $result['queue']?->load(['student.user', 'session']);

        return response()->json([
            'data' => [
                'record' => new AttendanceRecordResource($record),
                'queue' => $queue ? new AttendanceQueueResource($queue) : null,
                'already_recorded' => $result['already_recorded'],
            ],
            'meta' => [
                'message' => $result['message'],
            ],
        ], $result['already_recorded'] ? 200 : 201);
    }

    /**
     * Student check-out.
     */
    public function checkOut(CheckOutRequest $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        $session = AttendanceSession::where('id', $request->input('session_id'))
            ->where('is_active', true)
            ->first();

        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Active attendance session not found.',
                    'details' => [],
                ],
            ], 404);
        }

        $result = $this->attendanceService->initiateCheckOut(
            $student,
            $session,
            $request->input('school_location_id'),
            $request->input('latitude'),
            $request->input('longitude')
        );

        if (! $result['record']) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => $result['message'],
                    'details' => [],
                ],
            ], 404);
        }

        $record = $result['record']->load(['student.user', 'session', 'schoolLocation']);

        return response()->json([
            'data' => [
                'record' => new AttendanceRecordResource($record),
            ],
            'meta' => [
                'message' => $result['message'],
            ],
        ]);
    }

    /**
     * Check if an attendance session is currently active for the student's class.
     */
    public function sessionCheck(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        Gate::authorize('viewAny', AttendanceSession::class);

        $session = $this->sessionService->getActiveSessionForStudent($student);

        if (! $session) {
            return response()->json([
                'data' => null,
                'meta' => [
                    'message' => 'Presensi belum dibuka.',
                ],
            ]);
        }

        $session->load('class');

        return response()->json([
            'data' => [
                'session_id' => $session->id,
                'class' => $session->class ? [
                    'id' => $session->class->id,
                    'name' => $session->class->name,
                    'grade' => $session->class->grade,
                    'major' => $session->class->major,
                ] : null,
                'start_time' => $session->start_time,
                'end_time' => $session->end_time,
                'type' => $session->type,
                'status' => 'active',
            ],
            'meta' => [
                'message' => 'Attendance session is active.',
            ],
        ]);
    }

    /**
     * Get student attendance history.
     */
    public function studentHistory(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        Gate::authorize('view', $student);

        $records = $this->attendanceService->getStudentAttendance(
            $student->id,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $summary = $this->attendanceService->getStudentSummary(
            $student->id,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $data = $records->map(fn ($record) => (new AttendanceRecordResource($record))->resolve($request))
            ->values()
            ->all();

        return response()->json([
            'data' => $data,
            'meta' => [
                'count' => $records->count(),
                'summary' => $summary,
            ],
        ]);
    }

    /**
     * Get student attendance summary.
     */
    public function studentSummary(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        Gate::authorize('view', $student);

        $summary = $this->attendanceService->getStudentSummary(
            $student->id,
            $request->input('start_date'),
            $request->input('end_date')
        );

        return response()->json([
            'data' => $summary,
            'meta' => [],
        ]);
    }

    /**
     * Check if student has attendance record today.
     *
     * GET /api/v1/student/attendance/today
     */
    public function checkTodayAttendance(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        $today = now('Asia/Makassar')->toDateString();
        $record = AttendanceRecord::where('student_id', $student->id)
            ->whereDate('attendance_date', $today)
            ->first();

        return response()->json([
            'data' => [
                'attended' => $record !== null,
                'record' => $record ? new AttendanceRecordResource($record) : null,
            ],
            'meta' => [],
        ]);
    }

    /**
     * Get the status of a student's own attendance queue.
     *
     * GET /api/v1/student/attendance/queue/{queueId}
     */
    public function queueStatus(Request $request, int $queueId): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

         $queue = AttendanceQueue::find($queueId);

        if (! $queue) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Attendance queue not found.',
                    'details' => [],
                ],
            ], 404);
        }

        Gate::authorize('view', $queue);

        // Load associated attendance record if available
        $attendanceRecord = $this->loadAttendanceRecord($queue);

        $data = (new AttendanceQueueStatusResource($queue))->resolve($request);
        $data['attendance_record'] = $attendanceRecord
            ? (new AttendanceRecordResource($attendanceRecord))->resolve($request)
            : null;

        return response()->json([
            'data' => $data,
            'meta' => [
                'message' => 'Attendance queue status retrieved.',
            ],
        ]);
    }

    /**
     * Load the attendance record associated with this queue.
     */
    protected function loadAttendanceRecord(AttendanceQueue $queue): ?AttendanceRecord
    {
        return AttendanceRecord::where('student_id', $queue->student_id)
            ->where('session_id', $queue->session_id)
            ->whereDate('attendance_date', $queue->attendance_date?->toDateString())
            ->first();
    }

    /**
     * Submit attendance request with captured face image.
     * Creates attendance queue entry (pending) for AI verification later.
     */
    public function submitAttendance(SubmitAttendanceRequest $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        $session = AttendanceSession::where('id', $request->input('attendance_session_id'))
            ->where('is_active', true)
            ->first();

        if (! $session) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Active attendance session not found.',
                    'details' => [],
                ],
            ], 404);
        }

        if (! $session->isWithinSession()) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'Attendance session is not currently active.',
                    'details' => [],
                ],
            ], 400);
        }

        if ($session->class_id && $session->class_id !== $student->class_id) {
            return response()->json([
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Student does not belong to this session class.',
                    'details' => [],
                ],
            ], 403);
        }

        $faceImage = $request->input('face_image');

        if (empty($faceImage)) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'Face image is required.',
                    'details' => [],
                ],
            ], 400);
        }

        // Validate location against school location (default active)
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $distanceMeters = null;
        $schoolLocation = null;

        if ($latitude !== null && $longitude !== null) {
            $schoolLocation = SchoolLocation::active()->default()->first();

            if ($schoolLocation) {
                $distanceMeters = (int) round($schoolLocation->calculateDistance(
                    (float) $latitude,
                    (float) $longitude
                ));

                if (!$schoolLocation->isWithinRadius((float) $latitude, (float) $longitude)) {
                    return response()->json([
                        'error' => [
                            'code' => 'OUTSIDE_SCHOOL_AREA',
                            'message' => 'Anda berada di luar area sekolah. Jarak: ' . $distanceMeters . ' meter, Radius: ' . $schoolLocation->radius_meters . ' meter.',
                            'details' => [
                                'distance_meters' => $distanceMeters,
                                'radius_meters' => $schoolLocation->radius_meters,
                            ],
                        ],
                    ], 403);
                }
            }
        }

        $payload = [
            'face_image_base64' => $faceImage,
        ];

        // Attach student's enrolled face embedding so the AI job can verify identity
        $referenceData = $this->attendanceService->getStudentReferenceEmbedding($student);
        if ($referenceData) {
            $payload = array_merge($payload, $referenceData);
        }

        $queue = AttendanceQueue::create([
            'student_id' => $student->id,
            'session_id' => $session->id,
            'school_location_id' => $schoolLocation?->id,
            'attendance_date' => now()->toDateString(),
            'payload' => array_merge($payload, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'distance_meters' => $distanceMeters,
            ]),
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        Log::info('ProcessAttendanceQueueJob: queue created', [
            'queue_id' => $queue->id,
            'student_id' => $student->id,
            'session_id' => $session->id,
            'has_reference_embedding' => isset($payload['reference_embedding']),
            'distance_meters' => $distanceMeters,
        ]);

        // Dispatch AI verification job (runs synchronously when QUEUE_CONNECTION=sync)
        ProcessAttendanceQueueJob::dispatch($queue);

        return response()->json([
            'data' => new AttendanceQueueResource($queue->load(['student.user', 'session'])),
            'meta' => [
                'message' => 'Attendance request submitted successfully.',
            ],
        ], 201);
    }
}