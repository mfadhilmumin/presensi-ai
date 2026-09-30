<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AttendanceQueueResource;
use App\Http\Resources\Api\V1\AttendanceRecordResource;
use App\Models\AttendanceQueue;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Services\AttendanceMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceMonitoringController extends Controller
{
    public function __construct(
        protected AttendanceMonitoringService $monitoringService
    ) {
    }

    /**
     * Get today's attendance records.
     *
     * GET /api/v1/admin/monitoring/today
     */
    public function today(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceSession::class);

        $records = $this->monitoringService->getTodayAttendance(null, $request);

        return response()->json([
            'data' => $records['data'],
            'meta' => [
                'summary' => $this->monitoringService->getTodayAttendanceStats(null),
            ],
        ]);
    }

    /**
     * Get today's attendance records for a specific class.
     *
     * GET /api/v1/admin/monitoring/today/{class}
     */
    public function todayByClass(Request $request, ClassModel $class): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceSession::class);

        $records = $this->monitoringService->getTodayAttendance($class->id, $request);

        return response()->json([
            'data' => $records['data'],
            'meta' => [
                'class' => [
                    'id' => $class->id,
                    'name' => $class->name,
                    'grade' => $class->grade,
                ],
                'summary' => $this->monitoringService->getTodayAttendanceStats($class->id),
            ],
        ]);
    }

    /**
     * Get queue processing statistics.
     *
     * GET /api/v1/admin/monitoring/queues/stats
     */
    public function queueStats(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceQueue::class);

        $stats = $this->monitoringService->getQueueStats();

        return response()->json([
            'data' => $stats,
            'meta' => [],
        ]);
    }

    /**
     * Get list of pending queues.
     *
     * GET /api/v1/admin/monitoring/queues/pending
     */
    public function pendingQueues(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceQueue::class);

        $queues = $this->monitoringService->getPendingQueues($request);

        return response()->json([
            'data' => $queues['data'],
            'meta' => [
                'count' => $queues['meta']['count'] ?? 0,
            ],
        ]);
    }

    /**
     * Get list of failed queues.
     *
     * GET /api/v1/admin/monitoring/queues/failed
     */
    public function failedQueues(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceQueue::class);

        $queues = $this->monitoringService->getFailedQueues($request);

        return response()->json([
            'data' => $queues['data'],
            'meta' => [
                'count' => $queues['meta']['count'] ?? 0,
            ],
        ]);
    }

    /**
     * Retry a failed queue entry.
     *
     * POST /api/v1/admin/monitoring/queues/{queue}/retry
     */
    public function retryQueue(Request $request, AttendanceQueue $queue): JsonResponse
    {
        Gate::authorize('retry', $queue);

        $result = $this->monitoringService->retryQueue($queue);

        return response()->json([
            'data' => $result['success'] ? $result['queue'] : null,
            'meta' => [
                'message' => $result['message'],
                'success' => $result['success'],
            ],
        ], $result['success'] ? 200 : 422);
    }
}
