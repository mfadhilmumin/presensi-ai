<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Student\StoreStudentRequest;
use App\Http\Requests\Api\V1\Student\UpdateProfileRequest;
use App\Http\Requests\Api\V1\Student\UpdateStudentRequest;
use App\Http\Requests\Api\V1\Student\ValidateLocationRequest;
use App\Http\Resources\Api\V1\StudentResource;
use App\Models\SchoolLocation;
use App\Models\Student;
use App\Services\FaceRegistrationService;
use App\Services\StudentService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class StudentController extends Controller
{
    public function __construct(
        protected StudentService $studentService,
        protected FaceRegistrationService $faceService
    ) {
    }

    /**
     * Display a listing of students.
     */
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Student::class);

        $query = Student::with(['user', 'class', 'parent', 'faceEmbedding'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->input('search');
                $q->where(function ($qr) use ($search) {
                    $qr->where('nis', 'like', "%{$search}%")
                       ->orWhere('nisn', 'like', "%{$search}%")
                       ->orWhereHas('user', function ($uq) use ($search) {
                           $uq->where('name', 'like', "%{$search}%");
                       });
                });
            })
            ->when($request->filled('class_id'), function ($q) use ($request) {
                $q->where('class_id', $request->input('class_id'));
            })
            ->when($request->filled('status'), function ($q) use ($request) {
                $q->where('status', $request->input('status'));
            })
            ->when($request->filled('gender'), function ($q) use ($request) {
                $q->where('gender', $request->input('gender'));
            })
             ->latest()
            ->paginate((int) $request->input('per_page', 15));

        $items = $query->getCollection()->map(function (Student $student) use ($request) {
            return (new StudentResource($student))->resolve($request);
        })->values()->all();

        return response()->json([
            'data' => $items,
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
     * Store a newly created student.
     */
    public function store(StoreStudentRequest $request): JsonResponse
    {
        Gate::authorize('create', Student::class);

        $student = $this->studentService->register($request->validated());

        return response()->json([
            'data' => new StudentResource($student->load(['user', 'class', 'parent', 'faceEmbedding'])),
            'meta' => [
                'message' => 'Student registered successfully.',
            ],
        ], 201);
    }

    /**
     * Display the specified student.
     */
    public function show(Student $student): JsonResponse
    {
        Gate::authorize('view', $student);

        $student->load(['user', 'class', 'parent', 'faceEmbedding']);

        return response()->json([
            'data' => new StudentResource($student),
            'meta' => [],
        ]);
    }

    /**
     * Update the specified student.
     */
    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        Gate::authorize('update', $student);

        $student = $this->studentService->update($student, $request->validated());

        return response()->json([
            'data' => new StudentResource($student->load(['user', 'class', 'parent', 'faceEmbedding'])),
            'meta' => [
                'message' => 'Student updated successfully.',
            ],
        ]);
    }

    /**
     * Remove the specified student (soft delete).
     */
    public function destroy(Student $student): JsonResponse
    {
        Gate::authorize('delete', $student);

        $student->delete();

        return response()->json([
            'data' => null,
            'meta' => [
                'message' => 'Student deleted successfully.',
            ],
        ]);
    }

    /**
     * Update student status.
     */
    public function updateStatus(Request $request, Student $student): JsonResponse
    {
        Gate::authorize('update', $student);

        $request->validate([
            'status' => ['required', 'in:active,inactive,graduated,transferred'],
        ]);

        $student = $this->studentService->updateStatus($student, $request->input('status'));

        return response()->json([
            'data' => new StudentResource($student->load(['user', 'class', 'parent', 'faceEmbedding'])),
            'meta' => [
                'message' => 'Student status updated successfully.',
            ],
        ]);
    }

    /**
     * Get face registration status for a student.
     */
    public function faceStatus(Request $request, ?Student $student = null): JsonResponse
    {
        if (! $student) {
            $student = $request->user()->student;
        }

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        Gate::authorize('viewFaceStatus', $student);

        $status = $this->faceService->getStatus($student->id);

        return response()->json([
            'data' => $status,
            'meta' => [],
        ]);
    }

    /**
     * Get authenticated student's profile.
     */
    public function profile(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->load('student.user', 'student.class', 'student.parent', 'student.faceEmbedding')->student;

        Gate::authorize('view', $student);

        return response()->json([
            'data' => new StudentResource($student),
            'meta' => [],
        ]);
    }

    /**
     * Update authenticated student's profile.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        Gate::authorize('update', $student);

        $data = $request->validated();

        if (isset($data['name'])) {
            $student->user->update(['name' => $data['name']]);
        }

        $student->update(\Illuminate\Support\Arr::only($data, ['phone', 'address']));

        return response()->json([
            'data' => new StudentResource($student->load(['user', 'class', 'parent', 'faceEmbedding'])),
            'meta' => [
                'message' => 'Profile updated successfully.',
            ],
        ]);
    }

    /**
     * Validate student location against school radius.
     */
    public function validateLocation(ValidateLocationRequest $request): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json([
                'error' => [
                    'code' => 'BAD_REQUEST',
                    'message' => 'User is not associated with a student record.',
                    'details' => [],
                ],
            ], 400);
        }

        $data = $request->validated();
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        $schoolLocation = SchoolLocation::active()->default()->first();

        if (! $schoolLocation) {
            return response()->json([
                'valid' => false,
                'message' => 'School location not configured.',
            ], 400);
        }

        $isValid = $schoolLocation->isWithinRadius($latitude, $longitude);

        if ($isValid) {
            return response()->json([
                'valid' => true,
                'message' => 'Location verified',
            ]);
        }

        return response()->json([
            'valid' => false,
            'message' => 'Student is outside school area',
        ], 403);
    }
}