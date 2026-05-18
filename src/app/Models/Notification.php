<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $notification_batch_id
 * @property int $recipient_id
 * @property NotificationChannel $channel
 * @property NotificationPriority $priority
 * @property string $message
 * @property NotificationStatus $status
 * @property string|null $provider_message_id
 * @property Carbon|null $sent_at
 * @property Carbon|null $delivered_at
 * @property Carbon|null $dropped_at
 * @property string|null $drop_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'notification_batch_id',
    'recipient_id',
    'channel',
    'priority',
    'message',
    'status',
    'provider_message_id',
    'sent_at',
    'delivered_at',
    'dropped_at',
    'drop_reason',
])]
class Notification extends Model
{
    #[\Override]
    protected function casts(): array
    {
        return [
            'recipient_id' => 'integer',
            'channel' => NotificationChannel::class,
            'priority' => NotificationPriority::class,
            'status' => NotificationStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'dropped_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<NotificationBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(NotificationBatch::class, 'notification_batch_id');
    }
}
