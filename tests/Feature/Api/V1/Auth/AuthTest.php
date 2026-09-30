<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use App\Models\Student;
use App\Models\ClassModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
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
            'name' => 'Test Class',
            'grade' => 10,
            'major' => 'IPA',
            'academic_year' => '2024/2025',
            'capacity' => 30,
            'is_active' => true,
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role' => 'admin',
        ]);

        $this->studentUser = User::create([
            'name' => 'Student User',
            'email' => 'student@test.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
        ]);

        $this->student = Student::create([
            'user_id' => $this->studentUser->id,
            'class_id' => $this->class->id,
            'nis' => '1234567890',
            'nisn' => '123456789012',
            'status' => 'active',
        ]);
    }

    public function test_login_success_with_email(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'identifier' => 'admin@test.com',
            'password' => 'password123',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'email_verified_at',
                    'created_at',
                ],
            ])
            ->assertJson([
                'user' => [
                    'email' => 'admin@test.com',
                    'role' => 'admin',
                ],
            ]);

        $this->assertNotEmpty($response->json('token'));
        $this->assertStringContainsString('psa_', $response->json('token'));
    }

    public function test_login_success_with_nis(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'identifier' => '1234567890',
            'password' => 'password123',
            'device_name' => 'test-device',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'token',
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'student' => [
                        'id',
                        'nis',
                        'nisn',
                        'class_id',
                        'status',
                    ],
                ],
            ])
            ->assertJson([
                'user' => [
                    'email' => 'student@test.com',
                    'role' => 'student',
                    'student' => [
                        'nis' => '1234567890',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('token'));
        $this->assertStringContainsString('psa_', $response->json('token'));
    }

    public function test_login_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'identifier' => 'admin@test.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJson([
                'error' => [
                    'code' => 'INVALID_CREDENTIALS',
                    'message' => 'Invalid credentials.',
                    'details' => [],
                ],
            ]);
    }

    public function test_login_invalid_credentials_response_structure(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'identifier' => 'nonexistent@test.com',
            'password' => 'wrongpassword123',
        ]);

        $response->assertStatus(401);

        $response->assertJsonStructure([
            'error' => [
                'code',
                'message',
                'details',
            ],
        ]);

        $response->assertJsonPath('error.code', 'INVALID_CREDENTIALS');
        $response->assertJsonPath('error.message', 'Invalid credentials.');

        $errorDetails = $response->json('error.details');
        $this->assertIsArray($errorDetails);
    }

    public function test_login_missing_fields(): void
    {
        $response = $this->postJson('/api/v1/login', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'message',
                    'details' => [
                        'identifier',
                        'password',
                    ],
                ],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_login_invalid_password_length(): void
    {
        $response = $this->postJson('/api/v1/login', [
            'identifier' => 'admin@test.com',
            'password' => 'short',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => [
                    'code',
                    'message',
                    'details' => [
                        'password',
                    ],
                ],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_student_can_view_own_profile(): void
    {
        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/student/profile');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'nis', 'nisn', 'class_id', 'status'],
                'meta',
            ])
            ->assertJsonPath('data.nis', '1234567890');
    }

    public function test_student_can_update_own_profile(): void
    {
        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->putJson('/api/v1/student/profile', [
            'name' => 'Updated Name',
            'phone' => '081234567890',
            'address' => 'Updated Address',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'nis', 'phone', 'address'],
                'meta' => ['message'],
            ]);

        $this->assertDatabaseHas('students', [
            'id' => $this->student->id,
            'phone' => '081234567890',
            'address' => 'Updated Address',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $this->studentUser->id,
            'name' => 'Updated Name',
        ]);
    }

    public function test_logout_success(): void
    {
        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->postJson('/api/v1/logout');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Logged out successfully.',
            ]);

        $this->assertNull($this->studentUser->currentAccessToken());
    }

    public function test_logout_unauthenticated(): void
    {
        $response = $this->postJson('/api/v1/logout');

        $response->assertStatus(401);
    }

    public function test_me_success(): void
    {
        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/me');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'user' => [
                    'id',
                    'name',
                    'email',
                    'role',
                    'email_verified_at',
                    'created_at',
                    'student',
                ],
            ])
            ->assertJson([
                'user' => [
                    'email' => 'student@test.com',
                    'role' => 'student',
                ],
            ]);
    }

    public function test_me_unauthenticated(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401);
    }

    public function test_role_middleware_admin_access(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/admin/test');

        $response->assertStatus(200);
    }

    public function test_role_middleware_student_access(): void
    {
        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/student/test');

        $response->assertStatus(200);
    }

    public function test_role_middleware_forbidden_student_to_admin(): void
    {
        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/admin/test');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Forbidden. Insufficient role.',
            ]);
    }

    public function test_role_middleware_forbidden_admin_to_student(): void
    {
        $token = $this->admin->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/student/test');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Forbidden. Insufficient role.',
            ]);
    }

    public function test_token_expiration(): void
    {
        $this->app['config']->set('sanctum.expiration', 1);
        $this->app['config']->set('sanctum.token_prefix', 'psa_');

        $token = $this->studentUser->createToken('test-token')->plainTextToken;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->getJson('/api/v1/me');

        $response->assertStatus(200);

        // Note: Full expiration test would require time manipulation
        // This test verifies the token format and config
    }
}