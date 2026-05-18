<?php

declare(strict_types=1);

return [
    'idempotency' => [
        'lock_store' => env('NOTIFICATION_IDEMPOTENCY_LOCK_STORE', env('CACHE_STORE', 'redis')),
        'lock_ttl_seconds' => env('NOTIFICATION_IDEMPOTENCY_LOCK_TTL_SECONDS', 30),
        'lock_wait_seconds' => env('NOTIFICATION_IDEMPOTENCY_LOCK_WAIT_SECONDS', 5),
    ],

    'throttle' => [
        'email' => [
            'max_attempts' => env('NOTIFICATION_EMAIL_THROTTLE_MAX_ATTEMPTS', 100),
            'decay_seconds' => env('NOTIFICATION_EMAIL_THROTTLE_DECAY_SECONDS', 60),
        ],
        'sms' => [
            'max_attempts' => env('NOTIFICATION_SMS_THROTTLE_MAX_ATTEMPTS', 30),
            'decay_seconds' => env('NOTIFICATION_SMS_THROTTLE_DECAY_SECONDS', 60),
        ],
    ],
];
