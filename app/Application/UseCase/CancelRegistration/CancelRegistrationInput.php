<?php

declare(strict_types=1);

namespace App\Application\UseCase\CancelRegistration;

final readonly class CancelRegistrationInput
{
    public function __construct(
        public string $eventId,
        public string $registrationId
    ) {
    }
}
