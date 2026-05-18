<?php

declare(strict_types=1);

namespace App\Actions\Notifications;

use App\DTO\Notifications\CreateNotificationBatchData;
use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\NotificationBatch;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class CreateNotificationBatchAction
{
    public function handle(CreateNotificationBatchData $data): NotificationBatch
    {
        $existingBatch = NotificationBatch::query()
            ->where('idempotency_key', $data->idempotencyKey)
            ->first();

        if ($existingBatch !== null) {
            return $this->loadCounters($existingBatch);
        }

        $batch = $this->withIdempotencyLock($data, fn(): NotificationBatch => $this->createBatch($data));

        $batch = $this->loadCounters($batch);

        if ($batch->wasRecentlyCreated) {
            $this->dispatchNotifications($batch);
        }

        return $batch;
    }

    private function withIdempotencyLock(CreateNotificationBatchData $data, callable $callback): NotificationBatch
    {
        $store = Cache::store((string) config('notification.idempotency.lock_store'))->getStore();

        if (! $store instanceof LockProvider) {
            throw new RuntimeException('Configured idempotency cache store does not support locks.');
        }

        $lock = $store->lock(
            "notification-batches:idempotency:{$data->idempotencyKey}",
            (int) config('notification.idempotency.lock_ttl_seconds'),
        );

        return $lock->block(
            (int) config('notification.idempotency.lock_wait_seconds'),
            function () use ($data, $callback): NotificationBatch {
                $existingBatch = NotificationBatch::query()
                    ->where('idempotency_key', $data->idempotencyKey)
                    ->first();

                if ($existingBatch !== null) {
                    return $existingBatch;
                }

                try {
                    return $callback();
                } catch (QueryException $exception) {
                    $batch = NotificationBatch::query()
                        ->where('idempotency_key', $data->idempotencyKey)
                        ->first();

                    if ($batch === null) {
                        throw $exception;
                    }

                    return $batch;
                }
            },
        );
    }

    private function createBatch(CreateNotificationBatchData $data): NotificationBatch
    {
        return DB::transaction(function () use ($data): NotificationBatch {
            $batch = NotificationBatch::query()->create([
                'idempotency_key' => $data->idempotencyKey,
                'channel' => $data->channel,
                'priority' => $data->priority,
                'message' => $data->message,
                'total_count' => count($data->recipientIds),
            ]);

            $now = now();
            $notifications = array_map(
                fn(int $recipientId): array => [
                    'notification_batch_id' => $batch->id,
                    'recipient_id' => $recipientId,
                    'channel' => $data->channel->value,
                    'priority' => $data->priority->value,
                    'message' => $data->message,
                    'status' => NotificationStatus::Queued->value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $data->recipientIds,
            );

            DB::table('notifications')->insert($notifications);

            return $batch;
        });
    }

    private function loadCounters(NotificationBatch $batch): NotificationBatch
    {
        return $batch->loadCount([
            'notifications as queued_count' => fn($query) => $query->where('status', NotificationStatus::Queued->value),
            'notifications as sent_count' => fn($query) => $query->where('status', NotificationStatus::Sent->value),
            'notifications as delivered_count' => fn($query) => $query->where('status', NotificationStatus::Delivered->value),
            'notifications as dropped_count' => fn($query) => $query->where('status', NotificationStatus::Dropped->value),
        ]);
    }

    private function dispatchNotifications(NotificationBatch $batch): void
    {
        $batch->notifications()
            ->select('id')
            ->orderBy('id')
            ->each(
                fn($notification): mixed => SendNotificationJob::dispatch($notification->id)
                    ->onQueue($batch->priority->queueName()),
            );
    }
}
