<?php

declare(strict_types=1);

namespace App\Application\UseCase\CancelRegistration;

use App\Domain\Event\EventId;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\Registration\RegistrationId;
use RuntimeException;

final readonly class CancelRegistrationUseCase
{
    public function __construct(
        private EventRepositoryInterface $eventRepository
    ) {
    }

    public function execute(CancelRegistrationInput $input): CancelRegistrationOutput
    {
        $eventId = EventId::fromString($input->eventId);
        $registrationId = RegistrationId::fromString($input->registrationId);

        $event = $this->eventRepository->findById($eventId);
        if ($event === null) {
            throw new RuntimeException("Event not found: {$input->eventId}");
        }

        $event->cancelRegistration($registrationId);

        $this->eventRepository->save($event);

        return new CancelRegistrationOutput(true);
    }
}
