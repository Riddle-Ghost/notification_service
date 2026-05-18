<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\NotificationStatus;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class NotificationBatchApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_notification_batch(): void
    {
        Queue::fake();

        $response = $this
            ->withHeader('Idempotency-Key', 'create-email-batch')
            ->postJson('/api/notification-batches', $this->payload());

        $response
            ->assertCreated()
            ->assertJsonPath('data.channel', 'email')
            ->assertJsonPath('data.priority', 'transactional')
            ->assertJsonPath('data.queue', 'notifications.high')
            ->assertJsonPath('data.total_count', 3)
            ->assertJsonPath('data.queued_count', 3);

        $this->assertDatabaseHas('notification_batches', [
            'idempotency_key' => 'create-email-batch',
            'channel' => 'email',
            'priority' => 'transactional',
            'total_count' => 3,
        ]);

        Queue::assertPushedOn('notifications.high', SendNotificationJob::class);
        Queue::assertPushedTimes(SendNotificationJob::class, 3);
    }

    public function test_it_creates_queued_notifications_for_all_recipients(): void
    {
        Queue::fake();

        $this
            ->withHeader('Idempotency-Key', 'create-notifications')
            ->postJson('/api/notification-batches', $this->payload())
            ->assertCreated();

        $this->assertDatabaseCount('notifications', 3);

        foreach ([1001, 1002, 1003] as $recipientId) {
            $this->assertDatabaseHas('notifications', [
                'recipient_id' => $recipientId,
                'channel' => 'email',
                'priority' => 'transactional',
                'status' => NotificationStatus::Queued->value,
            ]);
        }
    }

    public function test_it_dispatches_marketing_notifications_to_default_queue(): void
    {
        Queue::fake();

        $this
            ->withHeader('Idempotency-Key', 'marketing-default-queue')
            ->postJson('/api/notification-batches', [
                ...$this->payload(),
                'priority' => 'marketing',
            ])
            ->assertCreated()
            ->assertJsonPath('data.queue', 'notifications.default');

        Queue::assertPushedOn('notifications.default', SendNotificationJob::class);
        Queue::assertPushedTimes(SendNotificationJob::class, 3);
    }

    public function test_it_requires_idempotency_key_header(): void
    {
        $this
            ->postJson('/api/notification-batches', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['idempotency_key']);
    }

    public function test_it_returns_existing_batch_for_repeated_idempotency_key(): void
    {
        Queue::fake();

        $payload = $this->payload();

        $firstResponse = $this
            ->withHeader('Idempotency-Key', 'repeatable-key')
            ->postJson('/api/notification-batches', $payload)
            ->assertCreated();

        $secondResponse = $this
            ->withHeader('Idempotency-Key', 'repeatable-key')
            ->postJson('/api/notification-batches', [
                ...$payload,
                'message' => 'A different payload should not create another batch',
                'recipient_ids' => [2001],
            ])
            ->assertOk();

        $this->assertSame(
            $firstResponse->json('data.id'),
            $secondResponse->json('data.id'),
        );
        $this->assertDatabaseCount('notification_batches', 1);
        $this->assertDatabaseCount('notifications', 3);
        Queue::assertPushedTimes(SendNotificationJob::class, 3);
    }

    public function test_it_returns_subscriber_notification_history(): void
    {
        $batch = NotificationBatch::query()->create([
            'idempotency_key' => 'history-key',
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'Sale starts now',
            'total_count' => 2,
        ]);

        Notification::query()->create([
            'notification_batch_id' => $batch->id,
            'recipient_id' => 3001,
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'Sale starts now',
            'status' => 'queued',
        ]);
        Notification::query()->create([
            'notification_batch_id' => $batch->id,
            'recipient_id' => 3002,
            'channel' => 'sms',
            'priority' => 'marketing',
            'message' => 'Sale starts now',
            'status' => 'queued',
        ]);

        $this
            ->getJson('/api/subscribers/3001/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.recipient_id', 3001)
            ->assertJsonPath('data.0.status', 'queued');
    }

    public function test_it_returns_notification_batch_with_status_counters(): void
    {
        $batch = NotificationBatch::query()->create([
            'idempotency_key' => 'show-key',
            'channel' => 'email',
            'priority' => 'marketing',
            'message' => 'Digest',
            'total_count' => 3,
        ]);

        foreach (['queued', 'sent', 'delivered'] as $index => $status) {
            Notification::query()->create([
                'notification_batch_id' => $batch->id,
                'recipient_id' => 4000 + $index,
                'channel' => 'email',
                'priority' => 'marketing',
                'message' => 'Digest',
                'status' => $status,
            ]);
        }

        $this
            ->getJson("/api/notification-batches/{$batch->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $batch->id)
            ->assertJsonPath('data.queue', 'notifications.default')
            ->assertJsonPath('data.queued_count', 1)
            ->assertJsonPath('data.sent_count', 1)
            ->assertJsonPath('data.delivered_count', 1)
            ->assertJsonPath('data.dropped_count', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'channel' => 'email',
            'priority' => 'transactional',
            'message' => 'Your access code is 1234',
            'recipient_ids' => [1001, 1002, 1003],
        ];
    }
}
