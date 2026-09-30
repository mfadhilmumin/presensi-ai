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

class ReportTest extends TestCase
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

        $this->createAttendanceRecords();
    }

    protected function createAttendanceRecords(): void
    {
        $today = now()->toDateString();

        // Student 1: present
        AttendanceRecord::create([
            'student_id' => $this->student->id,
            'session_id' => $this->session->id,
            'attendance_date' => $today,
            'status' => 'present',
            'check_in_at' => now(),
            'face_similarity' => 0.95,
            'liveness_score' => 0.90,
        ]);

        // Student 2: late
        AttendanceRecord::create([
            'student_id' => $this->student2->id,
            'session_id' => $this->session->id,
            'attendance_date' => $today,
            'status' => 'late',
            'check_in_at' => now(),
            'face_similarity' => 0.88,
            'liveness_score' => 0.85,
        ]);
    }

    /** @test */
    public function test_admin_can_view_daily_report(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'date',
                    'total_students',
                    'attendance' => [
                        'hadir',
                        'terlambat',
                        'sakit',
                        'izin',
                        'alpa',
                    ],
                    'attendance_rate',
                    'rows' => [
                        '*' => ['no', 'name', 'check_in_time', 'status'],
                    ],
                ],
                'meta' => [],
            ]);

        $response->assertJsonMissingPath('data.pending_verification');
        $response->assertJsonMissingPath('data.attendance.tidak_hadir');
        $response->assertJsonMissingPath('data.attendance.provisional');

        $response->assertJsonPath('data.total_students', 2);
        $response->assertJsonPath('data.attendance.hadir', 1);
        $response->assertJsonPath('data.attendance.terlambat', 1);
        $response->assertJsonPath('data.attendance.alpa', 0);

        // Verify no biometric data in response
        $responseContent = $response->content();
        $this->assertStringNotContainsString('face_similarity', $responseContent);
        $this->assertStringNotContainsString('liveness_score', $responseContent);
        $this->assertStringNotContainsString('face_image_base64', $responseContent);
        $this->assertStringNotContainsString('embedding', $responseContent);
    }

    /** @test */
    public function test_admin_can_filter_daily_report_by_schedule_id(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily?schedule_id=' . $this->session->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'date',
                    'total_students',
                    'attendance' => [
                        'hadir',
                        'terlambat',
                        'sakit',
                        'izin',
                        'alpa',
                    ],
                    'attendance_rate',
                    'rows',
                ],
                'meta' => [],
            ]);

        // Both test students have records for this session
        $response->assertJsonPath('data.attendance.hadir', 1);
        $response->assertJsonPath('data.attendance.terlambat', 1);
    }

    /** @test */
    public function test_admin_can_view_daily_report_with_invalid_schedule_id(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily?schedule_id=99999');

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_admin_can_view_daily_report_with_date(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily?date=' . now()->toDateString());

        $response->assertStatus(200);
        $response->assertJsonPath('data.date', now()->toDateString());
    }

    /** @test */
    public function test_admin_can_view_daily_report_with_invalid_date_validation(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily?date=invalid-date');

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_admin_can_view_monthly_report(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/monthly?start_date=2026-09-01&end_date=' . now()->toDateString());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'period' => ['start_date', 'end_date', 'class'],
                    'summary' => [
                        'total_records',
                        'hadir',
                        'terlambat',
                        'tidak_hadir',
                        'izin',
                        'sakit',
                        'provisional',
                    ],
                    'daily_breakdown',
                ],
                'meta' => [],
            ]);

        $response->assertJsonPath('data.summary.total_records', 2);
        $response->assertJsonPath('data.summary.hadir', 1);
        $response->assertJsonPath('data.summary.terlambat', 1);
    }

    /** @test */
    public function test_admin_can_view_monthly_report_with_invalid_dates(): void
    {
        // end_date before start_date should fail
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/monthly?start_date=2026-09-30&end_date=2026-09-01');

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_admin_can_filter_monthly_report_by_class(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/monthly?start_date=2026-09-01&end_date=' . now()->toDateString() . '&class_id=' . $this->class->id);

        $response->assertStatus(200);

        $response->assertJsonPath('data.period.class.id', $this->class->id);
        $response->assertJsonPath('data.summary.total_records', 1);
    }

    /** @test */
    public function test_admin_can_view_student_history(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/student/' . $this->student->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'student' => ['id', 'nis', 'name', 'class'],
                    'summary' => [
                        'total_records',
                        'hadir',
                        'terlambat',
                        'tidak_hadir',
                        'izin',
                        'sakit',
                        'attendance_rate',
                    ],
                    'history',
                ],
                'meta' => [],
            ]);

        $response->assertJsonPath('data.student.nis', '1234567890');
        $response->assertJsonPath('data.summary.total_records', 1);
        $response->assertJsonPath('data.summary.hadir', 1);
    }

    /** @test */
    public function test_student_cannot_access_reports(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily');

        $response->assertStatus(403);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/reports/monthly?start_date=2026-09-01&end_date=2026-09-30');

        $response->assertStatus(403);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/reports/student/' . $this->student->id);

        $response->assertStatus(403);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/reports/export-preview?type=daily');

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthenticated_cannot_access_reports(): void
    {
        $response = $this->getJson('/api/v1/admin/reports/daily');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/reports/monthly?start_date=2026-09-01&end_date=2026-09-30');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/reports/student/' . $this->student->id);
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/reports/export-preview?type=daily');
        $response->assertStatus(401);
    }

    /** @test */
    public function test_report_response_excludes_biometric_data(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/student/' . $this->student->id);

        $response->assertStatus(200);

        // Verify no biometric data in top-level response
        $response->assertJsonMissingPath('data.face_image_base64');
        $response->assertJsonMissingPath('data.embedding');
        $response->assertJsonMissingPath('data.payload');

        // Verify biometric verification metrics are stripped from history
        $response->assertJsonMissingPath('data.face_similarity');
        $response->assertJsonMissingPath('data.liveness_score');

        // Check in history records
        $responseContent = $response->content();
        $this->assertStringNotContainsString('face_image_base64', $responseContent);
        $this->assertStringNotContainsString('embedding', $responseContent);
        $this->assertStringNotContainsString('face_similarity', $responseContent);
        $this->assertStringNotContainsString('liveness_score', $responseContent);

        // Note: 'payload' might appear in other contexts, but should not be in data
    }

    /** @test */
    public function test_daily_and_monthly_reports_exclude_biometric_data(): void
    {
        $sensitiveFields = ['face_similarity', 'liveness_score', 'face_image_base64', 'embedding', 'payload'];

        // Daily report
        $dailyResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/daily');

        $dailyResponse->assertStatus(200);
        $dailyContent = $dailyResponse->content();
        foreach ($sensitiveFields as $field) {
            $this->assertStringNotContainsString($field, $dailyContent, "Daily report leaked {$field}");
        }

        // Monthly report
        $monthlyResponse = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/monthly?start_date=2026-09-01&end_date=' . now()->toDateString());

        $monthlyResponse->assertStatus(200);
        $monthlyContent = $monthlyResponse->content();
        foreach ($sensitiveFields as $field) {
            $this->assertStringNotContainsString($field, $monthlyContent, "Monthly report leaked {$field}");
        }
    }

    /** @test */
    public function test_export_preview_daily(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/export-preview?type=daily&date=' . now()->toDateString());

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'success',
                    'preview' => ['type', 'date', 'filters'],
                    'record_count',
                    'message',
                ],
            ]);

        $response->assertJsonPath('data.success', true);
        $response->assertJsonPath('data.record_count', 2);
    }

    /** @test */
    public function test_export_preview_monthly(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/export-preview?type=monthly&date=' . now()->toDateString());

        $response->assertStatus(200);
        $response->assertJsonPath('data.success', true);
        $response->assertJsonPath('data.preview.type', 'monthly');
    }

    /** @test */
    public function test_export_preview_invalid_type(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/export-preview?type=invalid');

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_admin_can_download_daily_pdf(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/v1/admin/reports/download-pdf?type=daily&date=' . now()->toDateString());

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /** @test */
    public function test_admin_can_download_daily_excel(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->get('/api/v1/admin/reports/download-excel?type=daily&date=' . now()->toDateString());

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /** @test */
    public function test_admin_can_download_weekly_pdf(): void
    {
        $startDate = now()->startOfWeek()->toDateString();
        $endDate = now()->endOfWeek()->toDateString();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->get("/api/v1/admin/reports/download-pdf?type=weekly&start_date={$startDate}&end_date={$endDate}");

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
    }

    /** @test */
    public function test_admin_can_download_weekly_excel(): void
    {
        $startDate = now()->startOfWeek()->toDateString();
        $endDate = now()->endOfWeek()->toDateString();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->get("/api/v1/admin/reports/download-excel?type=weekly&start_date={$startDate}&end_date={$endDate}");

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    /** @test */
    public function test_export_validation_requires_type(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/download-pdf?date=' . now()->toDateString());

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_export_validation_requires_date_for_daily(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/download-pdf?type=daily');

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_export_validation_requires_start_end_for_weekly(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/reports/download-pdf?type=weekly');

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }
}
