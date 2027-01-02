<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        RateLimiter::for('api-register', function (Request $request) {
            $phoneInput = $request->input('phone', '');
            $rawPhone = is_scalar($phoneInput)
                ? (preg_replace('/[^0-9]/', '', (string) $phoneInput) ?? '')
                : '';
            if (str_starts_with($rawPhone, '08')) {
                $rawPhone = '62' . substr($rawPhone, 1);
            }

            $limits = [Limit::perMinute(20)->by($request->ip())];
            if ($rawPhone !== '') {
                $limits[] = Limit::perMinute(5)->by('phone:' . $rawPhone);
            }

            return $limits;
        });

        RateLimiter::for('api-login', function (Request $request) {
            $phoneInput = $request->input('phone', '');
            $rawPhone = is_scalar($phoneInput)
                ? (preg_replace('/[^0-9]/', '', (string) $phoneInput) ?? '')
                : '';
            if (str_starts_with($rawPhone, '08')) {
                $rawPhone = '62' . substr($rawPhone, 1);
            }

            return Limit::perMinute(10)->by($request->ip() . '|' . $rawPhone);
        });

        RateLimiter::for('api-seller-verify', function (Request $request) {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?: $request->ip()));
        });
    }
}
