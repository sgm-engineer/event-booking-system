<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Event\EventId;

final class EventAlreadyStartedException extends DomainException
{
    public function __construct(EventId $eventId)
    {
        parent::__construct(
            sprintf('Event %s has already started or ended', $eventId->value())
        );
    }
}
