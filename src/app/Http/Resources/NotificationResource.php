<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(Request $request): array
    {
        /** @var Notification $notification */
        $notification = $this->resource;

        return [
            'id' => $notification->id,
            'notification_batch_id' => $notification->notification_batch_id,
            'recipient_id' => $notification->recipient_id,
            'channel' => $notification->channel->value,
            'priority' => $notification->priority->value,
            'message' => $notification->message,
            'status' => $notification->status->value,
            'provider_message_id' => $notification->provider_message_id,
            'sent_at' => $notification->sent_at?->toISOString(),
            'delivered_at' => $notification->delivered_at?->toISOString(),
            'dropped_at' => $notification->dropped_at?->toISOString(),
            'drop_reason' => $notification->drop_reason,
            'created_at' => $notification->created_at?->toISOString(),
            'updated_at' => $notification->updated_at?->toISOString(),
        ];
    }
}
