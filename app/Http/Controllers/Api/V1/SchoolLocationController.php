<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\SchoolLocation\StoreSchoolLocationRequest;
use App\Http\Requests\Api\V1\SchoolLocation\UpdateSchoolLocationRequest;
use App\Http\Resources\Api\V1\SchoolLocationResource;
use App\Models\SchoolLocation;
use App\Services\SchoolLocationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class SchoolLocationController extends Controller
{
    public function __construct(
        protected SchoolLocationService $schoolLocationService
    ) {
    }

    /**
     * Display a listing of school locations.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SchoolLocation::class);

        $query = SchoolLocation::query()
            ->when($request->filled('is_active'), function ($q) use ($request) {
                $q->where('is_active', $request->boolean('is_active'));
            })
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => SchoolLocationResource::collection($query)->toArray($request),
            'meta' => [
                'current_page' => $query->currentPage(),
                'last_page' => $query->lastPage(),
                'per_page' => $query->perPage(),
                'total' => $query->total(),
                'from' => $query->firstItem(),
                'to' => $query->lastItem(),
            ],
            'links' => [
                'first' => $query->url(1),
                'last' => $query->url($query->lastPage()),
                'prev' => $query->previousPageUrl(),
                'next' => $query->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Store a newly created school location.
     */
    public function store(StoreSchoolLocationRequest $request): JsonResponse
    {
        Gate::authorize('create', SchoolLocation::class);

        $location = $this->schoolLocationService->create($request->validated());

        return response()->json([
            'data' => new SchoolLocationResource($location),
            'meta' => [
                'message' => 'School location created successfully.',
            ],
        ], 201);
    }

    /**
     * Display the specified school location.
     */
    public function show(SchoolLocation $schoolLocation): JsonResponse
    {
        Gate::authorize('view', $schoolLocation);

        return response()->json([
            'data' => new SchoolLocationResource($schoolLocation),
            'meta' => [],
        ]);
    }

    /**
     * Update the specified school location.
     */
    public function update(UpdateSchoolLocationRequest $request, SchoolLocation $schoolLocation): JsonResponse
    {
        Gate::authorize('update', $schoolLocation);

        $location = $this->schoolLocationService->update($schoolLocation, $request->validated());

        return response()->json([
            'data' => new SchoolLocationResource($location),
            'meta' => [
                'message' => 'School location updated successfully.',
            ],
        ]);
    }

    /**
     * Remove the specified school location (soft delete).
     */
    public function destroy(SchoolLocation $schoolLocation): JsonResponse
    {
        Gate::authorize('delete', $schoolLocation);

        $this->schoolLocationService->delete($schoolLocation);

        return response()->json([
            'data' => null,
            'meta' => [
                'message' => 'School location deleted successfully.',
            ],
        ]);
    }

    /**
     * Get active school locations.
     */
    public function active(): JsonResponse
    {
        Gate::authorize('viewAny', SchoolLocation::class);

        $locations = $this->schoolLocationService->getActiveLocations();

        return response()->json([
            'data' => SchoolLocationResource::collection($locations)->toArray(request()),
            'meta' => [
                'count' => $locations->count(),
            ],
        ]);
    }

    /**
     * Get the default school location.
     */
    public function default(): JsonResponse
    {
        Gate::authorize('viewAny', SchoolLocation::class);

        $location = $this->schoolLocationService->getDefaultLocation();

        return response()->json([
            'data' => $location ? new SchoolLocationResource($location) : null,
            'meta' => [],
        ]);
    }

    /**
     * Toggle school location active status.
     */
    public function toggleActive(SchoolLocation $schoolLocation): JsonResponse
    {
        Gate::authorize('update', $schoolLocation);

        $location = $this->schoolLocationService->toggleActive($schoolLocation);

        return response()->json([
            'data' => new SchoolLocationResource($location),
            'meta' => [
                'message' => $location->is_active ? 'School location activated.' : 'School location deactivated.',
            ],
        ]);
    }

    /**
     * Set school location as default.
     */
    public function setDefault(SchoolLocation $schoolLocation): JsonResponse
    {
        Gate::authorize('update', $schoolLocation);

        $location = $this->schoolLocationService->setAsDefault($schoolLocation);

        return response()->json([
            'data' => new SchoolLocationResource($location),
            'meta' => [
                'message' => 'School location set as default.',
            ],
        ]);
    }
}