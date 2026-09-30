<?php

namespace Tests\Feature\Api\V1\Student;

use App\Jobs\ProcessAttendanceQueueJob;
use App\Models\AttendanceQueue;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class StudentAttendanceRequestTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
    protected AttendanceSession $activeSession;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->class = ClassModel::create([
            'name' => 'Kelas 10 IPA 1',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'Student User',
            'email' => 'student@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'class_id' => $this->class->id,
            'nis' => '24010001',
            'nisn' => '240100010001',
            'status' => 'active',
        ]);

        $this->activeSession = AttendanceSession::create([
            'name' => 'Morning Attendance',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);
    }

    protected function studentToken(): string
    {
        return $this->studentUser->createToken('test-token')->plainTextToken;
    }

    protected function validPayload(): array
    {
        return [
            'attendance_session_id' => $this->activeSession->id,
            'face_image' => base64_encode(random_bytes(512)),
        ];
    }

    public function test_student_submit_attendance_request_success(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id', 'student_id', 'session_id', 'attendance_date',
                    'status', 'attempts', 'max_attempts',
                    'created_at',
                    'student' => ['id', 'nis', 'name'],
                    'session' => ['id', 'name', 'type'],
                ],
                'meta' => ['message'],
            ])
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.student.id', $this->student->id)
            ->assertJsonPath('data.session.id', $this->activeSession->id)
            ->assertJsonPath('meta.message', 'Attendance request submitted successfully.');

        // Verify queue entry created in database
        $this->assertDatabaseHas('attendance_queue', [
            'student_id' => $this->student->id,
            'session_id' => $this->activeSession->id,
            'status' => 'pending',
        ]);

        // Verify payload contains face image
        $queue = AttendanceQueue::where('student_id', $this->student->id)
            ->where('session_id', $this->activeSession->id)
            ->first();
        $this->assertNotNull($queue);
        $this->assertArrayHasKey('face_image_base64', $queue->payload);
        $this->assertNotEmpty($queue->payload['face_image_base64']);

        // Verify the AI processing job was dispatched
        Queue::assertPushed(ProcessAttendanceQueueJob::class, function ($job) use ($queue) {
            return $job->attendanceQueue->id === $queue->id;
        });
    }

    public function test_student_submit_attendance_request_with_embedding_dispatches_job(): void
    {
        FaceEmbedding::create([
            'student_id' => $this->student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.85,
            'enrollment_count' => 1,
            'is_active' => true,
            'enrolled_at' => now(),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', $this->validPayload());

        $response->assertStatus(201);

        $queue = AttendanceQueue::where('student_id', $this->student->id)->first();
        $this->assertNotNull($queue);
        $this->assertArrayHasKey('reference_embedding', $queue->payload);
        $this->assertArrayHasKey('embedding_dimension', $queue->payload);
        $this->assertEquals(512, $queue->payload['embedding_dimension']);

        Queue::assertPushed(ProcessAttendanceQueueJob::class, function ($job) use ($queue) {
            return $job->attendanceQueue->id === $queue->id;
        });
    }

    public function test_student_without_active_session_rejected(): void
    {
        // Create session that is not active
        $inactiveSession = AttendanceSession::create([
            'name' => 'Inactive Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => false,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', [
            'attendance_session_id' => $inactiveSession->id,
            'face_image' => base64_encode(random_bytes(512)),
        ]);

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonPath('error.message', 'Active attendance session not found.');

        // No queue entry should be created
        $this->assertDatabaseMissing('attendance_queue', [
            'session_id' => $inactiveSession->id,
        ]);
    }

    public function test_student_invalid_session_rejected(): void
    {
        // Session exists but is outside time window
        $expiredSession = AttendanceSession::create([
            'name' => 'Expired Session',
            'start_time' => '00:00:00',
            'end_time' => '01:00:00',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        // Use global session that doesn't match time
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', [
            'attendance_session_id' => $expiredSession->id,
            'face_image' => base64_encode(random_bytes(512)),
        ]);

        // Should reject because session is not within time window
        if (! $expiredSession->isWithinSession()) {
            $response->assertStatus(400)
                ->assertJsonPath('error.code', 'BAD_REQUEST')
                ->assertJsonPath('error.message', 'Attendance session is not currently active.');
        }
    }

    public function test_student_session_class_mismatch_rejected(): void
    {
        $otherClass = ClassModel::create([
            'name' => 'Kelas 11 IPS 1',
            'grade' => 11,
            'major' => 'IPS',
            'academic_year' => '2024/2025',
            'capacity' => 25,
            'is_active' => true,
        ]);

        $otherSession = AttendanceSession::create([
            'name' => 'Other Class Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $otherClass->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', [
            'attendance_session_id' => $otherSession->id,
            'face_image' => base64_encode(random_bytes(512)),
        ]);

        $response->assertStatus(403)
            ->assertJsonPath('error.code', 'FORBIDDEN')
            ->assertJsonPath('error.message', 'Student does not belong to this session class.');

        $this->assertDatabaseMissing('attendance_queue', [
            'session_id' => $otherSession->id,
        ]);
    }

    public function test_missing_face_image_rejected(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', [
            'attendance_session_id' => $this->activeSession->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.face_image.0', 'Face image is required.');

        $this->assertDatabaseMissing('attendance_queue', [
            'student_id' => $this->student->id,
            'session_id' => $this->activeSession->id,
        ]);
    }

    public function test_missing_session_id_rejected(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/attendance', [
            'face_image' => base64_encode(random_bytes(512)),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_unauthenticated_request_rejected(): void
    {
        $response = $this->postJson('/api/v1/student/attendance', [
            'attendance_session_id' => $this->activeSession->id,
            'face_image' => base64_encode(random_bytes(512)),
        ]);

        $response->assertStatus(401);
    }

    public function test_non_student_user_rejected(): void
    {
        $adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminUser->createToken('test-token')->plainTextToken,
        ])->postJson('/api/v1/student/attendance', $this->validPayload());

        $response->assertStatus(403);
    }

    public function test_student_without_student_record_rejected(): void
    {
        $noRecordUser = User::create([
            'name' => 'No Record User',
            'email' => 'norecord@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $noRecordUser->createToken('test-token')->plainTextToken,
        ])->postJson('/api/v1/student/attendance', $this->validPayload());

        $response->assertStatus(400)
            ->assertJsonPath('error.message', 'User is not associated with a student record.');
    }
}
