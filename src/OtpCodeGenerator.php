<?php

namespace SadiqSalau\LaravelOtp;

use InvalidArgumentException;
use SadiqSalau\LaravelOtp\Enums\OtpFormat;

/**
 * The default generator of random OTP codes.
 */
class OtpCodeGenerator
{
    /**
     * Generate a code of the given format and length.
     */
    public function generate(OtpFormat $format, int $length): string
    {
        /* Refuse a code with no characters */
        if ($length < 1) {
            throw new InvalidArgumentException('The OTP length must be at least 1.');
        }

        /* Draw each character from the format's set with a secure generator */
        $characters = $format->characters();
        $last = strlen($characters) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[random_int(0, $last)];
        }

        return $code;
    }
}
