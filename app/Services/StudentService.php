<?php

namespace App\Services;

use App\Models\ClassModel;
use App\Models\FaceEmbedding;
use App\Models\Student;
use App\Models\StudentParent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentService
{
    /**
     * Create a new student with full registration workflow.
     *
     * @param array $data Validated request data
     * @return Student
     *
     * @throws \Illuminate\Database\QueryException
     * @throws \Exception
     */
    public function register(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            // Step 1: Resolve or create parent
            $parent = $this->resolveParent($data['parent_email'], $data['name'], $data['parent_phone'] ?? null);

            // Step 2: Resolve class
            $class = ClassModel::where('id', $data['class_id'])
                ->where('is_active', true)
                ->firstOrFail();

            // Step 3: Create user account
            $user = $this->createUserAccount($data);

            // Step 4: Create student record
            $student = Student::create([
                'user_id' => $user->id,
                'class_id' => $class->id,
                'parent_id' => $parent->id,
                'nis' => $data['nis'],
                'nisn' => $data['nisn'] ?? null,
                'birth_date' => $data['birth_date'] ?? null,
                'gender' => $data['gender'] ?? null,
                'address' => $data['address'] ?? null,
                'phone' => $data['phone'] ?? null,
                'enrollment_date' => $data['enrollment_date'] ?? now()->toDateString(),
                'status' => $data['status'] ?? 'active',
            ]);

            // Step 5: Prepare face registration placeholder
            $this->prepareFaceRegistration($student);

            return $student->load(['user', 'class', 'parent']);
        });
    }

    /**
     * Update an existing student record.
     */
    public function update(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data) {
            // Update user if name changed
            if (isset($data['name'])) {
                $student->user->update(['name' => $data['name']]);
            }

            // Update student fields
            $student->update(Arr::only($data, [
                'nis', 'nisn', 'birth_date', 'gender',
                'address', 'phone', 'enrollment_date', 'status',
            ]));

            // Update class if provided
            if (isset($data['class_id'])) {
                $class = ClassModel::where('id', $data['class_id'])
                    ->where('is_active', true)
                    ->firstOrFail();
                $student->class_id = $class->id;
                $student->save();
            }

            // Update parent if email provided
            if (isset($data['parent_email'])) {
                $parent = $this->resolveParent($data['parent_email'], $data['name'] ?? $student->user->name, $data['parent_phone'] ?? null);
                $student->parent_id = $parent->id;
                $student->save();
            }

            return $student->load(['user', 'class', 'parent']);
        });
    }

    /**
     * Update student status only.
     */
    public function updateStatus(Student $student, string $status): Student
    {
        $student->update(['status' => $status]);
        return $student->load(['user', 'class', 'parent']);
    }

    /**
     * Resolve parent by email, create if not exists.
     */
    protected function resolveParent(string $email, string $studentName, ?string $parentPhone = null): StudentParent
    {
        $parent = StudentParent::where('email', $email)->first();

        if (! $parent) {
            $parent = StudentParent::create([
                'name' => "Orang Tua {$studentName}",
                'email' => $email,
                'phone' => $parentPhone,
                'relationship' => 'father',
                'is_primary' => true,
            ]);
        } elseif ($parentPhone && empty($parent->phone)) {
            $parent->update(['phone' => $parentPhone]);
        }

        return $parent;
    }

    /**
     * Create user account for student.
     */
    protected function createUserAccount(array $data): User
    {
        $email = $data['email'] ?? ($data['nis'] . '@student.sch.id');

        // Check email uniqueness
        if (User::where('email', $email)->exists()) {
            $email = $data['nis'] . '-' . time() . '@student.sch.id';
        }

        return User::create([
            'name' => $data['name'],
            'email' => $email,
            'password' => Hash::make($data['password']),
            'role' => 'student',
        ]);
    }

    /**
     * Prepare face registration placeholder.
     * Does NOT call AI service or process images.
     */
    protected function prepareFaceRegistration(Student $student): void
    {
        FaceEmbedding::updateOrCreate(
            ['student_id' => $student->id],
            [
                'embedding' => array_fill(0, 512, 0.0),
                'quality_score' => 0.000,
                'enrollment_count' => 0,
                'is_active' => false,
                'enrolled_at' => null,
                'metadata' => [
                    'status' => 'pending',
                    'prepared_at' => now()->toIso8601String(),
                ],
            ]
        );
    }

    /**
     * Check if NIS already exists (excluding current student).
     */
    public function isNisDuplicate(string $nis, ?int $excludeId = null): bool
    {
        $query = Student::where('nis', $nis);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Check if NISN already exists (excluding current student).
     */
    public function isNisnDuplicate(?string $nisn, ?int $excludeId = null): bool
    {
        if (! $nisn) {
            return false;
        }

        $query = Student::where('nisn', $nisn);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Check if user email already exists.
     */
    public function isEmailDuplicate(string $email, ?int $excludeUserId = null): bool
    {
        $query = User::where('email', $email);

        if ($excludeUserId) {
            $query->where('id', '!=', $excludeUserId);
        }

        return $query->exists();
    }
}