<?php

namespace Tests\Feature\Api\V1;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $studentUser;

    protected Student $student;

    protected Student $student2;

    protected ClassModel $class;

    protected AttendanceSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->class = ClassModel::create([
            'name' => 'X IPA 2',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $this->studentUser = User::create([
            'name' => 'Ahmad',
            'email' => 'ahmad@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'class_id' => $this->class->id,
            'nis' => '2013',
            'nisn' => '20130001',
            'status' => 'active',
        ]);

        $student2User = User::create([
            'name' => 'Budi',
            'email' => 'budi@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->student2 = Student::create([
            'user_id' => $student2User->id,
            'class_id' => $this->class->id,
            'nis' => '2014',
            'nisn' => '20140002',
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
    public function test_admin_can_view_attendance_list(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:15:00',
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'late',
            'check_in_at' => '2026-09-22 08:30:00',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'student_name', 'nis', 'class', 'attendance_date', 'status', 'check_in_at', 'face_similarity', 'liveness_score']],
            ]);

        $response->assertJsonMissingPath('meta');

        $data = $response->json('data');
        $names = collect($data)->pluck('student_name')->toArray();
        $this->assertContains('Ahmad', $names);
        $this->assertContains('Budi', $names);

        $ahmad = collect($data)->firstWhere('student_name', 'Ahmad');
        $this->assertSame('2013', $ahmad['nis']);
        $this->assertSame('X IPA 2', $ahmad['class']);
        $this->assertSame('2026-09-22', $ahmad['attendance_date']);
        $this->assertSame('present', $ahmad['status']);
        $this->assertSame('07:15', $ahmad['check_in_at']);
        $this->assertNull($ahmad['face_similarity']);
        $this->assertNull($ahmad['liveness_score']);

        $budi = collect($data)->firstWhere('student_name', 'Budi');
        $this->assertSame('late', $budi['status']);
        $this->assertSame('08:30', $budi['check_in_at']);
    }

    /** @test */
    public function test_admin_attendance_list_returns_empty_when_no_records(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [],
            ]);

        $response->assertJsonMissingPath('meta');

        $this->assertEmpty($response->json('data'));
    }

    /** @test */
    public function test_student_cannot_access_admin_attendance(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/attendance');

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthenticated_cannot_access_admin_attendance(): void
    {
        $response = $this->getJson('/api/v1/admin/attendance');

        $response->assertStatus(401);
    }

    /** @test */
    public function test_admin_attendance_list_has_correct_response_structure(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:15:00',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertIsArray($data);
        $this->assertCount(1, $data);

        $record = $data[0];
        $this->assertArrayHasKey('id', $record);
        $this->assertArrayHasKey('student_name', $record);
        $this->assertArrayHasKey('nis', $record);
        $this->assertArrayHasKey('class', $record);
        $this->assertArrayHasKey('attendance_date', $record);
        $this->assertArrayHasKey('status', $record);
        $this->assertArrayHasKey('check_in_at', $record);
        $this->assertArrayHasKey('face_similarity', $record);
        $this->assertArrayHasKey('liveness_score', $record);

        $this->assertSame('Ahmad', $record['student_name']);
        $this->assertSame('2013', $record['nis']);
        $this->assertSame('X IPA 2', $record['class']);
        $this->assertSame('2026-09-22', $record['attendance_date']);
        $this->assertSame('present', $record['status']);
        $this->assertSame('07:15', $record['check_in_at']);
        $this->assertNull($record['face_similarity']);
        $this->assertNull($record['liveness_score']);
    }

    /** @test */
    public function test_admin_can_filter_attendance_by_date(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:15:00',
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-21',
            'status' => 'present',
            'check_in_at' => '2026-09-21 07:20:00',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance?date=2026-09-22');

        $response->assertStatus(200)
            ->assertJsonMissingPath('meta');

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('Ahmad', $data[0]['student_name']);
        $this->assertSame('2026-09-22', $data[0]['attendance_date']);
    }

    /** @test */
    public function test_admin_can_filter_attendance_by_class(): void
    {
        $class2 = ClassModel::create([
            'name' => 'XI IPA 1',
            'grade' => 11,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $student2User = User::create([
            'name' => 'Cici',
            'email' => 'cici@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $student2 = Student::create([
            'user_id' => $student2User->id,
            'class_id' => $class2->id,
            'nis' => '3012',
            'nisn' => '30120002',
            'status' => 'active',
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:15:00',
        ]);

        AttendanceRecord::create([
            'student_id' => $student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:20:00',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance?class_id=' . $this->class->id);

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('Ahmad', $data[0]['student_name']);
        $this->assertSame('X IPA 2', $data[0]['class']);
    }

    /** @test */
    public function test_admin_can_filter_attendance_by_status(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:15:00',
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'late',
            'check_in_at' => '2026-09-22 08:30:00',
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-23',
            'status' => 'absent',
            'check_in_at' => null,
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-23',
            'status' => 'permission',
            'check_in_at' => null,
        ]);

        // "Hadir" (present) matches both present and late.
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance?status=present');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(2, $data);
        $statuses = collect($data)->pluck('status')->toArray();
        $this->assertContains('present', $statuses);
        $this->assertContains('late', $statuses);

        // "Alpha" (absent) matches only absent.
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance?status=absent');

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('absent', $data[0]['status']);

        // "Izin" (permission) matches only permission.
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance?status=permission');

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertSame('permission', $data[0]['status']);
    }

    /** @test */
    public function test_admin_attendance_filter_rejects_invalid_status(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance?status=invalid');

        $response->assertStatus(422);
    }

    /** @test */
    public function test_admin_attendance_list_includes_face_similarity_and_liveness_score(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => '2026-09-22',
            'status' => 'present',
            'check_in_at' => '2026-09-22 07:15:00',
            'face_similarity' => 0.9234,
            'liveness_score' => 0.8812,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/attendance');

        $response->assertStatus(200);

        $data = $response->json('data');
        $this->assertCount(1, $data);

        $this->assertSame('0.9234', $data[0]['face_similarity']);
        $this->assertSame('0.8812', $data[0]['liveness_score']);
    }
}
