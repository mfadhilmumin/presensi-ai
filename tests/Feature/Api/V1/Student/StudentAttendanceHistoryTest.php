<?php

namespace Tests\Feature\Api\V1\Student;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\SchoolLocation;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAttendanceHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
    protected AttendanceSession $session;
    protected SchoolLocation $schoolLocation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolLocation = SchoolLocation::create([
            'name' => 'Sekolah Menengah Negeri 3 Bone',
            'latitude' => -5.47143000,
            'longitude' => 120.02163000,
            'radius_meters' => 200,
            'address' => 'Jl. Contoh No. 1, Bone',
            'is_active' => true,
            'is_default' => true,
        ]);

        $this->class = ClassModel::create([
            'name' => 'Kelas 10 IPA 1',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->studentUser = User::create([
            'name' => 'Student History User',
            'email' => 'student.history@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'class_id' => $this->class->id,
            'nis' => '24010002',
            'nisn' => '240100020002',
            'status' => 'active',
        ]);

        $this->session = AttendanceSession::create([
            'name' => 'Morning Attendance',
            'start_time' => '07:00:00',
            'end_time' => '08:00:00',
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

    protected function authHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ];
    }

    public function test_student_can_view_own_attendance_history(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-20',
            'status' => 'present',
            'check_in_at' => '2026-09-20 07:15:00',
            'face_similarity' => 0.9500,
            'liveness_score' => 0.8800,
            'verified_by' => null,
            'notes' => null,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'student_id',
                        'session_id',
                        'school_location_id',
                        'attendance_date',
                        'status',
                        'status_label',
                        'check_in_at',
                        'check_out_at',
                        'latitude',
                        'longitude',
                        'distance_meters',
                        'face_similarity',
                        'liveness_score',
                        'verified_by',
                        'notes',
                        'created_at',
                        'session',
                        'school_location',
                    ],
                ],
                'meta' => ['summary'],
            ])
            ->assertJsonPath('data.0.student_id', $this->student->id)
            ->assertJsonPath('data.0.status', 'present')
            ->assertJsonPath('data.0.face_similarity', '0.9500')
            ->assertJsonPath('data.0.liveness_score', '0.8800')
            ->assertJsonPath('data.0.session.name', 'Morning Attendance')
            ->assertJsonPath('data.0.school_location.name', 'Sekolah Menengah Negeri 3 Bone');

        $this->assertCount(1, $response->json('data'));
    }

    public function test_history_response_includes_all_required_fields(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-20',
            'status' => 'late',
            'check_in_at' => '2026-09-20 07:20:00',
            'face_similarity' => 0.8200,
            'liveness_score' => 0.7500,
            'verified_by' => null,
            'notes' => 'Late arrival',
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(200);

        $record = $response->json('data.0');

        $this->assertEquals('2026-09-20', $record['attendance_date']);
        $this->assertEquals('late', $record['status']);
        $this->assertEquals('Telat', $record['status_label']);
        $this->assertNotNull($record['check_in_at']);
        $this->assertEquals('0.8200', $record['face_similarity']);
        $this->assertEquals('0.7500', $record['liveness_score']);
        $this->assertEquals('Morning Attendance', $record['session']['name']);
        $this->assertEquals('Sekolah Menengah Negeri 3 Bone', $record['school_location']['name']);
    }

    public function test_history_returns_empty_array_when_no_records(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.summary.total', 0);
    }

    public function test_history_only_returns_authenticated_students_records(): void
    {
        $otherStudent = Student::create([
            'user_id' => User::create([
                'name' => 'Other Student',
                'email' => 'other.student@test.com',
                'password' => Hash::make('password123'),
                'role' => 'student',
            ])->id,
            'class_id' => $this->class->id,
            'nis' => '24010003',
            'nisn' => '240100030003',
            'status' => 'active',
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-20',
            'status' => 'present',
            'check_in_at' => '2026-09-20 07:15:00',
            'face_similarity' => 0.9500,
            'liveness_score' => 0.8800,
        ]);

        AttendanceRecord::create([
            'student_id' => $otherStudent->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-20',
            'status' => 'present',
            'check_in_at' => '2026-09-20 07:30:00',
            'face_similarity' => 0.9200,
            'liveness_score' => 0.8500,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.student_id', $this->student->id)
            ->assertJsonMissingPath('data.1.student_id');
    }

    public function test_history_supports_date_range_filtering(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-12',
            'status' => 'present',
            'check_in_at' => '2026-09-12 07:10:00',
            'face_similarity' => 0.9500,
            'liveness_score' => 0.8800,
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-16',
            'status' => 'late',
            'check_in_at' => '2026-09-16 07:20:00',
            'face_similarity' => 0.8200,
            'liveness_score' => 0.7500,
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-25',
            'status' => 'present',
            'check_in_at' => '2026-09-25 07:05:00',
            'face_similarity' => 0.9100,
            'liveness_score' => 0.8000,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history?start_date=2026-09-10&end_date=2026-09-20');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(2, $data);
        $this->assertEquals('2026-09-16', $data[0]['attendance_date']);
        $this->assertEquals('2026-09-12', $data[1]['attendance_date']);
    }

    public function test_history_returns_latest_records_first(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-01',
            'status' => 'present',
            'check_in_at' => '2026-09-01 07:10:00',
            'face_similarity' => 0.9000,
            'liveness_score' => 0.8500,
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-20',
            'status' => 'present',
            'check_in_at' => '2026-09-20 07:05:00',
            'face_similarity' => 0.9500,
            'liveness_score' => 0.8800,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertEquals('2026-09-20', $data[0]['attendance_date']);
        $this->assertEquals('2026-09-01', $data[1]['attendance_date']);
    }

    public function test_history_includes_summary_meta(): void
    {
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-01',
            'status' => 'present',
            'check_in_at' => '2026-09-01 07:10:00',
            'face_similarity' => 0.9500,
            'liveness_score' => 0.8800,
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-02',
            'status' => 'late',
            'check_in_at' => '2026-09-02 07:20:00',
            'face_similarity' => 0.8200,
            'liveness_score' => 0.7500,
        ]);

        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'school_location_id' => $this->schoolLocation->id,
            'attendance_date' => '2026-09-03',
            'status' => 'absent',
            'check_in_at' => null,
            'face_similarity' => null,
            'liveness_score' => null,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(200)
            ->assertJsonPath('meta.summary.total', 3)
            ->assertJsonPath('meta.summary.present', 1)
            ->assertJsonPath('meta.summary.late', 1)
            ->assertJsonPath('meta.summary.absent', 1);
    }

    public function test_unauthenticated_request_rejected(): void
    {
        $response = $this->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(401);
    }

    public function test_non_student_user_rejected(): void
    {
        $adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin.history@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminUser->createToken('test-token')->plainTextToken,
        ])->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(403);
    }

    public function test_student_without_student_record_rejected(): void
    {
        $noRecordUser = User::create([
            'name' => 'No Record User',
            'email' => 'norecord.history@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $noRecordUser->createToken('test-token')->plainTextToken,
        ])->getJson('/api/v1/student/attendance/history');

        $response->assertStatus(400)
            ->assertJsonPath('error.code', 'BAD_REQUEST')
            ->assertJsonPath('error.message', 'User is not associated with a student record.');
    }
}
