<?php

namespace Tests\Feature\Api\V1;

use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\User;
use App\Services\AiServiceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AttendanceMonitoringTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $studentUser;
    protected Student $student;
    protected Student $student2;
    protected ClassModel $class;
    protected ClassModel $class2;
    protected AttendanceSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

        $this->class = ClassModel::create([
            'name' => 'Test Class',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->class2 = ClassModel::create([
            'name' => 'Test Class 2',
            'grade' => 11,
            'major' => 'IPS',
            'academic_year' => '2024/2025',
            'capacity' => 25,
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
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
            'nis' => '1234567890',
            'nisn' => '123456789012',
            'status' => 'active',
        ]);

        $student2User = User::create([
            'name' => 'Student Two',
            'email' => 'student2@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->student2 = Student::create([
            'user_id' => $student2User->id,
            'class_id' => $this->class2->id,
            'nis' => '0987654321',
            'nisn' => '098765432109',
            'status' => 'active',
        ]);

        $this->session = AttendanceSession::create([
            'name' => 'Morning Check-in',
            'start_time' => '07:00:00',
            'end_time' => '08:30:00',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function test_admin_can_view_today_attendance(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'check_in_at' => now(),
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'late',
            'check_in_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/today');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'student_id', 'status']],
                'meta' => [
                    'summary' => [
                        'date', 'total', 'present', 'late', 'absent', 'sick',
                        'permission', 'provisional', 'attendance_rate',
                    ],
                ],
            ]);

        $response->assertJsonPath('meta.summary.total', 2);
        $response->assertJsonPath('meta.summary.present', 1);
        $response->assertJsonPath('meta.summary.late', 1);
    }

    /** @test */
    public function test_admin_can_filter_today_attendance_by_class(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'check_in_at' => now(),
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'check_in_at' => now(),
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/today/' . $this->class->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'student_id', 'status']],
                'meta' => [
                    'class' => ['id', 'name', 'grade'],
                    'summary' => ['total', 'present', 'late', 'absent'],
                ],
            ]);

        $response->assertJsonPath('meta.class.id', $this->class->id);
        $response->assertJsonPath('meta.class.name', 'Test Class');
        $response->assertJsonPath('meta.summary.total', 1);
        $response->assertJsonPath('meta.summary.present', 1);
    }

    /** @test */
    public function test_admin_can_view_queue_stats(): void
    {
        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 1],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 2],
            'status' => 'processing',
            'attempts' => 1,
            'max_attempts' => 3,
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 3],
            'status' => 'processed',
            'attempts' => 1,
            'max_attempts' => 3,
            'result' => ['matched' => true],
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 4],
            'status' => 'failed',
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'AI service timeout',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/queues/stats');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['waiting', 'processing', 'success', 'failed', 'total'],
            ]);

        $response->assertJsonPath('data.waiting', 1);
        $response->assertJsonPath('data.processing', 1);
        $response->assertJsonPath('data.success', 1);
        $response->assertJsonPath('data.failed', 1);
        $response->assertJsonPath('data.total', 4);
    }

    /** @test */
    public function test_admin_can_view_pending_queues(): void
    {
        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 1, 'face_image_base64' => 'test'],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 2],
            'status' => 'processing',
            'attempts' => 1,
            'max_attempts' => 3,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/queues/pending');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'student_id', 'session_id', 'status', 'attempts', 'error_message', 'processed_at']],
                'meta' => ['count'],
            ]);

        $response->assertJsonPath('meta.count', 1);
        $response->assertJsonPath('data.0.status', 'pending');

        // Ensure biometric data is NOT exposed
        $response->assertJsonMissingPath('data.0.payload');
    }

    /** @test */
    public function test_admin_can_view_failed_queues(): void
    {
        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 1],
            'status' => 'failed',
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'AI service timeout',
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 2],
            'status' => 'failed',
            'attempts' => 2,
            'max_attempts' => 3,
            'error_message' => 'No face detected',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/queues/failed');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'student_id', 'session_id', 'status', 'attempts', 'error_message', 'processed_at']],
                'meta' => ['count'],
            ]);

        $response->assertJsonPath('meta.count', 2);

        // Both queues should be in 'failed' status
        $responseData = $response->json('data');
        $errorMessages = collect($responseData)->pluck('error_message')->toArray();
        $this->assertContains('AI service timeout', $errorMessages);
        $this->assertContains('No face detected', $errorMessages);
        $this->assertTrue(collect($responseData)->every(fn ($item) => $item['status'] === 'failed'));

        // Ensure biometric data is NOT exposed
        $response->assertJsonMissingPath('data.0.payload');
    }

    /** @test */
    public function test_admin_retry_failed_queue_success(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => 1,
            ],
            'status' => 'failed',
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'AI service timeout',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/monitoring/queues/' . $queue->id . '/retry');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'student_id', 'session_id', 'status', 'attempts', 'error_message', 'processed_at'],
                'meta' => ['message', 'success'],
            ]);

        $response->assertJsonPath('meta.success', true);
        $response->assertJsonPath('meta.message', 'Queue entry has been queued for retry.');

        // Queue should be reset to pending
        $queue->refresh();
        $this->assertEquals('pending', $queue->status);
        $this->assertEquals(0, $queue->attempts);
        $this->assertNull($queue->error_message);
    }

    /** @test */
    public function test_admin_retry_purged_queue_fails(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'record_id' => 1,
                'latitude' => null,
                'longitude' => null,
            ],
            'status' => 'failed',
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'AI service internal error',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/monitoring/queues/' . $queue->id . '/retry');

        $response->assertStatus(422)
            ->assertJsonPath('meta.success', false)
            ->assertJsonPath('meta.message', 'Cannot retry queue. Biometric data has been purged from payload.');
    }

    /** @test */
    public function test_admin_retry_non_failed_queue_fails(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 1],
            'status' => 'processed',
            'attempts' => 1,
            'max_attempts' => 3,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/monitoring/queues/' . $queue->id . '/retry');

        $response->assertStatus(422)
            ->assertJsonPath('meta.success', false);
    }

    /** @test */
    public function test_student_cannot_access_monitoring_endpoints(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/today');

        $response->assertStatus(403);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/queues/stats');

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthorized_cannot_access_monitoring_endpoints(): void
    {
        $response = $this->getJson('/api/v1/admin/monitoring/today');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/monitoring/queues/stats');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/monitoring/queues/pending');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/monitoring/queues/failed');
        $response->assertStatus(401);

        $response = $this->postJson('/api/v1/admin/monitoring/queues/1/retry');
        $response->assertStatus(401);
    }

    /** @test */
    public function test_today_attendance_excludes_biometric_data_from_response(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'check_in_at' => now(),
            'face_similarity' => 0.95,
            'liveness_score' => 0.90,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/today');

        $response->assertStatus(200);

        // Biometric data should not be in the attendance record response
        // (face_similarity and liveness_score are in the resource but not raw images)
        $response->assertJsonMissingPath('data.0.face_image_base64');
        $response->assertJsonMissingPath('data.0.embedding');
    }

    /** @test */
    public function test_pending_queues_can_filter_by_class(): void
    {
        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 1],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 2],
            'status' => 'pending',
            'attempts' => 1,
            'max_attempts' => 3,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/queues/pending?class_id=' . $this->class->id);

        $response->assertStatus(200);

        // Only the queue whose student is in class should be returned
        $response->assertJsonPath('meta.count', 1);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('pending', $data[0]['status']);

        // updated_at should be present for the failed-time mapping
        $this->assertArrayHasKey('updated_at', $data[0]);
    }

    /** @test */
    public function test_failed_queues_can_filter_by_class(): void
    {
        AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 1],
            'status' => 'failed',
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'AI service timeout',
        ]);

        AttendanceQueue::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 2],
            'status' => 'failed',
            'attempts' => 2,
            'max_attempts' => 3,
            'error_message' => 'No face detected',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/monitoring/queues/failed?class_id=' . $this->class2->id);

        $response->assertStatus(200);

        // Only the failed queue whose student is in class2 should be returned
        $response->assertJsonPath('meta.count', 1);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('No face detected', $data[0]['error_message']);

        // updated_at represents the failure time ("waktu gagal")
        $this->assertArrayHasKey('updated_at', $data[0]);
    }
}
