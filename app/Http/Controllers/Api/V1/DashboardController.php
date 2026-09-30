<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DashboardResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {
    }

    /**
     * Get admin dashboard statistics.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', \App\Models\AttendanceSession::class);

        $data = $this->dashboardService->getAdminDashboard();

        return response()->json([
            'data' => new DashboardResource($data),
            'meta' => [],
        ]);
    }

    /**
     * Get recent attendance activity.
     */
    public function recentActivity(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', \App\Models\AttendanceSession::class);

        $limit = (int) $request->query('limit', 10);
        $limit = max(1, min($limit, 50));

        $activity = $this->dashboardService->getRecentActivity($limit);

        return response()->json([
            'data' => $activity,
            'meta' => [
                'limit' => $limit,
                'count' => count($activity),
            ],
        ]);
    }
}