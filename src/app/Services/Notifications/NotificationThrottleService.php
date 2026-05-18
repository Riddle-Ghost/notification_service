<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Enums\NotificationChannel;
use Illuminate\Support\Facades\RateLimiter;

final class NotificationThrottleService
{
    public function reserveAttempt(NotificationChannel $channel): ?int
    {
        $key = $this->key($channel);
        $maxAttempts = $this->maxAttempts($channel);

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return max(1, RateLimiter::availableIn($key));
        }

        RateLimiter::hit($key, $this->decaySeconds($channel));

        return null;
    }

    private function key(NotificationChannel $channel): string
    {
        return "notifications:throttle:{$channel->value}";
    }

    private function maxAttempts(NotificationChannel $channel): int
    {
        return (int) config("notification.throttle.{$channel->value}.max_attempts", 1);
    }

    private function decaySeconds(NotificationChannel $channel): int
    {
        return (int) config("notification.throttle.{$channel->value}.decay_seconds", 60);
    }
}
