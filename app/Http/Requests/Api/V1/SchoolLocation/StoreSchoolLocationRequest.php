<?php

namespace App\Http\Requests\Api\V1\SchoolLocation;

use App\Http\Requests\Api\V1\ApiFormRequest;

class StoreSchoolLocationRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:1', 'max:5000'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Location name is required.',
            'name.string' => 'Location name must be a string.',
            'name.max' => 'Location name must not exceed 100 characters.',
            'latitude.required' => 'Latitude is required.',
            'latitude.numeric' => 'Latitude must be a number.',
            'latitude.between' => 'Latitude must be between -90 and 90.',
            'longitude.required' => 'Longitude is required.',
            'longitude.numeric' => 'Longitude must be a number.',
            'longitude.between' => 'Longitude must be between -180 and 180.',
            'radius_meters.required' => 'Radius in meters is required.',
            'radius_meters.integer' => 'Radius must be an integer.',
            'radius_meters.min' => 'Radius must be at least 1 meter.',
            'radius_meters.max' => 'Radius must not exceed 5000 meters.',
            'address.string' => 'Address must be a string.',
            'address.max' => 'Address must not exceed 500 characters.',
            'is_active.boolean' => 'is_active must be a boolean.',
            'is_default.boolean' => 'is_default must be a boolean.',
        ];
    }
}