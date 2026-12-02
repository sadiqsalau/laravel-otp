# Changelog

## 2.0.0

Upgrading from 1.x? See [UPGRADE.md](UPGRADE.md).

### Added
- Laravel 13 support.
- `OtpStatus` enum, `OtpFormat` enum and `OtpResult` object.
- `otp.store` config to pick the cache store.
- `otp.lock_seconds` config for how long an attempt holds its lock.
- `Otp::generateCode()`.

### Changed
- Requires PHP 8.2+ and Laravel 12 or 13.
- `Otp::identifier()` returns a new broker for that identifier, instead of changing a shared one.
- Every operation returns an `OtpResult` instead of an array.
- `update()` is renamed to `resend()`.
- A custom generator is set on the manager rather than in static state, and receives an `OtpFormat`.
- The default notification is translatable and shows the time left instead of a timestamp.
- Requires only the `illuminate/*` components it uses.

### Fixed
- Codes are compared as strings in constant time. Before, a code such as `0123` also matched `123`.
- Two attempts sent at the same time can no longer both run `process()`.

### Removed
- `hi-folks/rando-php` dependency.
- Laravel 9, 10 and 11 support.
- `OTP_*` constants on the facade and the broker interface.
