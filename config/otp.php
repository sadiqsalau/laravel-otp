<?php

use SadiqSalau\LaravelOtp\OtpNotification;

return [
    /*
    |--------------------------------------------------------------------------
    | OTP format
    |--------------------------------------------------------------------------
    |
    | Can be one of alpha, alphanumeric, numeric
    |
    */
    'format' => env('OTP_FORMAT', 'numeric'),

    /*
    |--------------------------------------------------------------------------
    | OTP characters length
    |--------------------------------------------------------------------------
    |
    | Number of characters of OTP
    |
    */
    'length' => (int) env('OTP_LENGTH', 6),

    /*
    |--------------------------------------------------------------------------
    | OTP expiration
    |--------------------------------------------------------------------------
    |
    | Number of minutes before OTP expires
    |
    */
    'expires' => (int) env('OTP_EXPIRES', 15),

    /*
    |--------------------------------------------------------------------------
    | OTP notification
    |--------------------------------------------------------------------------
    |
    | Notification to use for OTP
    |
    */
    'notification' => OtpNotification::class,

    /*
    |--------------------------------------------------------------------------
    | OTP cache store
    |--------------------------------------------------------------------------
    |
    | Cache store that holds OTPs, null for the default store.
    | The store must support locks.
    |
    */
    'store' => env('OTP_CACHE_STORE'),

    /*
    |--------------------------------------------------------------------------
    | OTP lock seconds
    |--------------------------------------------------------------------------
    |
    | Number of seconds an attempt holds its lock, and the longest another
    | attempt on the same OTP waits for it. Must cover the OTP's process.
    |
    */
    'lock_seconds' => (int) env('OTP_LOCK_SECONDS', 10),
];
