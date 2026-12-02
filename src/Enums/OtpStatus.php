<?php

namespace SadiqSalau\LaravelOtp\Enums;

/**
 * The outcome of an OTP operation, valued as a translation key.
 */
enum OtpStatus: string
{
    /** The OTP was sent to the notifiable */
    case Sent = 'otp.sent';

    /** No OTP exists for the identifier, or it has expired */
    case Empty = 'otp.empty';

    /** The code matches the current OTP */
    case Matched = 'otp.matched';

    /** The code doesn't match the current OTP */
    case Mismatched = 'otp.mismatched';

    /** The OTP was verified, processed and cleared */
    case Processed = 'otp.processed';
}
