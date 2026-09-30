<?php

namespace Tests\Feature\Api\V1;

use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\User;
use App\Services\AiServiceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminFaceEnrollmentTest extends TestCase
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
    }

    /** @test */
    public function test_admin_enroll_face_success(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.1),
                    'dimension' => 512,
                    'quality_score' => 0.85,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'student' => ['id', 'nis'],
                    'enrollment' => [
                        'success', 'status', 'message', 'student_id',
                        'embedding_id', 'quality_score', 'dimension',
                    ],
                ],
                'meta' => ['message'],
            ]);

        $this->assertDatabaseHas('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => true,
        ]);

        $embedding = FaceEmbedding::where('student_id', $this->student->id)->first();
        $this->assertTrue($embedding->is_active);
        $this->assertEquals(1, $embedding->enrollment_count);
    }

    /** @test */
    public function test_admin_enroll_face_updates_existing_embedding(): void
    {
        FaceEmbedding::create([
            'student_id' => $this->student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.30,
            'enrollment_count' => 1,
            'is_active' => false,
            'enrolled_at' => now(),
        ]);

        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.1),
                    'dimension' => 512,
                    'quality_score' => 0.90,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(2048)),
            ]);

        $response->assertStatus(200);

        $embedding = FaceEmbedding::where('student_id', $this->student->id)->first();
        $this->assertTrue($embedding->is_active);
        $this->assertEquals(2, $embedding->enrollment_count);
        $this->assertEquals(0.900, (float) $embedding->quality_score);
    }

    /** @test */
    public function test_student_cannot_access_admin_enroll(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_admin_enroll_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
            'face_image' => base64_encode(random_bytes(1024)),
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function test_admin_enroll_validation_error_missing_image(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.face_image.0', 'Face image is required.');
    }

    /** @test */
    public function test_admin_enroll_invalid_image_rejected(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => 'this-is-not-valid-base64-image!!!',
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_admin_enroll_with_data_url_format(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.1),
                    'dimension' => 512,
                    'quality_score' => 0.85,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $dataUrl = 'data:image/png;base64,' . base64_encode(random_bytes(1024));

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => $dataUrl,
            ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function test_admin_enroll_ai_service_disabled(): void
    {
        config(['ai.enabled' => false]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(503)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'AI_SERVICE_DISABLED');
    }

    /** @test */
    public function test_admin_enroll_ai_service_failure(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andThrow(new \App\Exceptions\AiServiceException(
                    'AI service internal error.',
                    'AI_SERVICE_INTERNAL_ERROR',
                    502
                ));
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(502)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'AI_SERVICE_INTERNAL_ERROR');
    }

    /** @test */
    public function test_admin_enroll_no_face_detected(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => [],
                    'dimension' => 0,
                    'quality_score' => 0.0,
                    'face_count' => 0,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_admin_enroll_low_quality_returns_validation_error(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.1),
                    'dimension' => 512,
                    'quality_score' => 0.30,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->admin, 'sanctum')
            ->postJson('/api/v1/admin/students/' . $this->student->id . '/face-enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Kualitas wajah terlalu rendah. Silakan ambil foto ulang dengan pencahayaan lebih baik.');

        $this->assertDatabaseMissing('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => true,
        ]);
    }
}
