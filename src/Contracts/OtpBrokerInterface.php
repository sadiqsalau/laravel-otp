<?php

namespace SadiqSalau\LaravelOtp\Contracts;

use SadiqSalau\LaravelOtp\OtpResult;

/**
 * A broker for the OTP of one identifier.
 */
interface OtpBrokerInterface
{
    /**
     * Send a new OTP to the notifiable, replacing the current one.
     */
    public function send(OtpInterface $otp, mixed $notifiable): OtpResult;

    /**
     * Send the current OTP again with a new code and expiry.
     */
    public function resend(): OtpResult;

    /**
     * Compare a code against the current OTP without processing or clearing it.
     */
    public function check(string $code): OtpResult;

    /**
     * Compare a code against the current OTP, then process and clear it.
     */
    public function attempt(string $code): OtpResult;

    /**
     * Remove the current OTP.
     */
    public function clear(): static;
}
