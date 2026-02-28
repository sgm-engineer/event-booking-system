<?php

declare(strict_types=1);

namespace App\Application\UseCase\RegisterForEvent;

final readonly class RegisterForEventInput
{
    public function __construct(
        public string $eventId,
        public string $userId,
        public string $userName
    ) {
    }
}
