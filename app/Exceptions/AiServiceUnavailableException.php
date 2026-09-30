<?php

namespace App\Exceptions;

use Exception;

class AiServiceUnavailableException extends AiServiceException
{
    public function __construct(string $message = 'AI service is currently unavailable.', ?Exception $previous = null)
    {
        parent::__construct(
            $message,
            'AI_SERVICE_UNAVAILABLE',
            503,
            null,
            $previous
        );
    }
}