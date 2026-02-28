<?php

declare(strict_types=1);

namespace App\Application\UseCase\CreateEvent;

use App\Domain\Event\Capacity;
use App\Domain\Event\Event;
use App\Domain\Event\EventId;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Shared\Money;
use DateTimeImmutable;

final readonly class CreateEventUseCase
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    public function execute(CreateEventInput $input): CreateEventOutput
    {
        $eventId = EventId::generate();
        $price = Money::of($input->price, $input->currency);
        $capacity = Capacity::of($input->capacity);
        $eventDate = new DateTimeImmutable($input->eventDate);

        $event = Event::create(
            $eventId,
            $input->title,
            $price,
            $capacity,
            $eventDate
        );

        $event->publish();

        $this->eventRepository->save($event);

        return new CreateEventOutput($eventId->value());
    }
}
