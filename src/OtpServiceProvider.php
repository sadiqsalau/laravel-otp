<?php

namespace SadiqSalau\LaravelOtp;

use Illuminate\Support\ServiceProvider;
use SadiqSalau\LaravelOtp\Contracts\OtpStoreInterface;

/**
 * The service provider of the OTP package.
 */
class OtpServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        /* Merge the package config */
        $this->mergeConfigFrom(__DIR__.'/../config/otp.php', 'otp');

        /* Bind the store */
        $this->app->bind(OtpStoreInterface::class, OtpStore::class);

        /* Bind the manager behind the facade */
        $this->app->singleton(OtpManager::class);
        $this->app->alias(OtpManager::class, 'otp');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        /* Stop outside the console */
        if (! $this->app->runningInConsole()) {
            return;
        }

        /* Publish the config */
        $this->publishes([
            __DIR__.'/../config/otp.php' => config_path('otp.php'),
        ], 'otp');

        /* Register the make command */
        $this->commands([
            OtpMakeCommand::class,
        ]);
    }
}
