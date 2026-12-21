<?php

namespace App\Providers;

use App\Services\Stripe\StripeClient;
use App\Support\CompatibleBcryptHasher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(StripeClient::class, fn () => StripeClient::fromConfig());

        require_once app_path('Support/tcf_helpers.php');
    }

    public function boot(): void
    {
        Hash::extend('bcrypt', fn () => new CompatibleBcryptHasher(config('hashing.bcrypt') ?? []));
    }
}
