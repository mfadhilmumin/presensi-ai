<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\SchoolProfile;
use App\Models\AttendanceSetting;
use App\Models\ClassModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_can_view_school_profile_creates_default(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/settings/school-profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'logo', 'address', 'created_at', 'updated_at'],
                'meta' => [],
            ])
            ->assertJsonPath('data.name', '')
            ->assertJsonPath('data.logo', null)
            ->assertJsonPath('data.address', null);

        $this->assertDatabaseCount('school_profiles', 1);
    }

    public function test_admin_can_update_school_profile(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/school-profile', [
                'name' => 'MAN 3 Bone',
                'logo' => 'logo.png',
                'address' => 'Jl. Test No. 123',
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'name', 'logo', 'address', 'created_at', 'updated_at'],
                'meta' => ['message'],
            ])
            ->assertJsonPath('data.name', 'MAN 3 Bone')
            ->assertJsonPath('data.logo', 'logo.png')
            ->assertJsonPath('data.address', 'Jl. Test No. 123')
            ->assertJsonPath('meta.message', 'School profile updated successfully.');

        $this->assertDatabaseHas('school_profiles', [
            'name' => 'MAN 3 Bone',
            'logo' => 'logo.png',
            'address' => 'Jl. Test No. 123',
        ]);
    }

    public function test_admin_can_view_attendance_setting_creates_default(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/v1/admin/settings/attendance');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'entry_time', 'late_limit', 'exit_time', 'created_at', 'updated_at'],
                'meta' => [],
            ])
            ->assertJsonPath('data.entry_time', '07:00')
            ->assertJsonPath('data.late_limit', '07:30')
            ->assertJsonPath('data.exit_time', '15:00');

        $this->assertDatabaseCount('attendance_settings', 1);
    }

    public function test_admin_can_update_attendance_setting(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/attendance', [
                'entry_time' => '07:00',
                'late_limit' => '07:15',
                'exit_time' => '14:30',
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'entry_time', 'late_limit', 'exit_time', 'created_at', 'updated_at'],
                'meta' => ['message'],
            ])
            ->assertJsonPath('data.entry_time', '07:00')
            ->assertJsonPath('data.late_limit', '07:15')
            ->assertJsonPath('data.exit_time', '14:30')
            ->assertJsonPath('meta.message', 'Attendance setting updated successfully.');

        $this->assertDatabaseHas('attendance_settings', [
            'entry_time' => '07:00:00',
            'late_limit' => '07:15',
            'exit_time' => '14:30',
        ]);
    }

    public function test_student_cannot_access_school_profile(): void
    {
        $student = User::factory()->create(['role' => 'student']);

        $response = $this->actingAs($student, 'sanctum')
            ->getJson('/api/v1/admin/settings/school-profile');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_cannot_access_school_profile(): void
    {
        $response = $this->getJson('/api/v1/admin/settings/school-profile');
        $response->assertStatus(401);
    }

    public function test_school_profile_validation_errors(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/school-profile', [
                'name' => '',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_guest_can_list_active_classes_for_registration(): void
    {
        ClassModel::create([
            'name' => 'X IPA 1',
            'grade' => 'X',
            'academic_year' => '2024/2025',
        ]);
        ClassModel::create([
            'name' => 'XI IPS 2',
            'grade' => 'XI',
            'academic_year' => '2024/2025',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/school-classes');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [['id', 'name']],
                'meta' => ['count'],
            ])
            ->assertJsonPath('meta.count', 1)
            ->assertJsonPath('data.0.name', 'X IPA 1')
            ->assertJsonMissing(['grade'])
            ->assertJsonMissing(['capacity'])
            ->assertJsonMissing(['academic_year']);
    }

    public function test_guest_school_classes_returns_empty_list_when_no_active_class(): void
    {
        $response = $this->getJson('/api/v1/school-classes');

        $response->assertStatus(200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.count', 0);
    }

    public function test_attendance_setting_validation_errors(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->putJson('/api/v1/admin/settings/attendance', [
                'entry_time' => 'invalid',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }
}