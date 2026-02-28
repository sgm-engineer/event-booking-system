<?php

declare(strict_types=1);

namespace App\Application\UseCase\RegisterForEvent;

final readonly class RegisterForEventOutput
{
    public function __construct(
        public string $registrationId
    ) {
    }
}
