<?php

declare(strict_types=1);

namespace App\DTO\NotificationProviders;

final readonly class ProviderSendResult
{
    public function __construct(
        public string $providerMessageId,
    ) {}
}
