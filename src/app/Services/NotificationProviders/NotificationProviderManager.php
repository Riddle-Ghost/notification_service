<?php

declare(strict_types=1);

namespace App\Services\NotificationProviders;

use App\Enums\NotificationChannel;

final readonly class NotificationProviderManager
{
    public function __construct(
        private FakeEmailNotificationProvider $emailProvider,
        private FakeSmsNotificationProvider $smsProvider,
    ) {}

    public function forChannel(NotificationChannel $channel): NotificationProviderInterface
    {
        return match ($channel) {
            NotificationChannel::Email => $this->emailProvider,
            NotificationChannel::Sms => $this->smsProvider,
        };
    }
}
