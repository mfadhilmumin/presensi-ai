<?php

namespace App\Http\Requests\Api\V1\Attendance;

use App\Http\Requests\Api\V1\ApiFormRequest;

class SubmitAttendanceRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'attendance_session_id' => ['required', 'integer', 'exists:attendance_sessions,id'],
            'face_image' => ['required', 'string', 'max:150000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    public function messages(): array
    {
        return [
            'attendance_session_id.required' => 'Attendance session ID is required.',
            'attendance_session_id.integer' => 'Attendance session ID must be an integer.',
            'attendance_session_id.exists' => 'Attendance session not found.',
            'face_image.required' => 'Face image is required.',
            'face_image.string' => 'Face image must be a string.',
            'face_image.max' => 'Face image must not exceed the maximum allowed size.',
            'latitude.numeric' => 'Latitude must be a number.',
            'latitude.between' => 'Latitude must be between -90 and 90.',
            'longitude.numeric' => 'Longitude must be a number.',
            'longitude.between' => 'Longitude must be between -180 and 180.',
        ];
    }
}
