<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\NotificationStatus;
use App\Exceptions\PermanentProviderException;
use App\Models\Notification;
use App\Services\NotificationProviders\NotificationProviderManager;
use App\Services\Notifications\NotificationStatusService;
use App\Services\Notifications\NotificationThrottleService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

final class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $notificationId,
    ) {}

    public function handle(
        NotificationProviderManager $providers,
        NotificationStatusService $statusService,
        NotificationThrottleService $throttleService,
    ): void {
        $notification = Notification::query()->find($this->notificationId);

        if ($notification === null || $notification->status !== NotificationStatus::Queued) {
            return;
        }

        $releaseAfter = $throttleService->reserveAttempt($notification->channel);

        if ($releaseAfter !== null) {
            $this->release($releaseAfter);

            return;
        }

        try {
            $result = $providers
                ->forChannel($notification->channel)
                ->send($notification, $this->providerIdempotencyKey($notification));
        } catch (PermanentProviderException $exception) {
            $statusService->markDropped($notification, $exception->getMessage());

            return;
        }

        $statusService->markSent($notification, $result->providerMessageId);
    }

    private function providerIdempotencyKey(Notification $notification): string
    {
        return "notification:{$notification->channel->value}:{$notification->id}";
    }

    public function failed(Throwable $exception): void
    {
        $notification = Notification::query()->find($this->notificationId);

        if ($notification === null || $notification->status !== NotificationStatus::Queued) {
            return;
        }

        app(NotificationStatusService::class)->markDropped($notification, $exception->getMessage());
    }
}
