<?php

namespace App\Http\Requests\Api\V1\Parent;

use App\Http\Requests\Api\V1\ApiFormRequest;

class UpdateParentRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $parentId = $this->route('parent');

        return [
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:parents,email,' . $parentId],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'relationship' => ['nullable', 'in:father,mother,guardian'],
            'is_primary' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.string' => 'Parent name must be a string.',
            'name.max' => 'Parent name must not exceed 255 characters.',
            'email.email' => 'Parent email must be a valid email address.',
            'email.max' => 'Parent email must not exceed 255 characters.',
            'email.unique' => 'Parent email already exists.',
            'phone.string' => 'Phone must be a string.',
            'phone.max' => 'Phone must not exceed 20 characters.',
            'address.string' => 'Address must be a string.',
            'address.max' => 'Address must not exceed 500 characters.',
            'relationship.in' => 'Relationship must be father, mother, or guardian.',
            'is_primary.boolean' => 'is_primary must be a boolean.',
        ];
    }
}