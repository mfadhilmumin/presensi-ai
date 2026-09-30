<?php

namespace App\Http\Requests\Api\V1\Class;

use App\Http\Requests\Api\V1\ApiFormRequest;

class UpdateClassRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $classId = $this->route('class');

        return [
            'name' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:5'],
            'major' => ['nullable', 'string', 'max:20'],
            'academic_year' => ['nullable', 'string', 'max:10'],
            'homeroom_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:100'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'Class name must be a string.',
            'name.max' => 'Class name must not exceed 50 characters.',
            'grade.string' => 'Grade must be a string.',
            'grade.max' => 'Grade must not exceed 5 characters.',
            'major.string' => 'Major must be a string.',
            'major.max' => 'Major must not exceed 20 characters.',
            'academic_year.string' => 'Academic year must be a string.',
            'academic_year.max' => 'Academic year must not exceed 10 characters.',
            'homeroom_teacher_id.integer' => 'Homeroom teacher ID must be an integer.',
            'homeroom_teacher_id.exists' => 'Selected homeroom teacher does not exist.',
            'capacity.integer' => 'Capacity must be an integer.',
            'capacity.min' => 'Capacity must be at least 1.',
            'capacity.max' => 'Capacity must not exceed 100.',
            'is_active.boolean' => 'is_active must be a boolean.',
        ];
    }
}