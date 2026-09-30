<?php

return [
    /*
    |--------------------------------------------------------------------------
    | AI Service Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for the Python FastAPI AI service that handles
    | face detection, embedding extraction, liveness detection,
    | and face verification.
    |
    */

    'enabled' => env('AI_SERVICE_ENABLED', true),

    'base_url' => env('AI_SERVICE_URL', 'http://ai-service:8000'),

    'timeout' => env('AI_SERVICE_TIMEOUT', 30), // seconds

    'api_key' => env('AI_SERVICE_API_KEY', ''),

    'endpoints' => [
        'face_verify' => '/face/verify',
        'health' => '/health',
        'embed' => '/face/embed',
        'detect' => '/face/detect',
        'liveness' => '/face/liveness',
        'enroll' => '/face/enroll',
    ],

    'defaults' => [
        'similarity_threshold' => env('AI_SIMILARITY_THRESHOLD', 0.75),
        'liveness_threshold' => env('AI_LIVENESS_THRESHOLD', 0.70),
        'quality_threshold' => env('AI_QUALITY_THRESHOLD', 0.50),
        'embedding_dimension' => 512,
        'image_size_limit' => 2048,
    ],

    'retry' => [
        'enabled' => true,
        'max_attempts' => 3,
        'delay_ms' => 1000,
    ],

    'circuit_breaker' => [
        'enabled' => env('AI_CIRCUIT_BREAKER_ENABLED', true),
        'failure_threshold' => 5,
        'reset_timeout_seconds' => 60,
    ],
];