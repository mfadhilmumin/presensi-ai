<?php

namespace Database\Seeders;

use App\Models\AttendanceSession;
use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\SchoolLocation;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSchoolLocation();
        $this->seedClass();
        $this->seedParent();
        $this->seedUser();
        $this->seedStudent();
        $this->seedFaceEmbedding();
        $this->seedAttendanceSession();
    }

    protected function seedSchoolLocation(): void
    {
        SchoolLocation::updateOrCreate(
            ['name' => 'Gerbang Utama'],
            [
                'latitude' => -6.2088,
                'longitude' => 106.8456,
                'radius_meters' => 100,
                'address' => 'Jl. Merdeka No. 1, Jakarta Pusat',
                'is_active' => true,
                'is_default' => true,
            ]
        );

        SchoolLocation::updateOrCreate(
            ['name' => 'Gerbang Belakang'],
            [
                'latitude' => -6.2100,
                'longitude' => 106.8440,
                'radius_meters' => 80,
                'address' => 'Jl. Sudirman No. 50, Jakarta Pusat',
                'is_active' => true,
                'is_default' => false,
            ]
        );

        SchoolLocation::updateOrCreate(
            ['name' => 'Gerbang Samping'],
            [
                'latitude' => -6.2075,
                'longitude' => 106.8470,
                'radius_meters' => 60,
                'address' => 'Jl. Thamrin No. 100, Jakarta Pusat',
                'is_active' => true,
                'is_default' => false,
            ]
        );
    }

    protected function seedClass(): void
    {
        $class = ClassModel::where('name', 'X IPA 1')->first();
        if (! $class) {
            ClassModel::create([
                'name' => 'X IPA 1',
                'grade' => 'X',
                'major' => 'IPA',
                'academic_year' => '2024/2025',
                'homeroom_teacher_id' => 2,
                'capacity' => 36,
                'is_active' => true,
            ]);
        }
    }

    protected function seedParent(): void
    {
        StudentParent::updateOrCreate(
            ['email' => 'demo.parent@gmail.com'],
            [
                'name' => 'Orang Tua Demo Student',
                'phone' => '081234567999',
                'address' => 'Jl. Demo No. 1, Jakarta',
                'relationship' => 'father',
                'is_primary' => true,
            ]
        );
    }

    protected function seedUser(): void
    {
        User::updateOrCreate(
            ['email' => 'demo.student@student.sch.id'],
            [
                'name' => 'Demo Student',
                'password' => Hash::make('password123'),
                'role' => 'student',
                'email_verified_at' => now(),
            ]
        );
    }

    protected function seedStudent(): void
    {
        $user = User::where('email', 'demo.student@student.sch.id')->first();
        $class = ClassModel::where('name', 'X IPA 1')->where('is_active', true)->first();
        $parent = StudentParent::where('email', 'demo.parent@gmail.com')->first();

        if (! $user || ! $class || ! $parent) {
            return;
        }

        Student::updateOrCreate(
            ['nis' => '9999999'],
            [
                'user_id' => $user->id,
                'class_id' => $class->id,
                'parent_id' => $parent->id,
                'nisn' => '9999999999',
                'birth_date' => '2008-01-01',
                'gender' => 'male',
                'address' => 'Jl. Demo No. 1, Jakarta',
                'phone' => '081234567999',
                'enrollment_date' => now()->toDateString(),
                'status' => 'active',
            ]
        );
    }

    protected function seedFaceEmbedding(): void
    {
        $student = Student::where('nis', '9999999')->first();
        if (! $student) {
            return;
        }

        $embedding = [];
        for ($i = 0; $i < 512; $i++) {
            $embedding[] = round(mt_rand(-1000, 1000) / 1000, 4);
        }

        FaceEmbedding::updateOrCreate(
            ['student_id' => $student->id],
            [
                'embedding' => '[' . implode(',', $embedding) . ']',
                'quality_score' => 0.888,
                'enrollment_count' => 1,
                'is_active' => true,
                'enrolled_at' => now(),
                'metadata' => [
                    'status' => 'demo',
                    'generated_at' => now()->toIso8601String(),
                ],
            ]
        );
    }

    protected function seedAttendanceSession(): void
    {
        $now = now();
        $class = ClassModel::where('name', 'X IPA 1')->where('is_active', true)->first();

        AttendanceSession::updateOrCreate(
            ['name' => 'Presensi Pagi', 'type' => 'check_in', 'class_id' => null],
            [
                'start_time' => $now->copy()->subMinutes(30)->format('Y-m-d H:i:s'),
                'end_time' => $now->copy()->addMinutes(60)->format('Y-m-d H:i:s'),
                'late_threshold_minutes' => 15,
                'is_active' => true,
            ]
        );

        if ($class) {
            AttendanceSession::updateOrCreate(
                ['name' => 'Presensi Pagi - X IPA 1', 'type' => 'check_in', 'class_id' => $class->id],
                [
                    'start_time' => $now->copy()->subMinutes(25)->format('Y-m-d H:i:s'),
                    'end_time' => $now->copy()->addMinutes(65)->format('Y-m-d H:i:s'),
                    'late_threshold_minutes' => 15,
                    'is_active' => true,
                ]
            );
        }
    }
}
