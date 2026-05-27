<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

class RemoteWbApiRateLimiter
{
    private const KEY = 'wb-remote-api';

    public function acquire(): void
    {
        $maxAttempts = (int) config('services.wb_remote.rate_limit_per_minute', 50);
        $decaySeconds = 60;

        while (RateLimiter::tooManyAttempts(self::KEY, $maxAttempts)) {
            $seconds = RateLimiter::availableIn(self::KEY);
            sleep($seconds > 0 ? $seconds : 1);
        }

        RateLimiter::hit(self::KEY, $decaySeconds);
    }
}
