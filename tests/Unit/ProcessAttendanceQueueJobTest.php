<?php

namespace Tests\Unit;

use App\Exceptions\AiServiceException;
use App\Exceptions\AiServiceUnavailableException;
use App\Jobs\ProcessAttendanceQueueJob;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\User;
use App\Services\AiServiceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProcessAttendanceQueueJobTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
    protected AttendanceSession $session;
    protected AttendanceRecord $record;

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

        $this->admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->studentUser = User::create([
            'name' => 'Student',
            'email' => 'student@test.com',
            'password' => bcrypt('password'),
            'role' => 'student',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'class_id' => $this->class->id,
            'nis' => '1234567890',
            'nisn' => '123456789012',
            'status' => 'active',
        ]);

        FaceEmbedding::create([
            'student_id' => $this->student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.85,
            'enrollment_count' => 1,
            'is_active' => true,
            'enrolled_at' => now(),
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

        $this->record = AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'provisional',
            'check_in_at' => now(),
        ]);
    }

    /** @test */
    public function test_job_processes_successful_verification(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.95,
                'liveness_score' => 0.92,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.88,
                'processing_time_ms' => 150,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        // Queue should be processed
        $queue->refresh();
        $this->assertEquals('processed', $queue->status);
        $this->assertNotEmpty($queue->result);
        $this->assertEquals(0.95, (float) $queue->result['similarity']);

        // Record should be updated
        $this->record->refresh();
        $this->assertEquals('present', $this->record->status);
        $this->assertEquals(0.95, (float) $this->record->face_similarity);

        // Payload should be cleaned up (face_image_base64 removed)
        $this->assertArrayNotHasKey('face_image_base64', $queue->payload);
    }

    /** @test */
    public function test_job_marks_absent_on_failed_verification(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => false,
                'similarity' => 0.30,
                'liveness_score' => 0.20,
                'liveness_passed' => false,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.50,
                'processing_time_ms' => 100,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        $queue->refresh();
        $this->assertEquals('processed', $queue->status);

        $this->record->refresh();
        $this->assertEquals('absent', $this->record->status);
        $this->assertStringContainsString('Face not matched', $this->record->notes);
        $this->assertStringContainsString('Liveness check failed', $this->record->notes);
    }

    /** @test */
    public function test_job_fails_when_no_reference_embedding(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->never())->method('verifyFace');

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        $queue->refresh();
        $this->assertEquals('failed', $queue->status);

        $this->record->refresh();
        $this->assertEquals('absent', $this->record->status);
    }

    /** @test */
    public function test_job_handles_ai_service_exception(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->method('verifyFace')
            ->willThrowException(new AiServiceException(
                'AI service internal error.',
                'AI_SERVICE_INTERNAL_ERROR',
                502
            ));

        $job = new ProcessAttendanceQueueJob($queue);

        try {
            $job->handle($aiClient);
        } catch (\Throwable $e) {
            // Expected — job fails and re-throws for retry
        }

        $queue->refresh();
        $this->assertContains($queue->status, ['failed', 'pending']);
    }

    /** @test */
    public function test_job_handles_ai_service_unavailable(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->method('verifyFace')
            ->willThrowException(new AiServiceUnavailableException(
                'Cannot connect to AI service.'
            ));

        $job = new ProcessAttendanceQueueJob($queue);

        try {
            $job->handle($aiClient);
        } catch (\Throwable $e) {
            // Expected — job fails and re-throws for retry
        }

        $queue->refresh();
        $this->assertContains($queue->status, ['failed', 'pending']);
        $this->assertNotNull($queue->error_message);
    }

    /** @test */
    public function test_queue_status_updated_correctly(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.92,
                'liveness_score' => 0.88,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.85,
                'processing_time_ms' => 120,
                'model_version' => 'insightface_buffalo_l',
            ]);

        // Verify initial status is pending
        $this->assertEquals('pending', $queue->status);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        // Verify final status is processed
        $queue->refresh();
        $this->assertEquals('processed', $queue->status);
        $this->assertNotNull($queue->result);
        $this->assertNotEmpty($queue->result);
        $this->assertTrue($queue->result['matched']);
        $this->assertEquals(0.92, (float) $queue->result['similarity']);
        $this->assertTrue($queue->result['liveness_passed']);
        $this->assertNotNull($queue->processed_at);

        // Verify result contains identity, similarity, liveness
        $this->assertArrayHasKey('matched', $queue->result);
        $this->assertArrayHasKey('similarity', $queue->result);
        $this->assertArrayHasKey('liveness_score', $queue->result);
        $this->assertArrayHasKey('liveness_passed', $queue->result);
    }

    /** @test */
    public function test_successful_ai_verification_creates_attendance_record(): void
    {
        // Remove pre-existing provisional record to test that the job creates a new record
        $this->record->delete();

        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.95,
                'liveness_score' => 0.92,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.88,
                'processing_time_ms' => 150,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        // Verify attendance record was created by the job
        $record = AttendanceRecord::where('student_id', $this->student->id)
            ->where('session_id', $this->session->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        $this->assertNotNull($record, 'AttendanceRecord should be created by the job');
        $this->assertEquals('present', $record->status);
        $this->assertNotNull($record->check_in_at, 'attendance_time (check_in_at) should be set');

        // Queue should be processed
        $queue->refresh();
        $this->assertEquals('processed', $queue->status);
    }

    /** @test */
    public function test_failed_ai_verification_does_not_create_valid_record(): void
    {
        // Remove pre-existing provisional record to test that the job creates a failed record
        $this->record->delete();

        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => false,
                'similarity' => 0.30,
                'liveness_score' => 0.20,
                'liveness_passed' => false,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.50,
                'processing_time_ms' => 100,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        // A record should exist but it must NOT be a valid "present" attendance
        $record = AttendanceRecord::where('student_id', $this->student->id)
            ->where('session_id', $this->session->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        $this->assertNotNull($record);
        $this->assertNotEquals('present', $record->status);
        $this->assertEquals('absent', $record->status);
        $this->assertNotNull($record->notes);
        $this->assertStringContainsString('Face not matched', $record->notes);
        $this->assertStringContainsString('Liveness check failed', $record->notes);
    }

    /** @test */
    public function test_similarity_and_liveness_score_saved(): void
    {
        // Remove pre-existing provisional record to test creation with scores
        $this->record->delete();

        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.8888,
                'liveness_score' => 0.7777,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.9,
                'processing_time_ms' => 110,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        $record = AttendanceRecord::where('student_id', $this->student->id)
            ->where('session_id', $this->session->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        $this->assertNotNull($record);
        $this->assertEquals(0.8888, (float) $record->face_similarity);
        $this->assertEquals(0.7777, (float) $record->liveness_score);

        // Also verify scores stored in queue result
        $queue->refresh();
        $this->assertEquals(0.8888, (float) $queue->result['similarity']);
        $this->assertEquals(0.7777, (float) $queue->result['liveness_score']);
    }

    /** @test */
    public function test_duplicate_prevention_updates_existing_record(): void
    {
        // $this->record is already created in setUp as 'provisional' for this student + session + date
        // Create a queue WITHOUT record_id to test duplicate prevention via lookup
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                // Intentionally omitting record_id to exercise duplicate-prevention lookup
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.91,
                'liveness_score' => 0.88,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.85,
                'processing_time_ms' => 130,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        // Only ONE record should exist (no duplicate created)
        $count = AttendanceRecord::where('student_id', $this->student->id)
            ->where('session_id', $this->session->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->count();

        $this->assertEquals(1, $count, 'Duplicate record should not be created');

        // The existing record should be updated
        $this->record->refresh();
        $this->assertEquals('present', $this->record->status);
        $this->assertEquals(0.91, (float) $this->record->face_similarity);
        $this->assertEquals(0.88, (float) $this->record->liveness_score);

        $queue->refresh();
        $this->assertEquals('processed', $queue->status);
    }

    /** @test */
    public function test_queue_status_transitions_from_pending_to_processed(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
                'record_id' => $this->record->id,
                'reference_embedding' => array_fill(0, 512, 0.1),
                'embedding_dimension' => 512,
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->expects($this->once())
            ->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.90,
                'liveness_score' => 0.85,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.82,
                'processing_time_ms' => 140,
                'model_version' => 'insightface_buffalo_l',
            ]);

        // Verify initial state
        $this->assertEquals('pending', $queue->status);
        $this->assertNull($queue->processed_at);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        // Verify final state
        $queue->refresh();
        $this->assertEquals('processed', $queue->status);
        $this->assertNotNull($queue->processed_at);
        $this->assertNotEmpty($queue->result);
        $this->assertTrue($queue->result['matched']);
        $this->assertTrue($queue->result['liveness_passed']);
    }
}
