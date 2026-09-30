<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Class\StoreClassRequest;
use App\Http\Requests\Api\V1\Class\UpdateClassRequest;
use App\Http\Resources\Api\V1\ClassResource;
use App\Models\ClassModel;
use App\Services\ClassService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ClassController extends Controller
{
    public function __construct(
        protected ClassService $classService
    ) {
    }

    /**
     * Display a listing of classes.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', ClassModel::class);

        $query = ClassModel::with(['homeroomTeacher', 'students.user'])
            ->when($request->filled('grade'), function ($q) use ($request) {
                $q->where('grade', $request->input('grade'));
            })
            ->when($request->filled('major'), function ($q) use ($request) {
                $q->where('major', $request->input('major'));
            })
            ->when($request->filled('academic_year'), function ($q) use ($request) {
                $q->where('academic_year', $request->input('academic_year'));
            })
            ->when($request->filled('is_active'), function ($q) use ($request) {
                $q->where('is_active', $request->boolean('is_active'));
            })
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => ClassResource::collection($query)->toArray($request),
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
     * Store a newly created class.
     */
    public function store(StoreClassRequest $request): JsonResponse
    {
        Gate::authorize('create', ClassModel::class);

        $class = $this->classService->create($request->validated());

        return response()->json([
            'data' => new ClassResource($class->load(['homeroomTeacher', 'students.user'])),
            'meta' => [
                'message' => 'Class created successfully.',
            ],
        ], 201);
    }

    /**
     * Display the specified class.
     */
    public function show(ClassModel $class): JsonResponse
    {
        Gate::authorize('view', $class);

        $class->load(['homeroomTeacher', 'students.user', 'students.class']);

        return response()->json([
            'data' => new ClassResource($class),
            'meta' => [],
        ]);
    }

    /**
     * Update the specified class.
     */
    public function update(UpdateClassRequest $request, ClassModel $class): JsonResponse
    {
        Gate::authorize('update', $class);

        $class = $this->classService->update($class, $request->validated());

        return response()->json([
            'data' => new ClassResource($class),
            'meta' => [
                'message' => 'Class updated successfully.',
            ],
        ]);
    }

    /**
     * Remove the specified class (soft delete).
     */
    public function destroy(ClassModel $class): JsonResponse
    {
        Gate::authorize('delete', $class);

        $class->delete();

        return response()->json([
            'data' => null,
            'meta' => [
                'message' => 'Class deleted successfully.',
            ],
        ]);
    }

    /**
     * Display a listing of active classes.
     */
    public function active(): JsonResponse
    {
        $classes = $this->classService->getActiveClasses();

        return response()->json([
            'data' => ClassResource::collection($classes)->toArray(request()),
            'meta' => [
                'count' => $classes->count(),
            ],
        ]);
    }
}