<?php

return [
    'api' => [
        'max_attempts' => env('RATE_LIMIT_API_MAX', 120),
        'decay_minutes' => env('RATE_LIMIT_API_DECAY', 1),
    ],

    'auth' => [
        'max_attempts' => env('RATE_LIMIT_AUTH_MAX', 60),
        'decay_minutes' => env('RATE_LIMIT_AUTH_DECAY', 1),
    ],

    'attendance' => [
        'max_attempts' => env('RATE_LIMIT_ATTENDANCE_MAX', 30),
        'decay_minutes' => env('RATE_LIMIT_ATTENDANCE_DECAY', 1),
    ],

    'admin' => [
        'max_attempts' => env('RATE_LIMIT_ADMIN_MAX', 200),
        'decay_minutes' => env('RATE_LIMIT_ADMIN_DECAY', 1),
    ],
];