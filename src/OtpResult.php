<?php

namespace SadiqSalau\LaravelOtp;

use SadiqSalau\LaravelOtp\Enums\OtpStatus;

/**
 * The result of an OTP operation.
 */
final readonly class OtpResult
{
    /**
     * Create a result.
     *
     * @param  OtpStatus  $status  The outcome of the operation
     * @param  mixed  $result  The value returned by the OTP's process method
     */
    public function __construct(
        public OtpStatus $status,
        public mixed $result = null,
    ) {}
}
