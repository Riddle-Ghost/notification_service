<?php

declare(strict_types=1);

namespace App\Services\NotificationProviders;

use App\DTO\NotificationProviders\ProviderSendResult;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\Notification;

final class FakeSmsNotificationProvider implements NotificationProviderInterface
{
    public function send(Notification $notification, string $idempotencyKey): ProviderSendResult
    {
        $this->throwConfiguredFailure($notification);

        return new ProviderSendResult('sms-' . hash('sha256', $idempotencyKey));
    }

    private function throwConfiguredFailure(Notification $notification): void
    {
        if (str_contains($notification->message, '[temporary-failure]')) {
            throw new TemporaryProviderException('Temporary sms provider failure.');
        }

        if (str_contains($notification->message, '[permanent-failure]')) {
            throw new PermanentProviderException('Permanent sms provider failure.');
        }
    }
}
