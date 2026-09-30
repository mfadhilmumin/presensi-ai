<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\ApiFormRequest;

class UpdateSchoolProfileRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:2048'],
            'address' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'attendance_radius' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'School name is required.',
            'name.string' => 'School name must be a string.',
            'name.max' => 'School name must not exceed 100 characters.',
            'logo.image' => 'Logo must be an image.',
            'logo.mimes' => 'Logo must be a file of type: png, jpg, jpeg.',
            'logo.max' => 'Logo must not exceed 2048 KB.',
            'address.string' => 'Address must be a string.',
            'address.max' => 'Address must not exceed 500 characters.',
            'latitude.numeric' => 'Latitude must be a number.',
            'latitude.between' => 'Latitude must be between -90 and 90.',
            'longitude.numeric' => 'Longitude must be a number.',
            'longitude.between' => 'Longitude must be between -180 and 180.',
            'attendance_radius.integer' => 'Attendance radius must be an integer.',
            'attendance_radius.min' => 'Attendance radius must be at least 1 meter.',
            'attendance_radius.max' => 'Attendance radius must not exceed 10000 meters.',
        ];
    }
}