<?php

declare(strict_types=1);

namespace App\Application\UseCase\RegisterForEvent;

use App\Application\Service\PaymentServiceInterface;
use App\Domain\Event\EventId;
use App\Domain\Event\EventRepositoryInterface;
use App\Domain\User\UserId;
use App\Domain\User\UserName;
use RuntimeException;

final readonly class RegisterForEventUseCase
{
    public function __construct(
        private EventRepositoryInterface $eventRepository,
        private PaymentServiceInterface $paymentService
    ) {
    }

    public function execute(RegisterForEventInput $input): RegisterForEventOutput
    {
        $eventId = EventId::fromString($input->eventId);
        $userId = UserId::fromString($input->userId);
        $userName = UserName::fromString($input->userName);

        $event = $this->eventRepository->findById($eventId);
        if ($event === null) {
            throw new RuntimeException("Event not found: {$input->eventId}");
        }

        $registration = $event->register($userId, $userName);

        if (!$event->price()->isZero()) {
            $paymentResult = $this->paymentService->charge(
                $userId->value(),
                $event->price()->amount(),
                $event->price()->currency()
            );

            if ($paymentResult->isSuccessful()) {
                $event->confirmRegistration($registration->id());
            }
        } else {
            $event->confirmRegistration($registration->id());
        }

        $this->eventRepository->save($event);

        return new RegisterForEventOutput($registration->id()->value());
    }
}
