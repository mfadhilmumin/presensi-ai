<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use App\Services\AiServiceClient;
use App\Exceptions\AiServiceException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentRegistrationTest extends TestCase
{
    use RefreshDatabase;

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
    }

    protected function validPayload(): array
    {
        return [
            'name' => 'Ahmad Siswa',
            'nis' => '24010001',
            'gender' => 'male',
            'class_id' => $this->class->id,
            'parent_email' => 'ortu.ahmad@test.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'face_image' => base64_encode(random_bytes(512)),
        ];
    }

    public function test_student_registration_success(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.001),
                    'dimension' => 512,
                    'quality_score' => 0.85,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'student' => [
                        'id', 'nis', 'nisn', 'gender', 'status',
                        'class' => ['id', 'name'],
                        'user' => ['id', 'name', 'email', 'role'],
                    ],
                    'face_enrollment' => [
                        'success', 'status', 'message',
                        'student_id', 'embedding_id', 'quality_score',
                        'dimension',
                    ],
                ],
                'meta' => ['message'],
            ]);

        $response->assertJsonPath('data.student.nis', '24010001');
        $response->assertJsonPath('data.student.user.role', 'student');
        $response->assertJsonPath('data.student.user.name', 'Ahmad Siswa');
        $response->assertJsonPath('data.face_enrollment.success', true);
        $response->assertJsonPath('data.face_enrollment.quality_score', 0.85);
        $response->assertJsonPath('meta.message', 'Student registration completed successfully.');

        $this->assertDatabaseHas('users', [
            'name' => 'Ahmad Siswa',
            'email' => '24010001@student.sch.id',
            'role' => 'student',
        ]);

        $this->assertDatabaseHas('students', [
            'nis' => '24010001',
            'class_id' => $this->class->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('parents', [
            'email' => 'ortu.ahmad@test.com',
        ]);

        $this->assertDatabaseHas('face_embeddings', [
            'quality_score' => 0.85,
            'is_active' => true,
        ]);
    }

    public function test_student_registration_creates_parent_if_not_exists(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.001),
                    'dimension' => 512,
                    'quality_score' => 0.90,
                    'face_count' => 1,
                    'model_version' => 'test',
                ]);
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(201);

        $parent = StudentParent::where('email', 'ortu.ahmad@test.com')->first();
        $this->assertNotNull($parent);
        $this->assertEquals('Orang Tua Ahmad Siswa', $parent->name);
    }

    public function test_student_registration_validation_errors(): void
    {
        $response = $this->postJson('/api/v1/register', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.name.0', 'Nama siswa wajib diisi.')
            ->assertJsonPath('error.details.nis.0', 'NIS wajib diisi.')
            ->assertJsonPath('error.details.gender.0', 'Jenis kelamin wajib diisi.')
            ->assertJsonPath('error.details.class_id.0', 'Kelas wajib dipilih.')
            ->assertJsonPath('error.details.parent_email.0', 'Email orang tua wajib diisi.')
            ->assertJsonPath('error.details.password.0', 'Password wajib diisi.')
            ->assertJsonPath('error.details.face_image.0', 'Gambar wajah wajib diunggah.');
    }

    public function test_student_registration_duplicate_nis(): void
    {
        Student::create([
            'user_id' => User::create([
                'name' => 'Existing Student',
                'email' => 'existing@test.com',
                'password' => bcrypt('password123'),
                'role' => 'student',
            ])->id,
            'class_id' => $this->class->id,
            'nis' => '24010001',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.nis.0', 'NIS sudah terdaftar.');
    }

    public function test_student_registration_invalid_class(): void
    {
        $payload = array_merge($this->validPayload(), ['class_id' => 999]);

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.class_id.0', 'Kelas yang dipilih tidak ditemukan.');
    }

    public function test_student_registration_invalid_parent_email(): void
    {
        $payload = array_merge($this->validPayload(), ['parent_email' => 'not-an-email']);

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.parent_email.0', 'Email orang tua harus berupa email yang valid.');
    }

    public function test_student_registration_invalid_gender(): void
    {
        $payload = array_merge($this->validPayload(), ['gender' => 'other']);

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.details.gender.0', 'Jenis kelamin harus male atau female.');
    }

    public function test_face_embedding_success(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.002),
                    'dimension' => 512,
                    'quality_score' => 0.92,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(201);

        $embedding = FaceEmbedding::where('student_id', $response->json('data.student.id'))->first();
        $this->assertNotNull($embedding);
        $this->assertEquals(512, count($embedding->getEmbeddingArray()));
        $this->assertEquals(0.92, (float) $embedding->quality_score);
        $this->assertTrue($embedding->is_active);
        $this->assertEquals(1, $embedding->enrollment_count);
        $this->assertNotNull($embedding->enrolled_at);
    }

    public function test_face_embedding_no_face_detected(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => [],
                    'dimension' => 512,
                    'quality_score' => 0.0,
                    'face_count' => 0,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->assertDatabaseMissing('users', [
            'email' => '24010001@student.sch.id',
        ]);

        $this->assertDatabaseMissing('students', [
            'nis' => '24010001',
        ]);

        $this->assertDatabaseMissing('parents', [
            'email' => 'ortu.ahmad@test.com',
        ]);

        $this->assertFalse(
            FaceEmbedding::whereHas('student', fn ($query) => $query->where('nis', '24010001'))->exists()
        );
    }

    public function test_face_embedding_failure_handling(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andThrow(new AiServiceException(
                    'Cannot connect to AI service.',
                    'AI_SERVICE_UNAVAILABLE',
                    503
                ));
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(503)
            ->assertJson([
                'error' => [
                    'code' => 'AI_SERVICE_UNAVAILABLE',
                    'message' => 'Cannot connect to AI service.',
                    'details' => [
                        'response_body' => null,
                    ],
                ],
            ]);

        $this->assertDatabaseMissing('users', [
            'email' => '24010001@student.sch.id',
        ]);

        $this->assertDatabaseMissing('students', [
            'nis' => '24010001',
        ]);

        $this->assertDatabaseMissing('parents', [
            'email' => 'ortu.ahmad@test.com',
        ]);

        $this->assertFalse(
            FaceEmbedding::whereHas('student', fn ($query) => $query->where('nis', '24010001'))->exists()
        );
    }

    public function test_face_embedding_low_quality_returns_validation_error(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.001),
                    'dimension' => 512,
                    'quality_score' => 0.30,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR')
            ->assertJsonPath('error.message', 'Kualitas wajah terlalu rendah. Silakan ambil foto ulang dengan pencahayaan lebih baik.');

        $this->assertDatabaseMissing('users', [
            'email' => '24010001@student.sch.id',
        ]);

        $this->assertDatabaseMissing('students', [
            'nis' => '24010001',
        ]);

        $this->assertDatabaseMissing('parents', [
            'email' => 'ortu.ahmad@test.com',
        ]);

        $this->assertFalse(
            FaceEmbedding::whereHas('student', fn ($query) => $query->where('nis', '24010001'))->exists()
        );
    }

    public function test_face_embedding_rejects_all_zero_vector(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 512, 0.0),
                    'dimension' => 512,
                    'quality_score' => 0.90,
                    'face_count' => 1,
                    'model_version' => 'test',
                ]);
        });

        $response = $this->postJson('/api/v1/register', $this->validPayload());

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $this->assertDatabaseMissing('users', [
            'email' => '24010001@student.sch.id',
            'role' => 'student',
        ]);

        $this->assertDatabaseMissing('students', [
            'nis' => '24010001',
        ]);

        $this->assertDatabaseMissing('parents', [
            'email' => 'ortu.ahmad@test.com',
        ]);

        $this->assertFalse(
            FaceEmbedding::whereHas('student', fn ($query) => $query->where('nis', '24010001'))->exists()
        );
    }
}
