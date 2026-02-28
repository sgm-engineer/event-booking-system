<?php

declare(strict_types=1);

namespace App\Application\UseCase\CreateEvent;

final readonly class CreateEventOutput
{
    public function __construct(
        public string $eventId
    ) {
    }
}
