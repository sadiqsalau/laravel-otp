<?php

namespace SadiqSalau\LaravelOtp\Facades;

use Illuminate\Support\Facades\Facade;
use SadiqSalau\LaravelOtp\OtpManager;

/**
 * The facade of the OTP manager.
 *
 * @method static \SadiqSalau\LaravelOtp\OtpBroker identifier(string $identifier)
 * @method static void useGenerator(callable $callback)
 * @method static string generateCode()
 *
 * @see OtpManager
 */
class Otp extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return 'otp';
    }
}
