<?php

namespace Tests\Unit;

use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceSessionServiceTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
    protected ClassModel $otherClass;
    protected AttendanceSessionService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new AttendanceSessionService();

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

    public function test_get_active_session_for_student_global_session(): void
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

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNotNull($result);
        $this->assertEquals($session->id, $result->id);
    }

    public function test_get_active_session_for_student_specific_class(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Class Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNotNull($result);
        $this->assertEquals($session->id, $result->id);
    }

    public function test_get_active_session_for_student_via_pivot(): void
    {
        $session = AttendanceSession::create([
            'name' => 'Pivot Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => null,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $session->classes()->attach($this->class->id);

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNotNull($result);
        $this->assertEquals($session->id, $result->id);
    }

    public function test_get_active_session_for_student_excludes_other_class_pivot(): void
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

        $session->classes()->attach($this->otherClass->id);

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNull($result);
    }

    public function test_get_active_session_for_student_returns_first_when_multiple_overlap(): void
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

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNotNull($result);
        $this->assertEquals($session1->id, $result->id);
    }

    public function test_get_active_session_for_student_returns_null_when_outside_time(): void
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

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNull($result);
    }

    public function test_get_active_session_for_student_returns_null_when_inactive(): void
    {
        AttendanceSession::create([
            'name' => 'Inactive Session',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => false,
        ]);

        $result = $this->service->getActiveSessionForStudent($this->student);

        $this->assertNull($result);
    }

    public function test_get_all_active_sessions_for_student_returns_multiple(): void
    {
        $session1 = AttendanceSession::create([
            'name' => 'Session 1',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => null,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $session2 = AttendanceSession::create([
            'name' => 'Session 2',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);

        $results = $this->service->getAllActiveSessionsForStudent($this->student);

        $this->assertCount(2, $results);
        $this->assertEquals($session1->id, $results[0]->id);
        $this->assertEquals($session2->id, $results[1]->id);
    }
}