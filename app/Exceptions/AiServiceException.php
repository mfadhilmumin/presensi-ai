<?php

namespace App\Exceptions;

use Exception;

class AiServiceException extends Exception
{
    protected string $errorCode;
    protected int $statusCode;
    protected ?array $responseBody;

    public function __construct(
        string $message = 'AI service error.',
        string $errorCode = 'AI_SERVICE_ERROR',
        int $statusCode = 502,
        ?array $responseBody = null,
        ?Exception $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);
        $this->errorCode = $errorCode;
        $this->statusCode = $statusCode;
        $this->responseBody = $responseBody;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getResponseBody(): ?array
    {
        return $this->responseBody;
    }

    public function toArray(): array
    {
        return [
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
                'details' => [
                    'response_body' => $this->responseBody,
                ],
            ],
        ];
    }
}