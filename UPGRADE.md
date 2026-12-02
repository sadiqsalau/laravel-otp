# Upgrading from 1.x to 2.0

## Requirements
PHP 8.2+ and Laravel 12 or 13.

## Results are objects
Every operation returns a `SadiqSalau\LaravelOtp\OtpResult` instead of an array.

```php
// 1.x
$otp = Otp::identifier($email)->attempt($code);
if ($otp['status'] !== Otp::OTP_PROCESSED) { /* … */ }
return $otp['result'];

// 2.0
use SadiqSalau\LaravelOtp\Enums\OtpStatus;

$otp = Otp::identifier($email)->attempt($code);
if ($otp->status !== OtpStatus::Processed) { /* … */ }
return $otp->result;
```

## Status constants are an enum
| 1.x | 2.0 |
|---|---|
| `Otp::OTP_SENT` | `OtpStatus::Sent` |
| `Otp::OTP_EMPTY` | `OtpStatus::Empty` |
| `Otp::OTP_MATCHED` | `OtpStatus::Matched` |
| `Otp::OTP_MISMATCHED` | `OtpStatus::Mismatched` |
| `Otp::OTP_PROCESSED` | `OtpStatus::Processed` |

The values are unchanged (`otp.sent`…), so your `lang/*/otp.php` files keep working: `__($otp->status->value)`.

## `update()` is now `resend()`
```php
Otp::identifier($email)->resend();
```

## Always start from `identifier()`
`Otp::identifier()` returns a new broker, so call the operation on what it returns. `Otp::send()`, `Otp::attempt()` and the other operations are no longer on the facade.

## Custom generators
`Otp::useGenerator()` still takes a callable, but the format arrives as an `OtpFormat` enum instead of a string:

```php
use SadiqSalau\LaravelOtp\Enums\OtpFormat;

Otp::useGenerator(fn (OtpFormat $format, int $length) => /* … */);
```

`OtpBroker::generateOtpCode($format, $length)` is replaced by `Otp::generateCode()`, which uses the configured format and length.

## Custom stores
`OtpStoreInterface` methods now take the identifier as their first argument and add `lock(string $identifier, int $seconds)`. Bind your implementation to `SadiqSalau\LaravelOtp\Contracts\OtpStoreInterface`.

## Cache store
OTPs in the cache when you upgrade are still read. `attempt()` now takes a cache lock, so the cache store must support locks; every built-in store except `null` does.

## Unchanged
- `OtpInterface` and your OTP classes.
- Custom notifications: they still receive the same `$data` array (`otp`, `notifiable`, `code`, `expires`).
- Config keys; `store` is new and optional.
