<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Notifications\CreateNotificationBatchAction;
use App\Enums\NotificationStatus;
use App\Http\Requests\CreateNotificationBatchRequest;
use App\Http\Resources\NotificationBatchResource;
use App\Models\NotificationBatch;
use Illuminate\Http\JsonResponse;

final readonly class NotificationBatchController
{
    public function __construct(
        private CreateNotificationBatchAction $createNotificationBatch,
    ) {}

    public function store(CreateNotificationBatchRequest $request): JsonResponse
    {
        $batch = $this->createNotificationBatch->handle($request->toData());

        return (new NotificationBatchResource($batch))
            ->response()
            ->setStatusCode($batch->wasRecentlyCreated ? 201 : 200);
    }

    public function show(NotificationBatch $batch): NotificationBatchResource
    {
        $batch->loadCount([
            'notifications as queued_count' => fn($query) => $query->where('status', NotificationStatus::Queued->value),
            'notifications as sent_count' => fn($query) => $query->where('status', NotificationStatus::Sent->value),
            'notifications as delivered_count' => fn($query) => $query->where('status', NotificationStatus::Delivered->value),
            'notifications as dropped_count' => fn($query) => $query->where('status', NotificationStatus::Dropped->value),
        ]);

        return new NotificationBatchResource($batch);
    }
}
