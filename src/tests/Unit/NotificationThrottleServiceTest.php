<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\NotificationChannel;
use App\Services\Notifications\NotificationThrottleService;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class NotificationThrottleServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('notifications:throttle:email');
        RateLimiter::clear('notifications:throttle:sms');
    }

    public function test_it_reserves_attempt_until_channel_limit_is_reached(): void
    {
        config()->set('notification.throttle.email.max_attempts', 2);
        config()->set('notification.throttle.email.decay_seconds', 60);

        $service = new NotificationThrottleService();

        $this->assertNull($service->reserveAttempt(NotificationChannel::Email));
        $this->assertNull($service->reserveAttempt(NotificationChannel::Email));

        $releaseAfter = $service->reserveAttempt(NotificationChannel::Email);

        $this->assertIsInt($releaseAfter);
        $this->assertGreaterThanOrEqual(1, $releaseAfter);
    }

    public function test_it_tracks_throttle_limits_per_channel(): void
    {
        config()->set('notification.throttle.email.max_attempts', 1);
        config()->set('notification.throttle.sms.max_attempts', 1);

        $service = new NotificationThrottleService();

        $this->assertNull($service->reserveAttempt(NotificationChannel::Email));
        $this->assertNull($service->reserveAttempt(NotificationChannel::Sms));

        $this->assertIsInt($service->reserveAttempt(NotificationChannel::Email));
        $this->assertIsInt($service->reserveAttempt(NotificationChannel::Sms));
    }
}
