<?php

namespace SadiqSalau\LaravelOtp;

use SadiqSalau\LaravelOtp\Contracts\OtpBrokerInterface;
use SadiqSalau\LaravelOtp\Contracts\OtpInterface;
use SadiqSalau\LaravelOtp\Contracts\OtpStoreInterface;
use SadiqSalau\LaravelOtp\Enums\OtpStatus;

/**
 * A broker for the OTP of one identifier.
 */
class OtpBroker implements OtpBrokerInterface
{
    /**
     * Create a broker for an identifier.
     */
    public function __construct(
        protected string $identifier,
        protected OtpStoreInterface $store,
        protected OtpManager $manager,
    ) {}

    /**
     * Send a new OTP to the notifiable, replacing the current one.
     */
    public function send(OtpInterface $otp, mixed $notifiable): OtpResult
    {
        /* Build the OTP data */
        $data = [
            'otp' => $otp,
            'notifiable' => $notifiable,
            'code' => $this->manager->generateCode(),
            'expires' => $this->manager->expiresAt(),
        ];

        /* Send the notification */
        $notification = $this->manager->notification();

        $notifiable->notify(new $notification($data));

        /* Store the OTP */
        $this->store->put($this->identifier, $data, $data['expires']);

        return new OtpResult(OtpStatus::Sent);
    }

    /**
     * Send the current OTP again with a new code and expiry.
     */
    public function resend(): OtpResult
    {
        /* Stop when there is no OTP */
        $data = $this->store->retrieve($this->identifier);

        if (! $data) {
            return new OtpResult(OtpStatus::Empty);
        }

        return $this->send($data['otp'], $data['notifiable']);
    }

    /**
     * Compare a code against the current OTP without processing or clearing it.
     */
    public function check(string $code): OtpResult
    {
        /* Compare against the current OTP */
        $data = $this->store->retrieve($this->identifier);

        return new OtpResult($this->compare($data, $code));
    }

    /**
     * Compare a code against the current OTP, then process and clear it.
     */
    public function attempt(string $code): OtpResult
    {
        /* Run one attempt at a time for this identifier */
        $seconds = $this->manager->lockSeconds();
        $lock = $this->store->lock($this->identifier, $seconds);

        return $lock->block($seconds, function () use ($code) {
            /* Stop unless the code matches */
            $data = $this->store->retrieve($this->identifier);
            $status = $this->compare($data, $code);

            if ($status !== OtpStatus::Matched) {
                return new OtpResult($status);
            }

            /* Process the OTP, then clear it */
            $result = $data['otp']->process();

            $this->clear();

            return new OtpResult(OtpStatus::Processed, $result);
        });
    }

    /**
     * Remove the current OTP.
     */
    public function clear(): static
    {
        $this->store->clear($this->identifier);

        return $this;
    }

    /**
     * Compare a code against the given OTP data.
     *
     * @param  array<string, mixed>|null  $data
     */
    protected function compare(?array $data, string $code): OtpStatus
    {
        /* Stop when there is no OTP */
        if (! $data) {
            return OtpStatus::Empty;
        }

        /* Compare as strings in constant time */
        return hash_equals((string) $data['code'], $code)
            ? OtpStatus::Matched
            : OtpStatus::Mismatched;
    }
}
