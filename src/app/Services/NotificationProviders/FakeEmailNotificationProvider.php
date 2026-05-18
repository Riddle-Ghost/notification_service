<?php

declare(strict_types=1);

namespace App\Services\NotificationProviders;

use App\DTO\NotificationProviders\ProviderSendResult;
use App\Exceptions\PermanentProviderException;
use App\Exceptions\TemporaryProviderException;
use App\Models\Notification;

final class FakeEmailNotificationProvider implements NotificationProviderInterface
{
    public function send(Notification $notification): ProviderSendResult
    {
        $this->throwConfiguredFailure($notification);

        return new ProviderSendResult('email-' . $notification->id . '-' . str()->uuid()->toString());
    }

    private function throwConfiguredFailure(Notification $notification): void
    {
        if (str_contains($notification->message, '[temporary-failure]')) {
            throw new TemporaryProviderException('Temporary email provider failure.');
        }

        if (str_contains($notification->message, '[permanent-failure]')) {
            throw new PermanentProviderException('Permanent email provider failure.');
        }
    }
}
