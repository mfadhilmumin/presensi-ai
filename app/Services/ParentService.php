<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentParent;

class ParentService
{
    /**
     * Create a new parent record.
     */
    public function create(array $data): StudentParent
    {
        return StudentParent::create($data);
    }

    /**
     * Update an existing parent record.
     */
    public function update(StudentParent $parent, array $data): StudentParent
    {
        $parent->update($data);
        return $parent->load('students.user');
    }

    /**
     * Link a student to a parent.
     */
    public function linkStudent(StudentParent $parent, Student $student): Student
    {
        $student->update(['parent_id' => $parent->id]);
        return $student->load(['user', 'class', 'parent']);
    }

    /**
     * Unlink a student from a parent.
     */
    public function unlinkStudent(Student $student): Student
    {
        $student->update(['parent_id' => null]);
        return $student->load(['user', 'class']);
    }

    /**
     * Check if parent email already exists.
     */
    public function isEmailDuplicate(string $email, ?int $excludeId = null): bool
    {
        $query = StudentParent::where('email', $email);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}