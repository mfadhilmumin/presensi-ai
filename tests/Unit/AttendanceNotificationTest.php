<?php

namespace Tests\Unit;

use App\Events\AttendanceFailed;
use App\Events\AttendanceRecorded;
use App\Jobs\ProcessAttendanceQueueJob;
use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\EmailLog;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use App\Services\AiServiceClient;
use App\Services\EmailNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AttendanceNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected StudentParent $parent;
    protected ClassModel $class;
    protected AttendanceSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Mail::fake();

        $this->class = ClassModel::create([
            'name' => 'Test Class',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->parent = StudentParent::create([
            'name' => 'Parent Name',
            'email' => 'parent@test.com',
            'phone' => '081234567890',
            'relationship' => 'father',
            'is_primary' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'Student Name',
            'email' => 'student@test.com',
            'password' => bcrypt('password'),
            'role' => 'student',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'class_id' => $this->class->id,
            'parent_id' => $this->parent->id,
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
    }

    /** @test */
    public function test_attendance_recorded_triggers_notification(): void
    {
        $record = AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'check_in_at' => now(),
            'face_similarity' => 0.95,
            'liveness_score' => 0.92,
        ]);

        $record = $record->fresh()->load(['student.user', 'session']);

        event(new AttendanceRecorded($record));

        $this->assertDatabaseHas('email_logs', [
            'student_id' => $this->student->id,
            'parent_id' => $this->parent->id,
            'recipient_email' => 'parent@test.com',
            'type' => 'recorded',
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function test_parent_email_service_dipanggil(): void
    {
        $record = AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
            'check_in_at' => now(),
            'face_similarity' => 0.95,
            'liveness_score' => 0.92,
        ]);

        $record = $record->fresh()->load(['student.user', 'session']);

        $emailServiceMock = $this->createMock(EmailNotificationService::class);
        $emailServiceMock->expects($this->once())
            ->method('queueAttendanceNotification')
            ->with($this->isInstanceOf(AttendanceRecord::class), 'recorded')
            ->willReturn(null);

        $this->app->instance(EmailNotificationService::class, $emailServiceMock);

        event(new AttendanceRecorded($record));
    }

    /** @test */
    public function test_email_log_tercatat_jika_flow_tersedia(): void
    {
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

        Queue::fake();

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

        $this->assertDatabaseCount('email_logs', 1);

        $log = EmailLog::first();
        $this->assertEquals('recorded', $log->type);
        $this->assertEquals('pending', $log->status);
        $this->assertEquals($this->parent->email, $log->recipient_email);
        $this->assertEquals($this->student->id, $log->student_id);
        $this->assertEquals($this->parent->id, $log->parent_id);
    }

    /** @test */
    public function test_failed_attendance_tidak_menyebabkan_error(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => [
                'face_image_base64' => base64_encode(random_bytes(1024)),
            ],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        // No reference embedding → triggers AttendanceFailed event
        // The student has a parent, so queueFailureNotification should be called

        $aiClient = $this->createMock(AiServiceClient::class);
        $aiClient->method('verifyFace')
            ->willReturn([
                'matched' => true,
                'similarity' => 0.50,
                'liveness_score' => 0.50,
                'liveness_passed' => true,
                'face_detected' => true,
                'face_count' => 1,
                'face_quality' => 0.50,
                'processing_time_ms' => 100,
                'model_version' => 'insightface_buffalo_l',
            ]);

        $job = new ProcessAttendanceQueueJob($queue);
        $job->handle($aiClient);

        $queue->refresh();
        $this->assertEquals('failed', $queue->status);

        $this->assertDatabaseHas('email_logs', [
            'student_id' => $this->student->id,
            'parent_id' => $this->parent->id,
            'type' => 'failed',
        ]);
    }
}
