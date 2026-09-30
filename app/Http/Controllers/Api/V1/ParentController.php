<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Parent\StoreParentRequest;
use App\Http\Requests\Api\V1\Parent\UpdateParentRequest;
use App\Http\Resources\Api\V1\ParentResource;
use App\Models\Student;
use App\Models\StudentParent;
use App\Services\ParentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ParentController extends Controller
{
    public function __construct(
        protected ParentService $parentService
    ) {
    }

    /**
     * Display a listing of parents.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', StudentParent::class);

        $query = StudentParent::with('students.user')
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(function ($qr) use ($search) {
                    $qr->where('name', 'like', "%{$search}%")
                       ->orWhere('email', 'like', "%{$search}%")
                       ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('relationship'), function ($q) use ($request) {
                $q->where('relationship', $request->input('relationship'));
            })
            ->when($request->filled('is_primary'), function ($q) use ($request) {
                $q->where('is_primary', $request->boolean('is_primary'));
            })
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return response()->json([
            'data' => ParentResource::collection($query)->toArray($request),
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
     * Store a newly created parent.
     */
    public function store(StoreParentRequest $request): JsonResponse
    {
        Gate::authorize('create', StudentParent::class);

        $parent = $this->parentService->create($request->validated());

        return response()->json([
            'data' => new ParentResource($parent->load('students.user')),
            'meta' => [
                'message' => 'Parent created successfully.',
            ],
        ], 201);
    }

    /**
     * Display the specified parent.
     */
    public function show(StudentParent $parent): JsonResponse
    {
        Gate::authorize('view', $parent);

        $parent->load('students.user', 'students.class');

        return response()->json([
            'data' => new ParentResource($parent),
            'meta' => [],
        ]);
    }

    /**
     * Update the specified parent.
     */
    public function update(UpdateParentRequest $request, StudentParent $parent): JsonResponse
    {
        Gate::authorize('update', $parent);

        $parent = $this->parentService->update($parent, $request->validated());

        return response()->json([
            'data' => new ParentResource($parent),
            'meta' => [
                'message' => 'Parent updated successfully.',
            ],
        ]);
    }

    /**
     * Remove the specified parent (soft delete).
     */
    public function destroy(StudentParent $parent): JsonResponse
    {
        Gate::authorize('delete', $parent);

        $parent->delete();

        return response()->json([
            'data' => null,
            'meta' => [
                'message' => 'Parent deleted successfully.',
            ],
        ]);
    }

    /**
     * Link a student to a parent.
     */
    public function linkStudent(Request $request, StudentParent $parent): JsonResponse
    {
        Gate::authorize('linkStudent', $parent);

        $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
        ]);

        $student = Student::with(['user', 'class', 'parent'])->findOrFail($request->input('student_id'));
        $student = $this->parentService->linkStudent($parent, $student);

        return response()->json([
            'data' => new ParentResource($parent->load('students.user')),
            'meta' => [
                'message' => 'Student linked to parent successfully.',
            ],
        ]);
    }

    /**
     * Unlink a student from a parent.
     */
    public function unlinkStudent(StudentParent $parent, Student $student): JsonResponse
    {
        Gate::authorize('unlinkStudent', $parent);

        if ($student->parent_id !== $parent->id) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'Student is not linked to this parent.',
                    'details' => [],
                ],
            ], 400);
        }

        $student = $this->parentService->unlinkStudent($student);

        return response()->json([
            'data' => new ParentResource($parent->load('students.user')),
            'meta' => [
                'message' => 'Student unlinked from parent successfully.',
            ],
        ]);
    }
}