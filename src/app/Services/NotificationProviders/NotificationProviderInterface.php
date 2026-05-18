<?php

declare(strict_types=1);

namespace App\Services\NotificationProviders;

use App\DTO\NotificationProviders\ProviderSendResult;
use App\Models\Notification;

interface NotificationProviderInterface
{
    public function send(Notification $notification, string $idempotencyKey): ProviderSendResult;
}
