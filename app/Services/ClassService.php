<?php

namespace App\Services;

use App\Models\ClassModel;
use App\Models\Student;

class ClassService
{
    /**
     * Create a new class.
     */
    public function create(array $data): ClassModel
    {
        return ClassModel::create($data);
    }

    /**
     * Update an existing class.
     */
    public function update(ClassModel $class, array $data): ClassModel
    {
        $class->update($data);
        return $class->load(['homeroomTeacher', 'students.user']);
    }

    /**
     * Get active classes for dropdown.
     *
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getActiveClasses()
    {
        return ClassModel::where('is_active', true)
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'major', 'academic_year', 'capacity']);
    }

    /**
     * Get student count for a class.
     */
    public function getStudentCount(ClassModel $class): int
    {
        return Student::where('class_id', $class->id)
            ->where('status', 'active')
            ->count();
    }

    /**
     * Check if class is at capacity.
     */
    public function isAtCapacity(ClassModel $class): bool
    {
        $currentCount = $this->getStudentCount($class);
        return $currentCount >= $class->capacity;
    }

    /**
     * Check if class name already exists.
     */
    public function isNameDuplicate(string $name, ?int $excludeId = null): bool
    {
        $query = ClassModel::where('name', $name)
            ->where('academic_year', request('academic_year', '2024/2025'));

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}