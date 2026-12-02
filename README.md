# Laravel OTP

## Introduction

A class-based OTP package for Laravel. Every OTP is a class that does something once its code is verified, for example an `EmailVerificationOtp` that marks the account as verified.

## Requirements

- PHP 8.2+
- Laravel 12 or 13
- A cache store that supports [locks](https://laravel.com/docs/cache#atomic-locks) (every built-in store except `null`)

Upgrading from 1.x? See [UPGRADE.md](UPGRADE.md).

## Installation

Install via composer:

```bash
composer require sadiqsalau/laravel-otp
```

Publish the config file:

```bash
php artisan vendor:publish --tag=otp
```

## Usage

### Generate an OTP class

```bash
php artisan make:otp {name}
```

A new OTP class is generated in the `app/Otp` directory, e.g.

```bash
php artisan make:otp UserRegistrationOtp
```

Every OTP implements the `process` method, which is called after verification. There the OTP performs its action and can return any result.

The OTP object is stored in the cache until it is verified or expires, so never give it secrets in plain text. Hash a password **before** building the OTP:

```php
<?php

namespace App\Otp;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use SadiqSalau\LaravelOtp\Contracts\OtpInterface as Otp;

class UserRegistrationOtp implements Otp
{
    /**
     * Constructs Otp class
     */
    public function __construct(
        public string $name,
        public string $email,
        public string $passwordHash,
    ) {
        //
    }

    /**
     * Processes the Otp
     *
     * @return User
     */
    public function process()
    {
        /** @var User */
        $user = User::unguarded(function () {
            return User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => $this->passwordHash,
                'email_verified_at' => now(),
            ]);
        });

        event(new Registered($user));

        Auth::login($user);

        return $user;
    }
}
```

### Results

Every operation returns a `SadiqSalau\LaravelOtp\OtpResult` with:

- `status`: a `SadiqSalau\LaravelOtp\Enums\OtpStatus` case;
- `result`: the value returned by the OTP's `process` method (only after `attempt`).

| Status | Value | Returned by |
|---|---|---|
| `OtpStatus::Sent` | `otp.sent` | `send`, `resend` |
| `OtpStatus::Empty` | `otp.empty` | `resend`, `check`, `attempt` |
| `OtpStatus::Matched` | `otp.matched` | `check` |
| `OtpStatus::Mismatched` | `otp.mismatched` | `check`, `attempt` |
| `OtpStatus::Processed` | `otp.processed` | `attempt` |

`Empty` means there is no OTP for the identifier: it was never sent, it expired, or it was already processed.

### Identifier

Every operation starts with an identifier that uniquely names the OTP, such as the email address it was sent to. `Otp::identifier()` returns a broker for that identifier:

```php
use SadiqSalau\LaravelOtp\Facades\Otp;

Otp::identifier($identifier)->send(...);
Otp::identifier($identifier)->resend();
Otp::identifier($identifier)->check(...);
Otp::identifier($identifier)->attempt(...);
Otp::identifier($identifier)->clear();
```

### Sending an OTP

```php
Otp::identifier($identifier)->send($otp, $notifiable);
```

- `$otp`: the OTP to send.
- `$notifiable`: an `AnonymousNotifiable` or `Notifiable` instance.

Sending replaces any current OTP of the identifier.

```php
use App\Models\User;
use App\Otp\UserRegistrationOtp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rules;
use SadiqSalau\LaravelOtp\Facades\Otp;

Route::post('/register', function (Request $request) {
    $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
        'password' => ['required', Rules\Password::defaults()],
    ]);

    $otp = Otp::identifier($request->email)->send(
        new UserRegistrationOtp(
            name: $request->name,
            email: $request->email,
            passwordHash: Hash::make($request->password),
        ),
        Notification::route('mail', $request->email)
    );

    return __($otp->status->value);
});
```

### Verifying an OTP

```php
Otp::identifier($identifier)->attempt($code);
```

If the code matches, the OTP is processed and cleared, and `result` holds what `process` returned. If `process` throws, the OTP is kept, so the same code can be tried again. Attempts on one identifier run one at a time, so a code is never processed twice; an attempt that waits longer than `lock_seconds` throws `Illuminate\Contracts\Cache\LockTimeoutException`.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use SadiqSalau\LaravelOtp\Enums\OtpStatus;
use SadiqSalau\LaravelOtp\Facades\Otp;

Route::post('/otp/verify', function (Request $request) {
    $request->validate([
        'email' => ['required', 'string', 'email', 'max:255'],
        'code' => ['required', 'string'],
    ]);

    $otp = Otp::identifier($request->email)->attempt($request->code);

    if ($otp->status !== OtpStatus::Processed) {
        abort(403, __($otp->status->value));
    }

    return $otp->result;
})->middleware('throttle:5,1');
```

### Checking a code without processing it

```php
Otp::identifier($identifier)->check($code);
```

Returns `Matched`, `Mismatched` or `Empty`, and leaves the OTP in place.

### Resending an OTP

```php
Otp::identifier($identifier)->resend();
```

Sends the current OTP again with a new code and a new expiry. The old code stops working.

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use SadiqSalau\LaravelOtp\Enums\OtpStatus;
use SadiqSalau\LaravelOtp\Facades\Otp;

Route::post('/otp/resend', function (Request $request) {
    $request->validate([
        'email' => ['required', 'string', 'email', 'max:255'],
    ]);

    $otp = Otp::identifier($request->email)->resend();

    if ($otp->status !== OtpStatus::Sent) {
        abort(403, __($otp->status->value));
    }

    return __($otp->status->value);
})->middleware('throttle:3,1');
```

## Octane and multi-tenancy

The package keeps no request or tenant state: every operation reads the config and the cache of the current application. It works under Laravel Octane, and with tenancy packages that scope the cache, by tags or by key prefix.

## Security

The package does not limit how many codes can be tried, or how often a code can be resent. A 6-digit numeric code has a million possibilities, so **rate-limit your verify and resend routes**:

- use Laravel's `throttle` middleware, as in the examples above;
- or a [named rate limiter](https://laravel.com/docs/routing#rate-limiting) keyed by the identifier, so one OTP can't be guessed from many IP addresses.

Codes are generated with PHP's cryptographically secure `random_int`, compared in constant time, used once and expire after the configured number of minutes.

## Config

The config file is at `config/otp.php` after publishing.

- `format`: format of the generated code (`numeric` | `alphanumeric` | `alpha`)
- `length`: length of the generated code
- `expires`: number of minutes before the OTP expires
- `notification`: notification class to send the OTP with, default `SadiqSalau\LaravelOtp\OtpNotification`
- `store`: cache store to keep OTPs in, `null` for the default store. With tag-based tenancy (stancl/tenancy v3, or v4's cache tags bootstrapper), leave it `null`: the tenant tags apply only to the default cache.
- `lock_seconds`: number of seconds an attempt holds its lock, and the longest another attempt on the same OTP waits for it (default `10`). Set it longer than your slowest `process` method.

### Custom notification

The notification is constructed with an array holding `otp`, `notifiable`, `code` and `expires` (a `Carbon` instance):

```php
public function __construct(protected array $data) {}
```

### Custom generator

```php
use SadiqSalau\LaravelOtp\Enums\OtpFormat;
use SadiqSalau\LaravelOtp\Facades\Otp;

Otp::useGenerator(function (OtpFormat $format, int $length): string {
    // ...
});
```

Call it in a service provider's `boot` method.

## Translations

The statuses are translation keys. The package doesn't ship translations; here is an example `lang/en/otp.php`:

```php
<?php

return [
    'sent' => 'We have sent your OTP code!',
    'empty' => 'No OTP!',
    'matched' => 'OTP code verified!',
    'mismatched' => 'Mismatched OTP code!',
    'processed' => 'OTP was successfully processed!',
];
```

Then translate the status:

```php
return __($otp->status->value);
```

The default notification's lines go through `__()` too, so they can be translated in your JSON language files (e.g. `lang/fr.json`):

- `OTP Verification Code`
- `Your OTP verification code is: :code`
- `This code expires :time.`
- `Thank you for using our application!`

## API

- `Otp::identifier(string $identifier): OtpBroker`: get a broker for an identifier
- `Otp::useGenerator(callable $callback)`: set a custom generator, called with the `OtpFormat` and the length
- `Otp::generateCode(): string`: generate a code with the configured format and length

`OtpBroker`:

- `send(OtpInterface $otp, mixed $notifiable): OtpResult`: send a new OTP to a notifiable
- `resend(): OtpResult`: send the current OTP again with a new code and expiry
- `check(string $code): OtpResult`: compare the code against the current OTP, without processing or clearing it
- `attempt(string $code): OtpResult`: compare the code, then process and clear the OTP
- `clear(): static`: remove the current OTP

## Contribution

Contributions are welcome. Run `composer lint` and `composer analyse` before opening a pull request.
