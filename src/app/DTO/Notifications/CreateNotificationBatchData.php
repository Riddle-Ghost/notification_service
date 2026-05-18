<?php

declare(strict_types=1);

namespace App\DTO\Notifications;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;

final readonly class CreateNotificationBatchData
{
    /**
     * @param  list<int>  $recipientIds
     */
    public function __construct(
        public NotificationChannel $channel,
        public NotificationPriority $priority,
        public string $message,
        public array $recipientIds,
        public string $idempotencyKey,
    ) {}
}
