<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Idle Session Timeout
    |--------------------------------------------------------------------------
    |
    | Minutes of inactivity before an authenticated portal session expires.
    |
    */

    'idle_timeout_minutes' => (int) env('SESSION_IDLE_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Field-Level Encryption Key (AES-256-GCM)
    |--------------------------------------------------------------------------
    |
    | Base64-encoded 32-byte key (prefixed with "base64:") used to encrypt
    | sensitive PII columns such as IC/Passport numbers and phone numbers.
    |
    */

    'data_encryption_key' => env('DATA_ENCRYPTION_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Brute-Force Lockout Thresholds
    |--------------------------------------------------------------------------
    |
    | Account-level and IP-level failure limits and lockout duration in minutes.
    |
    */

    'account_max_attempts' => (int) env('ACCOUNT_MAX_ATTEMPTS', 5),

    'ip_max_attempts' => (int) env('IP_MAX_ATTEMPTS', 10),

    'lockout_minutes' => (int) env('LOCKOUT_MINUTES', 5),

];
