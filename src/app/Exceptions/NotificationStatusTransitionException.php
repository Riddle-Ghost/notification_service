<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

final class NotificationStatusTransitionException extends RuntimeException
{
    public static function invalid(string $from, string $to): self
    {
        return new self("Invalid notification status transition from [{$from}] to [{$to}].");
    }
}
