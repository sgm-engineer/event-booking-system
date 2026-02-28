<?php

declare(strict_types=1);

namespace App\Domain\Exception;

use App\Domain\Event\EventId;

final class EventNotPublishedException extends DomainException
{
    public function __construct(EventId $eventId)
    {
        parent::__construct(
            sprintf('Event %s is not accepting registrations', $eventId->value())
        );
    }
}
