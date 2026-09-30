<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Exceptions\AiServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\LogoutRequest;
use App\Http\Requests\Api\V1\Auth\RegisterStudentRequest;
use App\Http\Resources\Api\V1\StudentResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Services\FaceEnrollmentService;
use App\Services\StudentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\Student;

class AuthController extends Controller
{
    public function __construct(
        protected StudentService $studentService,
        protected FaceEnrollmentService $faceEnrollmentService
    ) {
    }

    public function register(RegisterStudentRequest $request): JsonResponse
    {
        try {
            [$student, $faceResult] = DB::transaction(function () use ($request) {
                $student = $this->studentService->register($request->validated());

                $faceResult = $this->faceEnrollmentService->enroll(
                    $student,
                    $request->input('face_image')
                );

                if (! $faceResult['success']) {
                    throw new ApiException(
                        $faceResult['message'],
                        'VALIDATION_ERROR',
                        422,
                        ['enrollment' => $faceResult]
                    );
                }

                return [$student, $faceResult];
            });
        } catch (AiServiceException $e) {
            Log::error('Student registration failed during AI face enrollment', [
                'exception' => $e,
                'code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'response_body' => $e->getResponseBody(),
            ]);

            return response()->json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'details' => [
                        'response_body' => $e->getResponseBody(),
                    ],
                ],
            ], $e->getStatusCode());
        } catch (ApiException $e) {
            return response()->json([
                'error' => [
                    'code' => $e->getErrorCode(),
                    'message' => $e->getMessage(),
                    'details' => $e->getDetails(),
                ],
            ], $e->getStatusCode());
        }

        $student->load(['user', 'class', 'parent', 'faceEmbedding']);

        return response()->json([
            'data' => [
                'student' => new StudentResource($student),
                'face_enrollment' => $faceResult,
            ],
            'meta' => [
                'message' => 'Student registration completed successfully.',
            ],
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $identifier = $request->input('identifier');
        $password = $request->input('password');
        $deviceName = $request->input('device_name', 'api-token');

        $user = User::where('email', $identifier)->first();

        if (! $user) {
            $student = Student::where('nis', $identifier)->first();
            if ($student) {
                $user = $student->user;
            }
        }

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new ApiException(
                'Invalid credentials.',
                'INVALID_CREDENTIALS',
                401
            );
        }

        $user->load(['student.class', 'student.attendanceRecords' => function ($q) {
            $q->latest('attendance_date')->limit(365);
        }]);
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    public function logout(LogoutRequest $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load(['student.class', 'student.attendanceRecords' => function ($q) {
            $q->latest('attendance_date')->limit(365);
        }]);

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }
}