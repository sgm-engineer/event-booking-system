<?php

declare(strict_types=1);

namespace App\Application\UseCase\CancelRegistration;

final readonly class CancelRegistrationOutput
{
    public function __construct(
        public bool $success
    ) {
    }
}
