<?php

namespace App\Services;

use App\Http\Resources\Api\V1\EmailLogResource;
use App\Jobs\SendAttendanceEmailJob;
use App\Models\EmailLog;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class EmailLogService
{
    /**
     * Resolve a collection of models through a resource class into arrays.
     *
     * Wraps each model in its Resource instance and calls resolve($request)
     * to ensure proper serialization through resourceArray() — not raw model attributes.
     */
    protected function resolveCollection(Collection $models, string $resourceClass, Request $request): array
    {
        $data = $models->map(function ($model) use ($resourceClass, $request) {
            return (new $resourceClass($model))->resolve($request);
        })->values()->all();

        return [
            'data' => $data,
            'meta' => [
                'count' => count($data),
            ],
        ];
    }

    /**
     * Return a paginated, filtered list of email logs.
     */
    public function indexLogs(array $filters, ?Request $request = null): array
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $req = $request ?? request();

        $query = EmailLog::query()
            ->with(['student', 'parent'])
            ->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['type'])) {
            $query->byType($filters['type']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        /** @var \Illuminate\Pagination\LengthAwarePaginator $paginated */
        $paginated = $query->paginate($perPage);

        $resolved = $this->resolveCollection(
            $paginated->getCollection(),
            EmailLogResource::class,
            $req
        );

        return [
            'data' => $resolved['data'],
            'meta' => array_merge($resolved['meta'], [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'from' => $paginated->firstItem(),
                'to' => $paginated->lastItem(),
            ]),
            'links' => [
                'first' => $paginated->url(1),
                'last' => $paginated->url($paginated->lastPage()),
                'prev' => $paginated->previousPageUrl(),
                'next' => $paginated->nextPageUrl(),
            ],
        ];
    }

    /**
     * Return a single email log by ID.
     */
    public function getDetail(int $id): EmailLogResource
    {
        $log = EmailLog::with(['student', 'parent'])
            ->findOrFail($id);

        return new EmailLogResource($log);
    }

    /**
     * Return aggregated statistics about email logs.
     */
    public function getStatistics(): array
    {
        return [
            'total' => EmailLog::count(),
            'sent' => EmailLog::sent()->count(),
            'pending' => EmailLog::pending()->count(),
            'failed' => EmailLog::failed()->count(),
            'by_type' => [
                'recorded' => EmailLog::byType('recorded')->count(),
                'late' => EmailLog::byType('late')->count(),
                'daily_summary' => EmailLog::byType('daily_summary')->count(),
                'weekly_summary' => EmailLog::byType('weekly_summary')->count(),
                'system' => EmailLog::byType('system')->count(),
            ],
        ];
    }

    /**
     * Retry a failed email by re-dispatching the send job.
     */
    public function retryFailedEmail(int $id): EmailLogResource
    {
        $log = EmailLog::findOrFail($id);

        // Only retry if the log was previously failed or bounced
        if (! in_array($log->status, ['failed', 'bounced'])) {
            throw new \LogicException('Only failed emails can be retried.');
        }

        $log->update(['status' => 'pending']);

        SendAttendanceEmailJob::dispatch($log);

        return new EmailLogResource($log);
    }
}
