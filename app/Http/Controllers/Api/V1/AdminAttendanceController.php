<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Admin\AttendanceAdminResource;
use App\Models\AttendanceRecord;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AdminAttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Display admin attendance list.
     *
     * Supports optional query filters:
     *   - date:    filter by attendance date (Y-m-d).
     *   - class_id: filter by the student's class.
     *   - status:  filter by attendance status
     *              (present, late, absent, sick, permission, provisional).
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', AttendanceRecord::class);

        $filters = $request->validate([
            'date' => 'nullable|date',
            'class_id' => 'nullable|exists:classes,id',
            'status' => 'nullable|in:present,late,absent,sick,permission,provisional',
        ]);

        $records = $this->attendanceService->getAdminAttendance($filters);

        $data = $records->map(function (AttendanceRecord $record) use ($request) {
            return (new AttendanceAdminResource($record))->resolve($request);
        })->values()->all();

        return response()->json([
            'data' => $data,
        ]);
    }
}
