<?php

namespace App\Http\Requests\Api\V1\AttendanceSession;

use App\Http\Requests\Api\V1\ApiFormRequest;

class StoreAttendanceSessionRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'late_threshold_minutes' => ['nullable', 'integer', 'min:0', 'max:120'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
            'type' => ['required', 'in:check_in,check_out'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Session name is required.',
            'name.string' => 'Session name must be a string.',
            'name.max' => 'Session name must not exceed 100 characters.',
            'start_time.required' => 'Start time is required.',
            'start_time.date_format' => 'Start time must be in HH:MM format.',
            'end_time.required' => 'End time is required.',
            'end_time.date_format' => 'End time must be in HH:MM format.',
            'late_threshold_minutes.integer' => 'Late threshold must be an integer.',
            'late_threshold_minutes.min' => 'Late threshold must be at least 0.',
            'late_threshold_minutes.max' => 'Late threshold must not exceed 120 minutes.',
            'class_id.integer' => 'Class ID must be an integer.',
            'class_id.exists' => 'Selected class does not exist.',
            'class_ids.array' => 'Class IDs must be an array.',
            'class_ids.*.integer' => 'Each class ID must be an integer.',
            'class_ids.*.exists' => 'One or more selected classes do not exist.',
            'type.required' => 'Session type is required.',
            'type.in' => 'Session type must be check_in or check_out.',
            'is_active.boolean' => 'is_active must be a boolean.',
        ];
    }
}