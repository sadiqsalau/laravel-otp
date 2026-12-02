<?php

namespace SadiqSalau\LaravelOtp;

use DateTimeInterface;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository as Cache;
use InvalidArgumentException;
use LogicException;
use SadiqSalau\LaravelOtp\Contracts\OtpStoreInterface;

/**
 * A cache-backed store for the current OTP of each identifier.
 */
class OtpStore implements OtpStoreInterface
{
    /**
     * The prefix of every cache key.
     */
    const STORE_KEY = 'otp';

    /**
     * Create the store.
     */
    public function __construct(
        protected Cache $cache,
    ) {}

    /**
     * Store the OTP data of an identifier until it expires.
     *
     * @param  array<string, mixed>  $data
     */
    public function put(string $identifier, array $data, DateTimeInterface $expires): void
    {
        $this->cache->put($this->key($identifier), $data, $expires);
    }

    /**
     * Retrieve the OTP data of an identifier.
     *
     * @return array<string, mixed>|null
     */
    public function retrieve(string $identifier): ?array
    {
        /* Treat anything other than stored OTP data as no OTP */
        $data = $this->cache->get($this->key($identifier));

        return is_array($data) ? $data : null;
    }

    /**
     * Remove the OTP data of an identifier.
     */
    public function clear(string $identifier): void
    {
        $this->cache->forget($this->key($identifier));
    }

    /**
     * Get a lock guarding the OTP of an identifier, held for the given seconds.
     */
    public function lock(string $identifier, int $seconds): Lock
    {
        /* Require a cache store that supports locks */
        $store = $this->cache->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('The OTP cache store does not support locks.');
        }

        return $store->lock($this->key($identifier).':lock', $seconds);
    }

    /**
     * The cache key of an identifier.
     */
    protected function key(string $identifier): string
    {
        /* Refuse an empty identifier */
        if ($identifier === '') {
            throw new InvalidArgumentException('The OTP identifier is empty.');
        }

        return static::STORE_KEY.'_'.md5($identifier);
    }
}
