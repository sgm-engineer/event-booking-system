<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Event\EventId;

final class CapacityExceededException extends DomainException
{
    public function __construct(EventId $eventId)
    {
        parent::__construct(
            sprintf('Event %s has reached its maximum capacity', $eventId->value())
        );
    }
}
