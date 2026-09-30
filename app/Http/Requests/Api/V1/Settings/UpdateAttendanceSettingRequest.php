<?php

namespace App\Http\Requests\Api\V1\Settings;

use App\Http\Requests\Api\V1\ApiFormRequest;

class UpdateAttendanceSettingRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'entry_time' => ['required', 'date_format:H:i'],
            'late_limit' => ['required', 'date_format:H:i'],
            'exit_time' => ['required', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'entry_time.required' => 'Entry time is required.',
            'entry_time.date_format' => 'Entry time must be in HH:MM format.',
            'late_limit.required' => 'Late limit time is required.',
            'late_limit.date_format' => 'Late limit time must be in HH:MM format.',
            'exit_time.required' => 'Exit time is required.',
            'exit_time.date_format' => 'Exit time must be in HH:MM format.',
        ];
    }
}