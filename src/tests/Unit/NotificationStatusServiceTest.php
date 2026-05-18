<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use App\Enums\NotificationStatus;
use App\Exceptions\NotificationStatusTransitionException;
use App\Models\Notification;
use App\Models\NotificationBatch;
use App\Services\Notifications\NotificationStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NotificationStatusServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_allows_supported_status_transitions(): void
    {
        $service = new NotificationStatusService();

        $this->assertTrue($service->canTransition(NotificationStatus::Queued, NotificationStatus::Sent));
        $this->assertTrue($service->canTransition(NotificationStatus::Queued, NotificationStatus::Dropped));
        $this->assertTrue($service->canTransition(NotificationStatus::Sent, NotificationStatus::Delivered));
        $this->assertTrue($service->canTransition(NotificationStatus::Sent, NotificationStatus::Dropped));
    }

    public function test_it_rejects_final_status_transitions(): void
    {
        $service = new NotificationStatusService();

        $this->assertFalse($service->canTransition(NotificationStatus::Delivered, NotificationStatus::Dropped));
        $this->assertFalse($service->canTransition(NotificationStatus::Dropped, NotificationStatus::Delivered));
        $this->assertFalse($service->canTransition(NotificationStatus::Delivered, NotificationStatus::Sent));
        $this->assertFalse($service->canTransition(NotificationStatus::Dropped, NotificationStatus::Sent));
    }

    public function test_it_marks_queued_notification_as_sent(): void
    {
        $notification = $this->createNotification();

        (new NotificationStatusService())->markSent($notification, 'provider-123');

        $notification->refresh();

        $this->assertSame(NotificationStatus::Sent, $notification->status);
        $this->assertSame('provider-123', $notification->provider_message_id);
        $this->assertNotNull($notification->sent_at);
    }

    public function test_it_throws_when_transition_is_not_allowed(): void
    {
        $notification = $this->createNotification(NotificationStatus::Delivered);

        $this->expectException(NotificationStatusTransitionException::class);

        (new NotificationStatusService())->markDropped($notification, 'Too late.');
    }

    private function createNotification(NotificationStatus $status = NotificationStatus::Queued): Notification
    {
        $batch = NotificationBatch::query()->create([
            'idempotency_key' => str()->uuid()->toString(),
            'channel' => NotificationChannel::Email,
            'priority' => NotificationPriority::Transactional,
            'message' => 'Your access code is 1234',
            'total_count' => 1,
        ]);

        return Notification::query()->create([
            'notification_batch_id' => $batch->id,
            'recipient_id' => 1001,
            'channel' => NotificationChannel::Email,
            'priority' => NotificationPriority::Transactional,
            'message' => 'Your access code is 1234',
            'status' => $status,
        ]);
    }
}
