<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Models\Notification;
use App\Services\Notifications\NotificationStatusService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ConfirmNotificationDeliveryJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $notificationId,
    ) {}

    public function handle(NotificationStatusService $statusService): void
    {
        $notification = Notification::query()->find($this->notificationId);

        if ($notification === null || $notification->status !== NotificationStatus::Sent) {
            return;
        }

        $statusService->markDelivered($notification);
    }
}
