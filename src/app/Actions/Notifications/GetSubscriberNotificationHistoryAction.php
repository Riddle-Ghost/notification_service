<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class GetSubscriberNotificationHistoryAction
{
    /**
     * @return LengthAwarePaginator<int, Notification>
     */
    public function handle(int $subscriberId): LengthAwarePaginator
    {
        return Notification::query()
            ->where('recipient_id', $subscriberId)
            ->latest()
            ->paginate(15);
    }
}
