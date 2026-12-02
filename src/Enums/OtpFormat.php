<?php

namespace SadiqSalau\LaravelOtp\Enums;

/**
 * The characters an OTP code is made of.
 */
enum OtpFormat: string
{
    /** Digits only */
    case Numeric = 'numeric';

    /** Lowercase and uppercase letters */
    case Alpha = 'alpha';

    /** Letters and digits */
    case Alphanumeric = 'alphanumeric';

    /**
     * The characters codes of this format are drawn from.
     */
    public function characters(): string
    {
        /* Build each format from the digit and letter sets */
        $digits = '0123456789';
        $letters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';

        return match ($this) {
            self::Numeric => $digits,
            self::Alpha => $letters,
            self::Alphanumeric => $letters.$digits,
        };
    }
}
