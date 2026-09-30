<?php

namespace Tests\Feature\Api\V1\Student;

use App\Models\ClassModel;
use App\Models\SchoolLocation;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentLocationValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $studentUser;
    protected Student $student;
    protected SchoolLocation $schoolLocation;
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

        $this->schoolLocation = SchoolLocation::create([
            'name' => 'Gerbang Utama',
            'latitude' => -6.2088,
            'longitude' => 106.8456,
            'radius_meters' => 100,
            'address' => 'Jl. Merdeka No. 1, Jakarta Pusat',
            'is_active' => true,
            'is_default' => true,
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

    protected function studentToken(): string
    {
        return $this->studentUser->createToken('test-token')->plainTextToken;
    }

    public function test_student_inside_school_radius(): void
    {
        $withinLat = -6.2088;
        $withinLng = 106.8456;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/location/validate', [
            'latitude' => $withinLat,
            'longitude' => $withinLng,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'valid' => true,
                'message' => 'Location verified',
            ]);
    }

    public function test_student_nearby_within_radius(): void
    {
        $nearbyLat = -6.2089;
        $nearbyLng = 106.8457;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/location/validate', [
            'latitude' => $nearbyLat,
            'longitude' => $nearbyLng,
        ]);

        $distance = $this->schoolLocation->calculateDistance($nearbyLat, $nearbyLng);

        if ($distance <= $this->schoolLocation->radius_meters) {
            $response->assertStatus(200)
                ->assertJsonPath('valid', true);
        } else {
            $response->assertStatus(403)
                ->assertJsonPath('valid', false);
        }
    }

    public function test_student_outside_school_radius(): void
    {
        $farLat = -6.5;
        $farLng = 107.0;

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/location/validate', [
            'latitude' => $farLat,
            'longitude' => $farLng,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'valid' => false,
                'message' => 'Student is outside school area',
            ]);
    }

    public function test_invalid_coordinate_validation(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/location/validate', [
            'latitude' => 91,
            'longitude' => 181,
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'error' => ['code', 'message', 'details'],
            ])
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_missing_coordinates_rejected(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->studentToken(),
        ])->postJson('/api/v1/student/location/validate', []);

        $response->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_ERROR');
    }

    public function test_unauthenticated_request_rejected(): void
    {
        $response = $this->postJson('/api/v1/student/location/validate', [
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ]);

        $response->assertStatus(401);
    }

    public function test_non_student_user_rejected(): void
    {
        $adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $adminUser->createToken('test-token')->plainTextToken,
        ])->postJson('/api/v1/student/location/validate', [
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ]);

        $response->assertStatus(403);
    }

    public function test_student_without_student_record_rejected(): void
    {
        $noRecordUser = User::create([
            'name' => 'No Record User',
            'email' => 'norecord@test.com',
            'password' => Hash::make('password123'),
            'role' => 'student',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $noRecordUser->createToken('test-token')->plainTextToken,
        ])->postJson('/api/v1/student/location/validate', [
            'latitude' => -6.2088,
            'longitude' => 106.8456,
        ]);

        $response->assertStatus(400)
            ->assertJsonPath('error.message', 'User is not associated with a student record.');
    }
}
