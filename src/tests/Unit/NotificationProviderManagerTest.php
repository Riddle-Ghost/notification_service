<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\NotificationChannel;
use App\Services\NotificationProviders\FakeEmailNotificationProvider;
use App\Services\NotificationProviders\FakeSmsNotificationProvider;
use App\Services\NotificationProviders\NotificationProviderManager;
use Tests\TestCase;

final class NotificationProviderManagerTest extends TestCase
{
    public function test_it_returns_email_provider_for_email_channel(): void
    {
        $provider = app(NotificationProviderManager::class)->forChannel(NotificationChannel::Email);

        $this->assertInstanceOf(FakeEmailNotificationProvider::class, $provider);
    }

    public function test_it_returns_sms_provider_for_sms_channel(): void
    {
        $provider = app(NotificationProviderManager::class)->forChannel(NotificationChannel::Sms);

        $this->assertInstanceOf(FakeSmsNotificationProvider::class, $provider);
    }
}
