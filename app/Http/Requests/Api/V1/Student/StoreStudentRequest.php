<?php

namespace App\Http\Requests\Api\V1\Student;

use App\Http\Requests\Api\V1\ApiFormRequest;
use App\Services\StudentService;

class StoreStudentRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'nis' => ['required', 'string', 'max:20', 'unique:students,nis'],
            'nisn' => ['nullable', 'string', 'max:20', 'unique:students,nisn'],
            'gender' => ['nullable', 'in:male,female'],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'parent_email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'birth_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:20'],
            'enrollment_date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:active,inactive,graduated,transferred'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Student name is required.',
            'name.string' => 'Student name must be a string.',
            'name.max' => 'Student name must not exceed 255 characters.',
            'email.email' => 'Email must be a valid email address.',
            'email.max' => 'Email must not exceed 255 characters.',
            'nis.required' => 'NIS is required.',
            'nis.string' => 'NIS must be a string.',
            'nis.max' => 'NIS must not exceed 20 characters.',
            'nis.unique' => 'NIS already exists.',
            'nisn.string' => 'NISN must be a string.',
            'nisn.max' => 'NISN must not exceed 20 characters.',
            'nisn.unique' => 'NISN already exists.',
            'gender.in' => 'Gender must be male or female.',
            'class_id.required' => 'Class ID is required.',
            'class_id.integer' => 'Class ID must be an integer.',
            'class_id.exists' => 'Selected class does not exist.',
            'parent_email.required' => 'Parent email is required.',
            'parent_email.email' => 'Parent email must be a valid email address.',
            'parent_email.max' => 'Parent email must not exceed 255 characters.',
            'password.required' => 'Password is required.',
            'password.string' => 'Password must be a string.',
            'password.min' => 'Password must be at least 8 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
            'birth_date.date' => 'Birth date must be a valid date.',
            'address.string' => 'Address must be a string.',
            'address.max' => 'Address must not exceed 500 characters.',
            'phone.string' => 'Phone must be a string.',
            'phone.max' => 'Phone must not exceed 20 characters.',
            'enrollment_date.date' => 'Enrollment date must be a valid date.',
            'status.in' => 'Status must be active, inactive, graduated, or transferred.',
        ];
    }
}