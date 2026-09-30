<?php

namespace App\Services;

use App\Jobs\ProcessAttendanceQueueJob;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Http\Resources\Api\V1\AttendanceQueueResource;
use App\Http\Resources\Api\V1\AttendanceRecordResource;
use App\Http\Resources\Api\V1\CollectionResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AttendanceMonitoringService
{
    /**
     * Resolve a collection of models through a resource class into arrays.
     *
     * Wraps each model in its Resource instance and calls resolve($request)
     * to ensure proper serialization through resourceArray() — not raw model attributes.
     */
    protected function resolveCollection(\Illuminate\Support\Collection $models, string $resourceClass, Request $request): array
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
     * Get today's attendance records, optionally filtered by class.
     */
    public function getTodayAttendance(?int $classId = null, ?Request $request = null): array
    {
        $today = now()->toDateString();
        $req = $request ?? request();

        $query = AttendanceRecord::whereDate('attendance_date', $today)
            ->with(['student.user', 'session', 'schoolLocation']);

        if ($classId) {
            $query->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        $records = $query->latest('check_in_at')->get();

        return $this->resolveCollection($records, AttendanceRecordResource::class, $req);
    }

    /**
     * Get summary statistics for today's attendance, optionally filtered by class.
     */
    public function getTodayAttendanceStats(?int $classId = null): array
    {
        $today = now()->toDateString();

        $query = AttendanceRecord::whereDate('attendance_date', $today);

        if ($classId) {
            $query->whereHas('student', function ($q) use ($classId) {
                $q->where('class_id', $classId);
            });
        }

        $records = $query->get();

        return [
            'date' => $today,
            'total' => $records->count(),
            'present' => $records->where('status', 'present')->count(),
            'late' => $records->where('status', 'late')->count(),
            'absent' => $records->where('status', 'absent')->count(),
            'sick' => $records->where('status', 'sick')->count(),
            'permission' => $records->where('status', 'permission')->count(),
            'provisional' => $records->where('status', 'provisional')->count(),
            'attendance_rate' => $records->count() > 0
                ? round(($records->whereIn('status', ['present', 'late'])->count() / $records->count()) * 100, 2)
                : 0,
            'class_filter' => $classId,
        ];
    }

    /**
     * Get queue processing statistics.
     */
    public function getQueueStats(): array
    {
        return [
            'waiting' => AttendanceQueue::pending()->count(),
            'processing' => AttendanceQueue::processing()->count(),
            'success' => AttendanceQueue::where('status', 'processed')->count(),
            'failed' => AttendanceQueue::failed()->count(),
            'total' => AttendanceQueue::count(),
        ];
    }

    /**
     * Get list of pending queues with their details (no biometric data).
     *
     * @param  \Illuminate\Http\Request|null  $request  supports optional class_id filter.
     */
    public function getPendingQueues(?Request $request = null): array
    {
        $req = $request ?? request();

        $queues = AttendanceQueue::pending()
            ->with(['student.user', 'session'])
            ->when($req->filled('class_id'), function ($q) use ($req) {
                $q->whereHas('student', function ($sq) use ($req) {
                    $sq->where('class_id', $req->input('class_id'));
                });
            })
            ->latest()
            ->get();

        return $this->resolveCollection($queues, AttendanceQueueResource::class, $req);
    }

    /**
     * Get list of failed queues with their details (no biometric data).
     *
     * @param  \Illuminate\Http\Request|null  $request  supports optional class_id filter.
     */
    public function getFailedQueues(?Request $request = null): array
    {
        $req = $request ?? request();

        $queues = AttendanceQueue::failed()
            ->with(['student.user', 'session'])
            ->when($req->filled('class_id'), function ($q) use ($req) {
                $q->whereHas('student', function ($sq) use ($req) {
                    $sq->where('class_id', $req->input('class_id'));
                });
            })
            ->latest()
            ->get();

        return $this->resolveCollection($queues, AttendanceQueueResource::class, $req);
    }

    /**
     * Retry a failed queue entry.
     *
     * Resets the queue status to 'pending', clears the error message,
     * and dispatches a new ProcessAttendanceQueueJob.
     */
    public function retryQueue(AttendanceQueue $queue): array
    {
        // Only retryable if the queue is in failed or pending state
        if (! in_array($queue->status, ['failed', 'pending'])) {
            return [
                'success' => false,
                'message' => 'Queue entry is not in a retryable state.',
                'queue' => new AttendanceQueueResource($queue->fresh()),
            ];
        }

        // Check if biometric data has been purged (stripped on final failure)
        $payload = $queue->payload ?? [];
        if (! isset($payload['face_image_base64']) && ! isset($payload['face_image'])) {
            return [
                'success' => false,
                'message' => 'Cannot retry queue. Biometric data has been purged from payload.',
                'queue' => new AttendanceQueueResource($queue->fresh()),
            ];
        }

        // Reset queue for retry
        $queue->update([
            'status' => 'pending',
            'error_message' => null,
            'attempts' => 0,
        ]);

        Log::info('AttendanceMonitoringService: queue retry initiated', [
            'queue_id' => $queue->id,
            'student_id' => $queue->student_id,
            'admin_id' => optional(auth()->user())->id,
        ]);

        // Dispatch the processing job
        ProcessAttendanceQueueJob::dispatch($queue->fresh());

        return [
            'success' => true,
            'message' => 'Queue entry has been queued for retry.',
            'queue' => new AttendanceQueueResource($queue->fresh()),
        ];
    }
}
