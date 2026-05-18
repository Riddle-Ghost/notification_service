<?php

declare(strict_types=1);

namespace App\Services\Notifications;

use App\Enums\NotificationStatus;
use App\Exceptions\NotificationStatusTransitionException;
use App\Models\Notification;

final class NotificationStatusService
{
    public function markSent(Notification $notification, string $providerMessageId): void
    {
        $this->transition($notification, NotificationStatus::Sent, [
            'provider_message_id' => $providerMessageId,
            'sent_at' => now(),
        ]);
    }

    public function markDelivered(Notification $notification): void
    {
        $this->transition($notification, NotificationStatus::Delivered, [
            'delivered_at' => now(),
        ]);
    }

    public function markDropped(Notification $notification, string $reason): void
    {
        $this->transition($notification, NotificationStatus::Dropped, [
            'dropped_at' => now(),
            'drop_reason' => $reason,
        ]);
    }

    public function canTransition(NotificationStatus $from, NotificationStatus $to): bool
    {
        return match ($from) {
            NotificationStatus::Queued => in_array($to, [
                NotificationStatus::Sent,
                NotificationStatus::Dropped,
            ], true),
            NotificationStatus::Sent => in_array($to, [
                NotificationStatus::Delivered,
                NotificationStatus::Dropped,
            ], true),
            NotificationStatus::Delivered,
            NotificationStatus::Dropped => false,
        };
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function transition(Notification $notification, NotificationStatus $to, array $attributes): void
    {
        $from = $notification->status;

        if (! $this->canTransition($from, $to)) {
            throw NotificationStatusTransitionException::invalid($from->value, $to->value);
        }

        $notification->forceFill([
            ...$attributes,
            'status' => $to,
        ])->save();
    }
}
