<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\NotificationStatus;
use App\Models\NotificationBatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class NotificationBatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function toArray(Request $request): array
    {
        /** @var NotificationBatch $batch */
        $batch = $this->resource;

        return [
            'id' => $batch->id,
            'channel' => $batch->channel->value,
            'priority' => $batch->priority->value,
            'queue' => $batch->priority->queueName(),
            'message' => $batch->message,
            'total_count' => $batch->total_count,
            'queued_count' => $batch->notificationsCountByStatus(NotificationStatus::Queued),
            'sent_count' => $batch->notificationsCountByStatus(NotificationStatus::Sent),
            'delivered_count' => $batch->notificationsCountByStatus(NotificationStatus::Delivered),
            'dropped_count' => $batch->notificationsCountByStatus(NotificationStatus::Dropped),
            'created_at' => $batch->created_at?->toISOString(),
            'updated_at' => $batch->updated_at?->toISOString(),
        ];
    }
}
