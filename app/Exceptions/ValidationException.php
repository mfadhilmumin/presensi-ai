<?php

namespace App\Exceptions;

class ValidationException extends ApiException
{
    public function __construct(array $errors, string $message = 'The given data was invalid.')
    {
        parent::__construct(
            message: $message,
            errorCode: 'VALIDATION_ERROR',
            statusCode: 422,
            details: $errors
        );
    }
}