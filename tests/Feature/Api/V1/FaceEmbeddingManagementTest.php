<?php

namespace Tests\Feature\Api\V1;

use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FaceEmbeddingManagementTest extends TestCase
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

        // Create an active embedding for the student
        FaceEmbedding::create([
            'student_id' => $this->student->id,
            'embedding' => array_fill(0, 512, 0.1),
            'quality_score' => 0.85,
            'enrollment_count' => 1,
            'is_active' => true,
            'enrolled_at' => now(),
        ]);
    }

    /** @test */
    public function test_admin_toggle_active_success(): void
    {
        // Initially active, toggle should deactivate
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'action' => 'toggle',
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'student_id', 'is_active', 'quality_score', 'enrollment_count'],
                'meta' => ['message'],
            ]);

        $this->assertDatabaseHas('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => false,
        ]);

        $response->assertJsonPath('data.is_active', false);
        $response->assertJsonPath('meta.message', 'Face embedding deactivated.');
    }

    /** @test */
    public function test_admin_deactivate_embedding_success(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'is_active' => false,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => false,
        ]);

        $response->assertJsonPath('data.is_active', false);
    }

    /** @test */
    public function test_admin_activate_embedding_success(): void
    {
        // First deactivate
        $embedding = FaceEmbedding::where('student_id', $this->student->id)->first();
        $embedding->update(['is_active' => false]);

        // Then activate via API
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'is_active' => true,
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => true,
        ]);

        $response->assertJsonPath('data.is_active', true);
        $response->assertJsonPath('meta.message', 'Face embedding activated.');
    }

    /** @test */
    public function test_admin_toggle_with_action_activate(): void
    {
        // First deactivate
        $embedding = FaceEmbedding::where('student_id', $this->student->id)->first();
        $embedding->update(['is_active' => false]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'action' => 'activate',
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_active', true);
    }

    /** @test */
    public function test_admin_toggle_with_action_deactivate(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'action' => 'deactivate',
            ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_active', false);
    }

    /** @test */
    public function test_student_cannot_access_face_embedding_management(): void
    {
        $response = $this->actingAs($this->studentUser, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'is_active' => false,
            ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function test_unauthorized_cannot_access_face_embedding_management(): void
    {
        $response = $this->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
            'is_active' => false,
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function test_reset_embedding_success(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'action' => 'reset',
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'student_id', 'is_active', 'quality_score', 'enrollment_count'],
                'meta' => ['message'],
            ]);

        $this->assertDatabaseHas('face_embeddings', [
            'student_id' => $this->student->id,
            'is_active' => false,
            'quality_score' => 0,
            'enrollment_count' => 0,
        ]);

        $response->assertJsonPath('data.is_active', false);
        $response->assertJsonPath('meta.message', 'Face embedding has been reset. Student can re-enroll.');
    }

    /** @test */
    public function test_embedding_vector_not_exposed_in_response(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'action' => 'toggle',
            ]);

        $response->assertStatus(200);

        // The response should not contain the "embedding" field (vector data)
        $response->assertJsonMissingPath('data.embedding');
        $response->assertJsonMissingPath('data.embedding_vector');
    }

    /** @test */
    public function test_toggle_nonexistent_embedding_returns_404(): void
    {
        // Create a student without any face embedding
        $studentUser = User::create([
            'name' => 'No Face Student',
            'email' => 'noface@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $studentNoFace = Student::create([
            'user_id' => $studentUser->id,
            'class_id' => $this->class->id,
            'nis' => '9999999999',
            'nisn' => '999999999999',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $studentNoFace->id . '/face-embedding', [
                'is_active' => false,
            ]);

        $response->assertStatus(404)
            ->assertJsonPath('error.code', 'NOT_FOUND')
            ->assertJsonPath('error.message', 'No face embedding found for this student.');
    }

    /** @test */
    public function test_toggle_default_action_when_no_params(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', []);

        $response->assertStatus(200);
        $response->assertJsonPath('data.is_active', false);
        $response->assertJsonPath('meta.message', 'Face embedding deactivated.');
    }

    /** @test */
    public function test_face_embedding_resource_structure(): void
    {
        $response = $this->actingAs($this->admin, 'sanctum')
            ->patchJson('/api/v1/admin/students/' . $this->student->id . '/face-embedding', [
                'is_active' => false,
            ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'student_id',
                    'is_active',
                    'quality_score',
                    'enrollment_count',
                    'metadata',
                    'enrolled_at',
                    'created_at',
                    'updated_at',
                    'face_ready',
                ],
            ]);

        // Ensure embedding vector is NOT in the response
        $response->assertJsonMissingPath('data.embedding');
    }
}
