<?php

namespace SadiqSalau\LaravelOtp\Contracts;

use DateTimeInterface;
use Illuminate\Contracts\Cache\Lock;

/**
 * A store that holds the current OTP of each identifier.
 */
interface OtpStoreInterface
{
    /**
     * Store the OTP data of an identifier until it expires.
     *
     * @param  array<string, mixed>  $data
     */
    public function put(string $identifier, array $data, DateTimeInterface $expires): void;

    /**
     * Retrieve the OTP data of an identifier.
     *
     * @return array<string, mixed>|null
     */
    public function retrieve(string $identifier): ?array;

    /**
     * Remove the OTP data of an identifier.
     */
    public function clear(string $identifier): void;

    /**
     * Get a lock guarding the OTP of an identifier, held for the given seconds.
     */
    public function lock(string $identifier, int $seconds): Lock;
}
