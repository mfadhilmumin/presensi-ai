<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;

abstract class ApiFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        $errors = $validator->errors()->toArray();

        $response = response()->json([
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'message' => 'The given data was invalid.',
                'details' => $errors,
            ],
        ], 422);

        throw new HttpResponseException($response);
    }

    protected function failedAuthorization(): void
    {
        $response = response()->json([
            'error' => [
                'code' => 'UNAUTHORIZED',
                'message' => 'This action is unauthorized.',
                'details' => [],
            ],
        ], 403);

        throw new HttpResponseException($response);
    }

    public function validationData(): array
    {
        return array_merge($this->all(), $this->route()->parameters());
    }
}