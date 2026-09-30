<?php

namespace Tests\Feature\Api\V1\Attendance;

use App\Models\AttendanceQueue;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAttendanceQueueStatusTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
    protected ClassModel $otherClass;
    protected AttendanceSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = ClassModel::create([
            'name' => 'Kelas 10 IPA 1',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->otherClass = ClassModel::create([
            'name' => 'Kelas 11 IPS 1',
            'grade' => 11,
            'major' => 'IPS',
            'academic_year' => '2024/2025',
            'capacity' => 25,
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

        $this->session = AttendanceSession::create([
            'name' => 'Test Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);
    }

    protected function activeToken(): string
    {
        return $this->studentUser->createToken('test-token')->plainTextToken;
    }

    /** @test */
    public function test_student_can_view_own_queue_status(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 'rec-001'],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/attendance/queue/' . $queue->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'status',
                    'error_message',
                    'processed_at',
                    'created_at',
                    'updated_at',
                ],
                'meta' => [
                    'message',
                ],
            ]);

        $response->assertJsonPath('data.id', $queue->id);
        $response->assertJsonPath('data.status', 'pending');
        $response->assertJsonPath('data.error_message', null);
        $response->assertJsonPath('meta.message', 'Attendance queue status retrieved.');
    }

    /** @test */
    public function test_student_cannot_view_other_student_queue(): void
    {
        $otherStudent = Student::create([
            'user_id' => User::create([
                'name' => 'Other Student',
                'email' => 'other@test.com',
                'password' => Hash::make('password123'),
                'role' => 'student',
            ])->id,
            'class_id' => $this->otherClass->id,
            'nis' => '24010002',
            'nisn' => '240100020002',
            'status' => 'active',
        ]);

        $queue = AttendanceQueue::create([
            'student_id' => $otherStudent->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 'rec-002'],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/attendance/queue/' . $queue->id);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_student_cannot_view_nonexistent_queue(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/attendance/queue/999999');

        $response->assertStatus(404);
    }

    /** @test */
    public function test_unauthenticated_cannot_view_queue_status(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 'rec-003'],
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => 3,
        ]);

        $response = $this->getJson('/api/v1/student/attendance/queue/' . $queue->id);

        $response->assertStatus(401);
    }

    /** @test */
    public function test_student_can_view_processed_queue(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 'rec-004'],
            'status' => 'processed',
            'attempts' => 1,
            'max_attempts' => 3,
            'processed_at' => now(),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/attendance/queue/' . $queue->id);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'processed');
        $response->assertJsonPath('data.processed_at', $queue->processed_at->toIso8601String());
    }

    /** @test */
    public function test_student_can_view_failed_queue(): void
    {
        $queue = AttendanceQueue::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => now()->toDateString(),
            'payload' => ['record_id' => 'rec-005'],
            'status' => 'failed',
            'attempts' => 3,
            'max_attempts' => 3,
            'error_message' => 'Face verification failed after 3 attempts',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/attendance/queue/' . $queue->id);

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'failed');
        $response->assertJsonPath('data.error_message', 'Face verification failed after 3 attempts');
    }
}