<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Attendance\AdminEnrollFaceRequest;
use App\Http\Requests\Api\V1\Attendance\EnrollFaceRequest;
use App\Http\Resources\Api\V1\FaceEmbeddingResource;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Services\FaceEnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Exceptions\AiServiceException;

class FaceEnrollmentController extends Controller
{
    public function __construct(
        protected FaceEnrollmentService $enrollmentService
    ) {
    }

    /**
     * Enroll / update a student's face embedding.
     *
     * POST /api/v1/student/face/enroll
     */
    public function enroll(EnrollFaceRequest $request): JsonResponse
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

        try {
            $result = $this->enrollmentService->enroll(
                $student,
                $request->input('face_image')
            );

            $student->load(['user', 'class']);

            if ($result['success']) {
                return response()->json([
                    'data' => [
                        'student' => new StudentResource($student),
                        'enrollment' => $result,
                    ],
                    'meta' => [
                        'message' => $result['message'],
                    ],
                ], 200);
            }

            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => $result['message'],
                    'details' => ['enrollment' => $result],
                ],
            ], 422);
        } catch (AiServiceException $e) {
            return response()->json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'details' => [
                        'response_body' => $e->getResponseBody(),
                    ],
                ],
            ], $e->getStatusCode());
        }
    }

    /**
     * Admin enroll / update a student's face embedding.
     *
     * POST /api/v1/admin/students/{student}/face-enroll
     */
    public function adminEnroll(AdminEnrollFaceRequest $request, Student $student): JsonResponse
    {
        Gate::authorize('create', FaceEmbedding::class);

        try {
            $result = $this->enrollmentService->enroll(
                $student,
                $request->input('face_image')
            );

            $student->load(['user', 'class']);

            if ($result['success']) {
                return response()->json([
                    'data' => [
                        'student' => new StudentResource($student),
                        'enrollment' => $result,
                    ],
                    'meta' => [
                        'message' => $result['message'],
                    ],
                ], 200);
            }

            return response()->json([
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => $result['message'],
                    'details' => ['enrollment' => $result],
                ],
            ], 422);
        } catch (AiServiceException $e) {
            return response()->json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'details' => [
                        'response_body' => $e->getResponseBody(),
                    ],
                ],
            ], $e->getStatusCode());
        }
    }

    /**
     * Toggle or reset a student's face embedding active status.
     *
     * PATCH /api/v1/admin/students/{student}/face-embedding
     *
     * Body:
     *   { "is_active": true|false }   → set explicit active state
     *   { "action": "toggle" }        → toggle current state (default)
     *   { "action": "reset" }         → reset embedding data (deactivate, clear quality/count/metadata)
     */
    public function toggleEmbedding(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('create', FaceEmbedding::class);

        $request->validate([
            'is_active' => ['nullable', 'boolean'],
            'action' => ['nullable', 'string', 'in:toggle,activate,deactivate,reset'],
        ]);

        $action = $request->input('action', 'toggle');
        $isActive = $request->input('is_active');

        // Resolve the embedding
        $embedding = FaceEmbedding::where('student_id', $student->id)->first();

        if (! $embedding) {
            return response()->json([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'No face embedding found for this student.',
                    'details' => [],
                ],
            ], 404);
        }

        if ($action === 'reset') {
            $result = $this->enrollmentService->reset($student);

            $embedding->refresh();

            return response()->json([
                'data' => new FaceEmbeddingResource($embedding),
                'meta' => [
                    'message' => $result['message'],
                ],
            ]);
        }

        // Determine explicit active state
        if ($isActive !== null) {
            $result = $this->enrollmentService->toggleActive($student, $isActive);
        } elseif ($action === 'activate') {
            $result = $this->enrollmentService->toggleActive($student, true);
        } elseif ($action === 'deactivate') {
            $result = $this->enrollmentService->toggleActive($student, false);
        } else {
            // Default: toggle
            $result = $this->enrollmentService->toggleActive($student);
        }

        $embedding->refresh();

        return response()->json([
            'data' => new FaceEmbeddingResource($embedding),
            'meta' => [
                'message' => $result['message'],
                'face_ready' => $result['face_ready'] ?? null,
            ],
        ]);
    }

    /**
     * Get face enrollment status for the authenticated student.
     *
     * GET /api/v1/student/face/status
     */
    public function status(Request $request): JsonResponse
    {
        $student = $request->user()->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        $status = $this->enrollmentService->getStatus($student->id);

        return response()->json([
            'data' => $status,
            'meta' => [],
        ]);
    }
}
