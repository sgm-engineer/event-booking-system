<?php

declare(strict_types=1);

namespace App\Application\UseCase\CreateEvent;

final readonly class CreateEventInput
{
    public function __construct(
        public string $title,
        public int $price,
        public string $currency,
        public int $capacity,
        public string $eventDate
    ) {
    }
}
