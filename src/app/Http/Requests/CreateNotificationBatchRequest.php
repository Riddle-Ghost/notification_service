<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\DTO\Notifications\CreateNotificationBatchData;
use App\Enums\NotificationChannel;
use App\Enums\NotificationPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateNotificationBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    #[\Override]
    protected function prepareForValidation(): void
    {
        $this->merge([
            'idempotency_key' => $this->header('Idempotency-Key'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'max:255'],
            'channel' => ['required', Rule::enum(NotificationChannel::class)],
            'priority' => ['required', Rule::enum(NotificationPriority::class)],
            'message' => ['required', 'string', 'max:5000'],
            'recipient_ids' => ['required', 'array', 'min:1'],
            'recipient_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }

    public function toData(): CreateNotificationBatchData
    {
        return new CreateNotificationBatchData(
            channel: NotificationChannel::from($this->validated('channel')),
            priority: NotificationPriority::from($this->validated('priority')),
            message: $this->validated('message'),
            recipientIds: array_values(array_map(intval(...), $this->validated('recipient_ids'))),
            idempotencyKey: $this->validated('idempotency_key'),
        );
    }
}
