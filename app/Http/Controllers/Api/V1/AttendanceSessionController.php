<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\AttendanceSession\StoreAttendanceSessionRequest;
use App\Http\Requests\Api\V1\AttendanceSession\UpdateAttendanceSessionRequest;
use App\Http\Resources\Api\V1\AttendanceSessionResource;
use App\Models\AttendanceSession;
use App\Services\AttendanceSessionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class AttendanceSessionController extends Controller
{
    public function __construct(
        protected AttendanceSessionService $sessionService
    ) {
    }

    /**
     * Display a listing of attendance sessions.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceSession::class);

        $query = AttendanceSession::with(['class', 'classes'])
            ->when($request->filled('type'), function ($q) use ($request) {
                $q->where('type', $request->input('type'));
            })
            ->when($request->filled('is_active'), function ($q) use ($request) {
                $q->where('is_active', $request->boolean('is_active'));
            })
            ->when($request->filled('class_id'), function ($q) use ($request) {
                $q->where('class_id', $request->input('class_id'));
            })
            ->latest()
            ->get();

        return response()->json([
            'data' => AttendanceSessionResource::collection($query)->toArray($request),
            'meta' => [],
        ]);
    }

    /**
     * Store a newly created attendance session.
     */
    public function store(StoreAttendanceSessionRequest $request): JsonResponse
    {
        Gate::authorize('create', AttendanceSession::class);

        $session = $this->sessionService->create($request->validated());

        return response()->json([
            'data' => new AttendanceSessionResource($session->load('class', 'classes')),
            'meta' => [
                'message' => 'Attendance session created successfully.',
            ],
        ], 201);
    }

    /**
     * Display the specified attendance session.
     */
    public function show(AttendanceSession $session): JsonResponse
    {
        Gate::authorize('view', $session);

        $session->load(['class', 'classes', 'attendanceRecords.student.user', 'attendanceQueues.student.user']);

        return response()->json([
            'data' => new AttendanceSessionResource($session),
            'meta' => [],
        ]);
    }

    /**
     * Update the specified attendance session.
     */
    public function update(UpdateAttendanceSessionRequest $request, AttendanceSession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        $session = $this->sessionService->update($session, $request->validated());

        return response()->json([
            'data' => new AttendanceSessionResource($session),
            'meta' => [
                'message' => 'Attendance session updated successfully.',
            ],
        ]);
    }

    /**
     * Remove the specified attendance session (soft delete).
     */
    public function destroy(AttendanceSession $session): JsonResponse
    {
        Gate::authorize('delete', $session);

        $session->delete();

        return response()->json([
            'data' => null,
            'meta' => [
                'message' => 'Attendance session deleted successfully.',
            ],
        ]);
    }

    /**
     * Get active sessions for a class.
     */
    public function activeForClass(Request $request): JsonResponse
    {
        $classId = $request->input('class_id');
        $sessions = $this->sessionService->getActiveForClass($classId);

        return response()->json([
            'data' => AttendanceSessionResource::collection($sessions->load('classes'))->toArray($request),
            'meta' => [
                'count' => $sessions->count(),
            ],
        ]);
    }

    /**
     * Get currently active session.
     */
    public function activeNow(Request $request): JsonResponse
    {
        $classId = $request->input('class_id');
        $checkIn = $this->sessionService->getActiveCheckIn($classId);
        $checkOut = $this->sessionService->getActiveCheckOut($classId);

        return response()->json([
            'data' => [
                'check_in' => $checkIn ? new AttendanceSessionResource($checkIn->load('classes')) : null,
                'check_out' => $checkOut ? new AttendanceSessionResource($checkOut->load('classes')) : null,
            ],
            'meta' => [],
        ]);
    }

    /**
     * Toggle attendance session active status.
     */
    public function activate(AttendanceSession $session): JsonResponse
    {
        Gate::authorize('update', $session);

        $session = $this->sessionService->toggleActive($session);

        return response()->json([
            'data' => new AttendanceSessionResource($session->load('classes')),
            'meta' => [
                'message' => $session->is_active ? 'Attendance session activated.' : 'Attendance session deactivated.',
            ],
        ]);
    }
}