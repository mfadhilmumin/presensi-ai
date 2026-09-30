<?php

namespace Tests\Feature\Api\V1\Attendance;

use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAttendanceSessionTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
    protected ClassModel $otherClass;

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
    }

    protected function activeToken(): string
    {
        return $this->studentUser->createToken('test-token')->plainTextToken;
    }

    public function test_student_can_view_active_session(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Morning Attendance',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'session_id', 'class' => ['id', 'name', 'grade', 'major'],
                    'start_time', 'end_time', 'type', 'status',
                ],
                'meta' => ['message'],
            ]);
        $response->assertJsonPath('data.class.id', $this->class->id);
        $response->assertJsonPath('data.class.name', 'Kelas 10 IPA 1');
        $response->assertJsonPath('data.type', 'check_in');
        $response->assertJsonPath('data.status', 'active');
        $response->assertJsonPath('meta.message', 'Attendance session is active.');
    }

    public function test_student_does_not_see_other_class_session(): void
    {
        AttendanceSession::create([
            'name' => 'Other Class Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->otherClass->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.message', 'Presensi belum dibuka.');
    }

    public function test_student_sees_no_session_when_inactive(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.message', 'Presensi belum dibuka.');
    }

    public function test_student_sees_no_session_when_outside_time_window(): void
    {
        AttendanceSession::create([
            'name' => 'Future Session',
            'start_time' => '20:00:00',
            'end_time' => '21:00:00',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.message', 'Presensi belum dibuka.');
    }

    public function test_student_sees_global_session(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Global Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => null,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data.session_id', $session->id)
            ->assertJsonPath('data.class', null)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('meta.message', 'Attendance session is active.');
    }

    public function test_student_sees_session_via_pivot_table(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Multi Class Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => null,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        // Attach class via pivot table
        $session->classes()->attach($this->class->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data.session_id', $session->id)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('meta.message', 'Attendance session is active.');
    }

    public function test_student_sees_session_with_both_class_id_and_pivot(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Hybrid Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        // Also attach other class via pivot
        $session->classes()->attach($this->otherClass->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data.session_id', $session->id)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_student_does_not_see_other_class_pivot_session(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Other Class Pivot Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => null,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        // Attach only other class via pivot
        $session->classes()->attach($this->otherClass->id);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data', null)
            ->assertJsonPath('meta.message', 'Presensi belum dibuka.');
    }

    public function test_student_gets_first_session_when_multiple_overlap(): void
    {
        $session1 = AttendanceSession::create([
            'name' => 'First Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => null,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $session2 = AttendanceSession::create([
            'name' => 'Second Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/student/session');

        $response->assertStatus(200)
            ->assertJsonPath('data.session_id', $session1->id)
            ->assertJsonPath('data.type', 'check_in')
            ->assertJsonPath('data.status', 'active');
    }

    public function test_unauthenticated_cannot_check_session(): void
    {
        $response = $this->getJson('/api/v1/student/session');

        $response->assertStatus(401);
    }

    public function test_student_cannot_access_admin_session_endpoint(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->activeToken(),
        ])->getJson('/api/v1/admin/sessions/active/now');

        $response->assertStatus(403);
    }
}
