<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AiServiceClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HealthController extends Controller
{
    public function __construct(
        protected AiServiceClient $aiClient
    ) {
    }

    /**
     * Check system health status.
     */
    public function index(Request $request): JsonResponse
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'ai_service' => $this->checkAiService(),
            'queue' => $this->checkQueue(),
        ];

        $overallStatus = collect($checks)->every(fn ($v) => $v['status'] === 'ok')
            ? 'healthy'
            : 'degraded';

        return response()->json([
            'data' => [
                'status' => $overallStatus,
                'timestamp' => now()->toIso8601String(),
                'version' => config('app.version', '1.0.0'),
                'environment' => config('app.env'),
                'checks' => $checks,
            ],
            'meta' => [],
        ], $overallStatus === 'healthy' ? 200 : 503);
    }

    /**
     * Check database connectivity.
     */
    protected function checkDatabase(): array
    {
        try {
            \DB::connection()->getPdo();
            return ['status' => 'ok', 'message' => 'Database connection active.'];
        } catch (\Throwable $e) {
            return ['status' => 'error', 'message' => 'Database connection failed: ' . $e->getMessage()];
        }
    }

    /**
     * Check AI service health.
     */
    protected function checkAiService(): array
    {
        $result = $this->aiClient->healthCheck();

        if ($result['status'] === 'healthy') {
            return ['status' => 'ok', 'message' => 'AI service is healthy.', 'details' => $result];
        }

        return ['status' => 'error', 'message' => 'AI service is unreachable.', 'details' => $result];
    }

    /**
     * Check queue status.
     */
    protected function checkQueue(): array
    {
        $pending = \DB::table('jobs')
            ->where('queue', 'default')
            ->count();

        return [
            'status' => 'ok',
            'message' => 'Queue is operational.',
            'details' => [
                'pending_jobs' => $pending,
            ],
        ];
    }
}