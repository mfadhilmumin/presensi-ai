<?php

namespace App\Http\Requests\Api\V1\Attendance;

use App\Http\Requests\Api\V1\ApiFormRequest;

class CheckInRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'session_id' => ['required', 'integer', 'exists:attendance_sessions,id'],
            'school_location_id' => ['nullable', 'integer', 'exists:school_locations,id'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'face_image' => ['nullable', 'string', 'max:150000'],
        ];
    }

    public function messages(): array
    {
        return [
            'session_id.required' => 'Session ID is required.',
            'session_id.integer' => 'Session ID must be an integer.',
            'session_id.exists' => 'Selected session does not exist.',
            'school_location_id.integer' => 'School location ID must be an integer.',
            'school_location_id.exists' => 'Selected school location does not exist.',
            'latitude.numeric' => 'Latitude must be a number.',
            'latitude.between' => 'Latitude must be between -90 and 90.',
            'longitude.numeric' => 'Longitude must be a number.',
            'longitude.between' => 'Longitude must be between -180 and 180.',
            'face_image.string' => 'Face image must be a string.',
            'face_image.max' => 'Face image must not exceed 150000 characters.',
        ];
    }
}