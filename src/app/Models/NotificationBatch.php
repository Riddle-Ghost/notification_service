<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $idempotency_key
 * @property NotificationChannel $channel
 * @property NotificationPriority $priority
 * @property string $message
 * @property int $total_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['idempotency_key', 'channel', 'priority', 'message', 'total_count'])]
class NotificationBatch extends Model
{
    #[\Override]
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'priority' => NotificationPriority::class,
            'total_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<Notification, $this>
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function notificationsCountByStatus(NotificationStatus $status): int
    {
        $attribute = $status->value . '_count';

        if (array_key_exists($attribute, $this->attributes)) {
            return (int) $this->attributes[$attribute];
        }

        return $this->notifications()
            ->where('status', $status->value)
            ->count();
    }
}
