<?php

namespace App\Exceptions;

use Exception;

class AiServiceTimeoutException extends AiServiceException
{
    public function __construct(string $message = 'AI service request timed out.', ?Exception $previous = null)
    {
        parent::__construct(
            $message,
            'AI_SERVICE_TIMEOUT',
            504,
            null,
            $previous
        );
    }
}