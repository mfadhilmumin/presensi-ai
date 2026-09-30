<?php

namespace Tests\Feature\Api\V1;

use App\Models\AttendanceQueue;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\User;
use App\Services\AiServiceClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected ClassModel $class;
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

        $this->session = AttendanceSession::create([
            'name' => 'Morning Check-in',
            'start_time' => '00:00:00',
            'end_time' => '23:59:59',
            'late_threshold_minutes' => 15,
            'class_id' => $this->class->id,
            'type' => 'check_in',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function test_enroll_face_success(): void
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

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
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
        ]);

        $embedding = FaceEmbedding::where('student_id', $this->student->id)->first();
        $this->assertTrue($embedding->is_active);
        $this->assertEquals(1, $embedding->enrollment_count);
    }

    /** @test */
    public function test_enroll_face_low_quality_returns_validation_error(): void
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

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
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

    /** @test */
    public function test_low_quality_embedding_cannot_verify_attendance(): void
    {
        $lowQualityUser = User::create([
            'name' => 'Low Quality Student',
            'email' => 'lowquality@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $student = Student::create([
            'user_id' => $lowQualityUser->id,
            'class_id' => $this->class->id,
            'nis' => '1234567891',
            'nisn' => '123456789013',
            'status' => 'active',
        ]);

        FaceEmbedding::create([
            'student_id' => $student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.30,
            'enrollment_count' => 1,
            'is_active' => false,
            'enrolled_at' => now(),
        ]);

        $response = $this->actingAs($lowQualityUser, 'sanctum')
            ->postJson('/api/v1/student/check-in', [
                'session_id' => $this->session->id,
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(201);

        $queue = AttendanceQueue::where('student_id', $student->id)->first();
        $this->assertNotNull($queue);
        $this->assertEquals('failed', $queue->status);
        $this->assertStringContainsString('no enrolled face embedding', $queue->error_message ?? '');

        $activeEmbedding = FaceEmbedding::where('student_id', $student->id)->where('is_active', true)->first();
        $this->assertNull($activeEmbedding);
    }

    /** @test */
    public function test_enroll_face_no_face_detected(): void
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

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    /** @test */
    public function test_enroll_face_validation_error(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', []);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ]);
    }

    /** @test */
    public function test_face_status_not_enrolled(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/student/face/status');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'student_id' => $this->student->id,
                    'face_registered' => false,
                    'face_ready' => false,
                    'enrollment_count' => 0,
                ],
            ]);
    }

    /** @test */
    public function test_face_status_enrolled(): void
    {
        FaceEmbedding::create([
            'student_id' => $this->student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.85,
            'enrollment_count' => 1,
            'is_active' => true,
            'enrolled_at' => now(),
        ]);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->getJson('/api/v1/student/face/status');

        $response->assertStatus(200)
            ->assertJson([
                'data' => [
                    'student_id' => $this->student->id,
                    'face_registered' => true,
                    'face_ready' => true,
                    'enrollment_count' => 1,
                    'is_active' => true,
                ],
            ]);
    }

    /** @test */
    public function test_check_in_creates_provisional_record_with_face_image(): void
    {
        // Seed a face embedding so the queue job has reference data
        FaceEmbedding::create([
            'student_id' => $this->student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.85,
            'enrollment_count' => 1,
            'is_active' => true,
            'enrolled_at' => now(),
        ]);

        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('verifyFace')
                ->once()
                ->andReturn([
                    'matched' => true,
                    'similarity' => 0.92,
                    'liveness_score' => 0.95,
                    'liveness_passed' => true,
                    'face_detected' => true,
                    'face_count' => 1,
                    'face_quality' => 0.90,
                    'processing_time_ms' => 120,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/check-in', [
                'session_id' => $this->session->id,
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(201);

        // The record should start as 'provisional', then be updated to 'present'
        $record = AttendanceRecord::where('student_id', $this->student->id)->first();
        $this->assertNotNull($record);
        $this->assertEquals('present', $record->status);
        $this->assertEquals(0.92, (float) $record->face_similarity);
    }

    /** @test */
    public function test_check_in_without_face_image_creates_immediate_status(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/check-in', [
                'session_id' => $this->session->id,
            ]);

        $response->assertStatus(201);

        $record = AttendanceRecord::where('student_id', $this->student->id)->first();
        $this->assertNotNull($record);
        $this->assertContains($record->status, ['present', 'late']);
    }

    /** @test */
    public function test_enroll_face_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/student/face/enroll', [
            'face_image' => base64_encode(random_bytes(1024)),
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function test_enroll_face_rejects_all_zero_embedding(): void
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

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $response->assertJsonPath('error.message', function ($msg) {
            return is_string($msg) && str_contains($msg, 'all zeros');
        });

        $this->assertDatabaseMissing('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => true,
        ]);
    }

    /** @test */
    public function test_enroll_face_rejects_wrong_dimension_embedding(): void
    {
        $this->mock(AiServiceClient::class, function ($mock) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => array_fill(0, 256, 0.1),
                    'dimension' => 256,
                    'quality_score' => 0.85,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $response->assertJsonPath('error.message', function ($msg) {
            return is_string($msg) && str_contains($msg, 'dimension mismatch');
        });
    }

    /** @test */
    public function test_enroll_face_rejects_nan_embedding_values(): void
    {
        $embedding = array_fill(0, 511, 0.1);
        $embedding[] = NAN;

        $this->mock(AiServiceClient::class, function ($mock) use ($embedding) {
            $mock->shouldReceive('extractEmbedding')
                ->once()
                ->andReturn([
                    'embedding' => $embedding,
                    'dimension' => 512,
                    'quality_score' => 0.85,
                    'face_count' => 1,
                    'model_version' => 'insightface_buffalo_l',
                ]);
        });

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');

        $response->assertJsonPath('error.message', function ($msg) {
            return is_string($msg) && (str_contains($msg, 'non-numeric') || str_contains($msg, 'invalid'));
        });
    }

    /** @test */
    public function test_ai_service_disabled_throws_exception(): void
    {
        config(['ai.enabled' => false]);

        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->postJson('/api/v1/student/face/enroll', [
                'face_image' => base64_encode(random_bytes(1024)),
            ]);

        $response->assertStatus(503);
    }
}
