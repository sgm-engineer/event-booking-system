<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Registration\RegistrationId;

final class RegistrationCannotBeCancelledException extends DomainException
{
    public function __construct(RegistrationId $registrationId)
    {
        parent::__construct(
            sprintf('Registration %s cannot be cancelled', $registrationId->value())
        );
    }
}
