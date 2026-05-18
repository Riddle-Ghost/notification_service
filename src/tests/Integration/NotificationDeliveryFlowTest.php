<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Exceptions\TemporaryProviderException;
use App\Jobs\ConfirmNotificationDeliveryJob;
use App\Jobs\SendNotificationJob;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\NotificationProviders\NotificationProviderManager;
use App\Services\Notifications\NotificationStatusService;
use App\Services\Notifications\NotificationThrottleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

final class NotificationDeliveryFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_send_notification_job_marks_notification_as_sent(): void
    {
        $notification = $this->createNotification();

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();

        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertNotNull($notification->provider_message_id);
        $this->assertNotNull($notification->sent_at);
        $this->assertNull($notification->delivered_at);
    }

    public function test_confirm_notification_delivery_job_marks_sent_notification_as_delivered(): void
    {
        $notification = $this->createNotification();

        SendNotificationJob::dispatchSync($notification->id);
        ConfirmNotificationDeliveryJob::dispatchSync($notification->id);

        $notification->refresh();

        $this->assertSame(NotificationStatus::Delivered, $notification->status);
        $this->assertNotNull($notification->sent_at);
        $this->assertNotNull($notification->delivered_at);
    }

    public function test_permanent_provider_error_drops_notification(): void
    {
        $notification = $this->createNotification(message: 'Broken recipient [permanent-failure]');

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();

        $this->assertSame(NotificationStatus::Dropped, $notification->status);
        $this->assertNotNull($notification->dropped_at);
        $this->assertSame('Permanent email provider failure.', $notification->drop_reason);
    }

    public function test_temporary_provider_error_keeps_notification_queued_for_retry(): void
    {
        $notification = $this->createNotification(message: 'Temporary gateway outage [temporary-failure]');

        $this->expectException(TemporaryProviderException::class);

        try {
            (new SendNotificationJob($notification->id))->handle(
                app(NotificationProviderManager::class),
                app(NotificationStatusService::class),
                app(NotificationThrottleService::class),
            );
        } finally {
            $notification->refresh();

            $this->assertSame(NotificationStatus::Queued, $notification->status);
            $this->assertNull($notification->sent_at);
            $this->assertNull($notification->dropped_at);
        }
    }

    public function test_failed_job_drops_queued_notification_after_retries_are_exhausted(): void
    {
        $notification = $this->createNotification();

        (new SendNotificationJob($notification->id))->failed(new TemporaryProviderException('Gateway unavailable.'));

        $notification->refresh();

        $this->assertSame(NotificationStatus::Dropped, $notification->status);
        $this->assertSame('Gateway unavailable.', $notification->drop_reason);
        $this->assertNotNull($notification->dropped_at);
    }

    public function test_send_notification_job_calls_provider_for_notification_channel(): void
    {
        $notification = $this->createNotification(channel: NotificationChannel::Sms);

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();

        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertStringStartsWith('sms-', $notification->provider_message_id);
    }

    public function test_fake_provider_returns_same_message_id_for_same_idempotency_key(): void
    {
        $notification = $this->createNotification();
        $provider = app(NotificationProviderManager::class)->forChannel($notification->channel);

        $firstResult = $provider->send($notification, 'notification:email:' . $notification->id);
        $secondResult = $provider->send($notification, 'notification:email:' . $notification->id);

        $this->assertSame($firstResult->providerMessageId, $secondResult->providerMessageId);
    }

    public function test_retry_after_provider_accepts_message_reuses_provider_idempotency_key(): void
    {
        $notification = $this->createNotification();
        $provider = app(NotificationProviderManager::class)->forChannel($notification->channel);

        $acceptedBeforeDatabaseFailure = $provider->send($notification, 'notification:email:' . $notification->id);

        $notification->refresh();
        $this->assertSame(NotificationStatus::Queued, $notification->status);
        $this->assertNull($notification->provider_message_id);

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();
        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertSame($acceptedBeforeDatabaseFailure->providerMessageId, $notification->provider_message_id);
    }

    public function test_throttled_notification_is_released_without_sending(): void
    {
        config()->set('notification.throttle.email.max_attempts', 1);
        RateLimiter::hit('notifications:throttle:email', 60);

        $notification = $this->createNotification();

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();

        $this->assertSame(NotificationStatus::Queued, $notification->status);
        $this->assertNull($notification->provider_message_id);
        $this->assertNull($notification->sent_at);
    }

    public function test_duplicate_job_execution_does_not_send_notification_twice(): void
    {
        $notification = $this->createNotification();

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();
        $providerMessageId = $notification->provider_message_id;
        $sentAt = $notification->sent_at;

        SendNotificationJob::dispatchSync($notification->id);

        $notification->refresh();

        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertSame($providerMessageId, $notification->provider_message_id);
        $this->assertTrue($sentAt->equalTo($notification->sent_at));
    }

    public function test_send_notification_job_retry_configuration_is_explicit(): void
    {
        $job = new SendNotificationJob(1);

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 30, 60], $job->backoff);
    }

    private function createNotification(
        string $message = 'Your access code is 1234',
        NotificationChannel $channel = NotificationChannel::Email,
        NotificationPriority $priority = NotificationPriority::Transactional,
    ): Notification {
        $batch = NotificationBatch::query()->create([
            'idempotency_key' => str()->uuid()->toString(),
            'channel' => $channel,
            'priority' => $priority,
            'message' => $message,
            'total_count' => 1,
        ]);

        return Notification::query()->create([
            'notification_batch_id' => $batch->id,
            'recipient_id' => 1001,
            'channel' => $channel,
            'priority' => $priority,
            'message' => $message,
            'status' => NotificationStatus::Queued,
        ]);
    }
}
