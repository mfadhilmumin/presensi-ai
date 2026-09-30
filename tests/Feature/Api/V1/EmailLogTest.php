<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\SendAttendanceEmailJob;
use App\Models\EmailLog;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class EmailLogTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $studentUser;
    protected Student $student;
    protected StudentParent $parent;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();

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

        $this->parent = StudentParent::create([
            'name' => 'Parent Name',
            'email' => 'parent@test.com',
            'phone' => '08123456789',
            'address' => 'Test Address',
            'relationship' => 'father',
            'is_primary' => true,
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'parent_id' => $this->parent->id,
            'class_id' => null,
            'nis' => '1234567890',
            'nisn' => '123456789012',
            'status' => 'active',
        ]);

        // Create sample email logs
        EmailLog::create([
            'student_id' => $this->student->id,
            'parent_id' => $this->parent->id,
            'recipient_email' => 'parent@test.com',
            'subject' => 'Attendance Notification',
            'body' => 'Your child was present.',
            'type' => 'recorded',
            'status' => 'sent',
            'message_id' => 'msg-001',
            'sent_at' => now(),
        ]);

        EmailLog::create([
            'student_id' => $this->student->id,
            'parent_id' => $this->parent->id,
            'recipient_email' => 'parent@test.com',
            'subject' => 'Late Arrival',
            'body' => 'Your child arrived late.',
            'type' => 'late',
            'status' => 'failed',
            'error_message' => 'SMTP timeout',
        ]);

        EmailLog::create([
            'student_id' => $this->student->id,
            'parent_id' => $this->parent->id,
            'recipient_email' => 'parent@test.com',
            'subject' => 'Daily Summary',
            'body' => 'Today\'s attendance summary.',
            'type' => 'daily_summary',
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function test_admin_can_list_email_logs(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'student_id',
                        'parent_id',
                        'recipient_email',
                        'subject',
                        'body',
                        'type',
                        'status',
                        'message_id',
                        'error_message',
                        'sent_at',
                        'created_at',
                    ],
                ],
                'links',
                'meta',
            ]);

        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonCount(3, 'data');
    }

    /** @test */
    public function test_admin_can_filter_email_logs_by_status(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs?status=failed');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('data.0.status', 'failed');
    }

    /** @test */
    public function test_admin_can_filter_email_logs_by_type(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs?type=recorded');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.total', 1);
        $response->assertJsonPath('data.0.type', 'recorded');
    }

    /** @test */
    public function test_admin_can_filter_email_logs_by_date_range(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs?date_from=2026-01-01&date_to=2026-12-31');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.total', 3);
    }

    /** @test */
    public function test_admin_can_view_email_log_detail(): void
    {
        $log = EmailLog::first();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs/' . $log->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'student_id',
                    'parent_id',
                    'recipient_email',
                    'subject',
                    'body',
                    'type',
                    'status',
                    'message_id',
                    'error_message',
                    'sent_at',
                    'created_at',
                ],
            ]);

        $response->assertJsonPath('data.subject', 'Attendance Notification');
        $response->assertJsonPath('data.status', 'sent');
    }

    /** @test */
    public function test_admin_can_view_email_log_detail_with_relations(): void
    {
        $log = EmailLog::first();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs/' . $log->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'student' => ['id', 'nis', 'name'],
                    'parent' => ['id', 'name', 'email'],
                ],
            ]);

        $response->assertJsonPath('data.student.nis', '1234567890');
        $response->assertJsonPath('data.parent.email', 'parent@test.com');
    }

    /** @test */
    public function test_viewing_nonexistent_email_log_returns_404(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs/999999');

        $response->assertStatus(404);
    }

    /** @test */
    public function test_admin_can_view_statistics(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs/statistics');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'total',
                    'sent',
                    'pending',
                    'failed',
                    'by_type',
                ],
            ]);

        $response->assertJsonPath('data.total', 3);
        $response->assertJsonPath('data.sent', 1);
        $response->assertJsonPath('data.pending', 1);
        $response->assertJsonPath('data.failed', 1);
        $response->assertJsonPath('data.by_type.recorded', 1);
        $response->assertJsonPath('data.by_type.late', 1);
        $response->assertJsonPath('data.by_type.daily_summary', 1);
    }

    /** @test */
    public function test_admin_can_retry_failed_email(): void
    {
        $failedLog = EmailLog::where('status', 'failed')->first();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/email-logs/' . $failedLog->id . '/retry');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data',
                'message',
            ]);

        $response->assertJsonPath('data.status', 'pending');

        // Verify the job was dispatched
        Queue::assertPushed(SendAttendanceEmailJob::class, function ($job) use ($failedLog) {
            return $job->emailLog->is($failedLog);
        });

        // Verify the log status was reset to pending
        $this->assertDatabaseHas('email_logs', [
            'id' => $failedLog->id,
            'status' => 'pending',
        ]);
    }

    /** @test */
    public function test_admin_cannot_retry_non_failed_email(): void
    {
        $sentLog = EmailLog::where('status', 'sent')->first();

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/email-logs/' . $sentLog->id . '/retry');

        $response->assertStatus(422)
            ->assertJson(['message' => 'Only failed emails can be retried.']);
    }

    /** @test */
    public function test_admin_can_retry_bounced_email(): void
    {
        $bouncedLog = EmailLog::create([
            'student_id' => $this->student->id,
            'parent_id' => $this->parent->id,
            'recipient_email' => 'parent@test.com',
            'subject' => 'Bounced Email',
            'body' => 'This was bounced.',
            'type' => 'system',
            'status' => 'bounced',
            'error_message' => 'Recipient not found',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/email-logs/' . $bouncedLog->id . '/retry');

        $response->assertStatus(200);
        $response->assertJsonPath('data.status', 'pending');

        Queue::assertPushed(SendAttendanceEmailJob::class);
    }

    /** @test */
    public function test_student_cannot_access_email_logs(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/email-logs');

        $response->assertStatus(403);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/email-logs/statistics');

        $response->assertStatus(403);

        $log = EmailLog::first();

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/admin/email-logs/' . $log->id);

        $response->assertStatus(403);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/admin/email-logs/' . $log->id . '/retry');

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthenticated_cannot_access_email_logs(): void
    {
        $response = $this->getJson('/api/v1/admin/email-logs');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/email-logs/statistics');
        $response->assertStatus(401);

        $response = $this->getJson('/api/v1/admin/email-logs/1');
        $response->assertStatus(401);

        $response = $this->postJson('/api/v1/admin/email-logs/1/retry');
        $response->assertStatus(401);
    }

    /** @test */
    public function test_email_logs_pagination_respects_per_page(): void
    {
        // Create additional logs to test pagination
        for ($i = 0; $i < 10; $i++) {
            EmailLog::create([
                'student_id' => $this->student->id,
                'parent_id' => $this->parent->id,
                'recipient_email' => 'parent@test.com',
                'subject' => 'Test Email ' . $i,
                'body' => 'Body ' . $i,
                'type' => 'system',
                'status' => 'sent',
                'sent_at' => now(),
            ]);
        }

        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/email-logs?per_page=5');

        $response->assertStatus(200);
        $response->assertJsonPath('meta.per_page', 5);
        $response->assertJsonPath('meta.total', 13);
    }
}
