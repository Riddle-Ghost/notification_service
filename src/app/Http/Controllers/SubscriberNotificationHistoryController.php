<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Notifications\GetSubscriberNotificationHistoryAction;
use App\Http\Resources\NotificationResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final readonly class SubscriberNotificationHistoryController
{
    public function __construct(
        private GetSubscriberNotificationHistoryAction $getHistory,
    ) {}

    public function __invoke(int $subscriberId): AnonymousResourceCollection
    {
        return NotificationResource::collection($this->getHistory->handle($subscriberId));
    }
}
