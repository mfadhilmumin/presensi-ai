<?php

namespace Tests\Feature\Api\V1\Student;

use App\Models\ClassModel;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;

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
            'nis' => '24010001',
            'nisn' => '240100010001',
            'status' => 'active',
        ]);
    }

    protected function adminHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->admin->createToken('test-token')->plainTextToken,
        ];
    }

    protected function studentHeaders(): array
    {
        return [
            'Authorization' => 'Bearer ' . $this->studentUser->createToken('test-token')->plainTextToken,
        ];
    }

    // ============================================================
    // 1. Admin Authentication
    // ============================================================

    public function test_admin_can_access_student_management(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students');

        $response->assertStatus(200);
    }

    public function test_unauthenticated_user_rejected(): void
    {
        $response = $this->getJson('/api/v1/admin/students');

        $response->assertStatus(401);
    }

    public function test_student_role_rejected(): void
    {
        $response = $this->withHeaders($this->studentHeaders())
            ->getJson('/api/v1/admin/students');

        $response->assertStatus(403);
    }

    // ============================================================
    // 2. Student List Endpoint
    // ============================================================

    public function test_student_list_returns_paginated_structure(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'nis', 'nisn', 'status', 'user', 'class'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
                'links' => ['first', 'last', 'prev', 'next'],
            ])
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $this->student->id)
            ->assertJsonPath('data.0.nis', '24010001');
    }

    public function test_student_list_returns_empty_when_no_students(): void
    {
        Student::query()->delete();

        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students');

        $response->assertStatus(200)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    // ============================================================
    // 3. Student List Filtering
    // ============================================================

    public function test_search_parameter_works_by_name(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?search=Student');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.user.name', 'Student User');
    }

    public function test_search_parameter_works_by_nis(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?search=24010001');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nis', '24010001');
    }

    public function test_search_parameter_returns_empty_when_no_match(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?search=nonexistent');

        $response->assertStatus(200)
            ->assertJsonPath('meta.total', 0)
            ->assertJsonPath('data', []);
    }

    public function test_status_filter_works(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?status=active');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_status_filter_excludes_other_statuses(): void
    {
        $otherUser = User::create([
            'name' => 'Inactive Student',
            'email' => 'inactive@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        Student::create([
            'user_id' => $otherUser->id,
            'class_id' => $this->class->id,
            'nis' => '24010002',
            'nisn' => '240100020002',
            'status' => 'inactive',
        ]);

        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?status=active');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_class_filter_works(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?class_id=' . $this->class->id);

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.class_id', $this->class->id);
    }

    public function test_combined_filters_work(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->getJson('/api/v1/admin/students?class_id=' . $this->class->id . '&status=active&search=Student');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    // ============================================================
    // 4. Create Student Endpoint
    // ============================================================

    public function test_admin_can_create_student(): void
    {
        $data = [
            'name' => 'New Student',
            'email' => 'newstudent@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => '24010003',
            'nisn' => '240100030003',
            'parent_email' => 'parent@test.com',
            'status' => 'active',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/v1/admin/students', $data);

        $response->assertStatus(201);

        $this->assertDatabaseHas('students', [
            'nis' => '24010003',
            'nisn' => '240100030003',
        ]);

        $user = User::where('email', 'newstudent@test.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('student', $user->role);
    }

    public function test_create_student_requires_password(): void
    {
        $data = [
            'name' => 'New Student',
            'email' => 'newstudent2@test.com',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => '24010004',
            'nisn' => '240100040004',
            'parent_email' => 'parent2@test.com',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/v1/admin/students', $data);

        $response->assertStatus(422);
    }

    public function test_create_student_password_confirmation_mismatch(): void
    {
        $data = [
            'name' => 'New Student',
            'email' => 'newstudent3@test.com',
            'password' => 'password123',
            'password_confirmation' => 'differentpassword',
            'class_id' => $this->class->id,
            'nis' => '24010005',
            'nisn' => '240100050005',
            'parent_email' => 'parent3@test.com',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/v1/admin/students', $data);

        $response->assertStatus(422);
    }

    public function test_duplicate_student_data_rejected(): void
    {
        // Duplicate NIS
        $dataNis = [
            'name' => 'Duplicate NIS Student',
            'email' => 'duplicate_nis@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => $this->student->nis,
            'nisn' => '240100060006',
            'parent_email' => 'parent_nis@test.com',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/v1/admin/students', $dataNis);
        $response->assertStatus(422);

        // Duplicate NISN
        $dataNisn = [
            'name' => 'Duplicate NISN Student',
            'email' => 'duplicate_nisn@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => '24010007',
            'nisn' => $this->student->nisn,
            'parent_email' => 'parent_nisn@test.com',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/v1/admin/students', $dataNisn);
        $response->assertStatus(422);

        // Duplicate email
        $dataEmail = [
            'name' => 'Duplicate Email Student',
            'email' => $this->studentUser->email,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => '24010008',
            'nisn' => '240100080008',
            'parent_email' => 'parent_email@test.com',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->postJson('/api/v1/admin/students', $dataEmail);

        $response->assertStatus(201);

        $createdStudent = Student::where('nis', '24010008')->first();
        $this->assertNotNull($createdStudent);

        $createdUser = User::find($createdStudent->user_id);
        // Email was rewritten by StudentService to avoid duplicate
        $this->assertNotNull($createdUser);
        $this->assertNotEquals($this->studentUser->email, $createdUser->email);
    }

    public function test_student_role_cannot_create_student(): void
    {
        $data = [
            'name' => 'Forbidden Student',
            'email' => 'forbidden@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => '24010009',
            'nisn' => '240100090009',
            'parent_email' => 'parent_forbidden@test.com',
        ];

        $response = $this->withHeaders($this->studentHeaders())
            ->postJson('/api/v1/admin/students', $data);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_create_student(): void
    {
        $data = [
            'name' => 'Guest Student',
            'email' => 'guest@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'class_id' => $this->class->id,
            'nis' => '24010010',
            'nisn' => '240100100010',
            'parent_email' => 'parent_guest@test.com',
        ];

        $response = $this->postJson('/api/v1/admin/students', $data);

        $response->assertStatus(401);
    }

    // ============================================================
    // 5. Update Student Endpoint (PUT)
    // ============================================================

    public function test_admin_can_update_student(): void
    {
        $data = [
            'name' => 'Updated Student Name',
            'gender' => 'female',
            'address' => 'Jl. Baru No. 123',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->putJson('/api/v1/admin/students/' . $this->student->id, $data);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $this->student->id)
            ->assertJsonPath('data.user.name', 'Updated Student Name');

        $this->assertDatabaseHas('users', [
            'id' => $this->studentUser->id,
            'name' => 'Updated Student Name',
        ]);

        $this->assertDatabaseHas('students', [
            'id' => $this->student->id,
            'gender' => 'female',
            'address' => 'Jl. Baru No. 123',
        ]);
    }

    public function test_update_student_rejects_duplicate_nis(): void
    {
        $otherUser = User::create([
            'name' => 'Other Student',
            'email' => 'other@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $otherStudent = Student::create([
            'user_id' => $otherUser->id,
            'class_id' => $this->class->id,
            'nis' => '24010099',
            'nisn' => '240100990099',
            'status' => 'active',
        ]);

        $data = [
            'nis' => $otherStudent->nis,
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->putJson('/api/v1/admin/students/' . $this->student->id, $data);

        $response->assertStatus(422);
    }

    public function test_update_student_rejects_invalid_status(): void
    {
        $data = [
            'status' => 'unknown',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->putJson('/api/v1/admin/students/' . $this->student->id, $data);

        $response->assertStatus(422);
    }

    public function test_student_cannot_update_student(): void
    {
        $data = [
            'name' => 'Hacked Name',
        ];

        $response = $this->withHeaders($this->studentHeaders())
            ->putJson('/api/v1/admin/students/' . $this->student->id, $data);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_update_student(): void
    {
        $data = [
            'name' => 'Hacked Name',
        ];

        $response = $this->putJson('/api/v1/admin/students/' . $this->student->id, $data);

        $response->assertStatus(401);
    }

    // ============================================================
    // 6. Delete Student Endpoint (DELETE)
    // ============================================================

    public function test_admin_can_delete_student(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->deleteJson('/api/v1/admin/students/' . $this->student->id);

        $response->assertStatus(200);

        $this->assertSoftDeleted('students', [
            'id' => $this->student->id,
        ]);
    }

    public function test_student_cannot_delete_student(): void
    {
        $response = $this->withHeaders($this->studentHeaders())
            ->deleteJson('/api/v1/admin/students/' . $this->student->id);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_delete_student(): void
    {
        $response = $this->deleteJson('/api/v1/admin/students/' . $this->student->id);

        $response->assertStatus(401);
    }

    // ============================================================
    // 7. Update Student Status Endpoint (PATCH)
    // ============================================================

    public function test_admin_can_update_student_status(): void
    {
        $data = [
            'status' => 'inactive',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/status', $data);

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $this->student->id)
            ->assertJsonPath('data.status', 'inactive');

        $this->assertDatabaseHas('students', [
            'id' => $this->student->id,
            'status' => 'inactive',
        ]);
    }

    public function test_update_student_status_requires_status_field(): void
    {
        $response = $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/status', []);

        $response->assertStatus(422);
    }

    public function test_update_student_status_rejects_invalid_status(): void
    {
        $data = [
            'status' => 'unknown',
        ];

        $response = $this->withHeaders($this->adminHeaders())
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/status', $data);

        $response->assertStatus(422);
    }

    public function test_student_cannot_update_student_status(): void
    {
        $data = [
            'status' => 'inactive',
        ];

        $response = $this->withHeaders($this->studentHeaders())
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/status', $data);

        $response->assertStatus(403);
    }

    public function test_guest_cannot_update_student_status(): void
    {
        $data = [
            'status' => 'inactive',
        ];

        $response = $this->patchJson('/api/v1/admin/students/' . $this->student->id . '/status', $data);

        $response->assertStatus(401);
    }
}
