<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\EmailLog;
use App\Services\EmailLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EmailLogController extends Controller
{
    public function __construct(
        protected EmailLogService $emailLogService
    ) {
    }

    /**
     * Get a paginated list of email logs.
     *
     * GET /api/v1/admin/email-logs
     *
     * Query params:
     *   - status (optional): pending, sent, failed, bounced
     *   - type (optional): hadir, terlambat
     *   - date_from (optional): YYYY-MM-DD
     *   - date_to (optional): YYYY-MM-DD
     *   - per_page (optional): int, defaults to 15
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', EmailLog::class);

        $request->validate([
            'status' => ['nullable', 'string', 'in:pending,sent,failed,bounced'],
            'type' => ['nullable', 'string', 'in:recorded,late,failed,daily_summary,weekly_summary,system'],
            'date_from' => ['nullable', 'date_format:Y-m-d'],
            'date_to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = $this->emailLogService->indexLogs($request->only([
            'status',
            'type',
            'date_from',
            'date_to',
            'per_page',
        ]), $request);

        return response()->json($logs);
    }

    /**
     * Get details of a specific email log.
     *
     * GET /api/v1/admin/email-logs/{emailLog}
     */
    public function show(EmailLog $emailLog): JsonResponse
    {
        Gate::authorize('view', $emailLog);

        $log = $this->emailLogService->getDetail($emailLog->id);

        return response()->json([
            'data' => $log,
        ]);
    }

    /**
     * Get email log statistics.
     *
     * GET /api/v1/admin/email-logs/statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', EmailLog::class);

        $stats = $this->emailLogService->getStatistics();

        return response()->json([
            'data' => $stats,
        ]);
    }

    /**
     * Retry a failed email.
     *
     * POST /api/v1/admin/email-logs/{emailLog}/retry
     */
    public function retry(EmailLog $emailLog): JsonResponse
    {
        Gate::authorize('retry', $emailLog);

        try {
            $log = $this->emailLogService->retryFailedEmail($emailLog->id);
        } catch (\LogicException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'data' => $log,
            'message' => 'Email retry job dispatched.',
        ]);
    }
}
