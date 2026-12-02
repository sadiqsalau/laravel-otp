<?php

namespace SadiqSalau\LaravelOtp;

use Closure;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use SadiqSalau\LaravelOtp\Contracts\OtpStoreInterface;
use SadiqSalau\LaravelOtp\Enums\OtpFormat;

/**
 * The entry point of the package: it hands out brokers and generates codes.
 */
class OtpManager
{
    /**
     * The custom code generator, if one is set.
     *
     * @var (Closure(OtpFormat, int): string)|null
     */
    protected ?Closure $generator = null;

    /**
     * Create the manager.
     */
    public function __construct(
        protected OtpStoreInterface $store,
        protected OtpCodeGenerator $defaultGenerator,
        protected Config $config,
    ) {}

    /**
     * Get a broker for the OTP of an identifier.
     */
    public function identifier(string $identifier): OtpBroker
    {
        return new OtpBroker($identifier, $this->store, $this);
    }

    /**
     * Use a custom code generator, called with the format and the length.
     *
     * @param  callable(OtpFormat, int): string  $callback
     */
    public function useGenerator(callable $callback): void
    {
        $this->generator = $callback(...);
    }

    /**
     * Generate a code with the configured format and length.
     */
    public function generateCode(): string
    {
        /* Read the format and length */
        $format = OtpFormat::from($this->config->get('otp.format'));
        $length = (int) $this->config->get('otp.length');

        /* Prefer the custom generator */
        if ($this->generator) {
            return (string) ($this->generator)($format, $length);
        }

        return $this->defaultGenerator->generate($format, $length);
    }

    /**
     * The expiry of an OTP sent now.
     */
    public function expiresAt(): Carbon
    {
        return Carbon::now()->addMinutes((int) $this->config->get('otp.expires'));
    }

    /**
     * The number of seconds an attempt holds its lock and waits for another.
     */
    public function lockSeconds(): int
    {
        /* Refuse a lock that never expires */
        $seconds = (int) $this->config->get('otp.lock_seconds');

        if ($seconds < 1) {
            throw new InvalidArgumentException('The OTP lock seconds must be at least 1.');
        }

        return $seconds;
    }

    /**
     * The notification class an OTP is sent with.
     *
     * @return class-string
     */
    public function notification(): string
    {
        return $this->config->get('otp.notification') ?: OtpNotification::class;
    }
}
