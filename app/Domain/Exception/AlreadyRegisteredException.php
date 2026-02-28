<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Event\EventId;
use App\Domain\User\UserId;

final class AlreadyRegisteredException extends DomainException
{
    public function __construct(EventId $eventId, UserId $userId)
    {
        parent::__construct(
            sprintf('User %s is already registered for event %s', $userId->value(), $eventId->value())
        );
    }
}
