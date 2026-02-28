<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase;

use App\Application\UseCase\CancelRegistration\CancelRegistrationInput;
use App\Application\UseCase\CancelRegistration\CancelRegistrationUseCase;
use App\Domain\Event\Capacity;
use App\Domain\Event\Event;
use App\Domain\Event\EventId;
use App\Domain\Exception\EventAlreadyStartedException;
use App\Domain\Exception\RegistrationCannotBeCancelledException;
use App\Domain\Exception\RegistrationNotFoundException;
use App\Domain\Registration\RegistrationId;
use App\Domain\Registration\RegistrationStatus;
use App\Domain\Shared\Money;
use App\Domain\User\UserId;
use App\Domain\User\UserName;
use App\Infrastructure\Persistence\InMemory\InMemoryEventRepository;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class CancelRegistrationUseCaseTest extends TestCase
{
    private InMemoryEventRepository $eventRepository;
    private CancelRegistrationUseCase $useCase;

    protected function setUp(): void
    {
        $this->eventRepository = new InMemoryEventRepository();
        $this->useCase = new CancelRegistrationUseCase($this->eventRepository);
    }

    private function createPublishedEventWithRegistration(): array
    {
        $event = Event::create(
            EventId::generate(),
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of(10),
            new DateTimeImmutable('+1 month')
        );
        $event->publish();
        $registration = $event->register(UserId::generate(), UserName::fromString('山田太郎'));
        $this->eventRepository->save($event);

        return [$event, $registration];
    }

    #[Test]
    public function execute_cancels_registration(): void
    {
        [$event, $registration] = $this->createPublishedEventWithRegistration();

        $input = new CancelRegistrationInput(
            eventId: $event->id()->value(),
            registrationId: $registration->id()->value()
        );

        $output = $this->useCase->execute($input);

        $this->assertTrue($output->success);

        $savedEvent = $this->eventRepository->findById($event->id());
        $cancelledRegistration = $savedEvent->findRegistration($registration->id());
        $this->assertSame(RegistrationStatus::Cancelled, $cancelledRegistration->status());
    }

    #[Test]
    public function execute_fails_when_event_not_found(): void
    {
        $input = new CancelRegistrationInput(
            eventId: EventId::generate()->value(),
            registrationId: RegistrationId::generate()->value()
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Event not found');

        $this->useCase->execute($input);
    }

    #[Test]
    public function execute_fails_when_registration_not_found(): void
    {
        [$event, $_] = $this->createPublishedEventWithRegistration();

        $input = new CancelRegistrationInput(
            eventId: $event->id()->value(),
            registrationId: RegistrationId::generate()->value()
        );

        $this->expectException(RegistrationNotFoundException::class);

        $this->useCase->execute($input);
    }

    #[Test]
    public function execute_fails_when_already_cancelled(): void
    {
        [$event, $registration] = $this->createPublishedEventWithRegistration();
        $event->cancelRegistration($registration->id());
        $this->eventRepository->save($event);

        $input = new CancelRegistrationInput(
            eventId: $event->id()->value(),
            registrationId: $registration->id()->value()
        );

        $this->expectException(RegistrationCannotBeCancelledException::class);

        $this->useCase->execute($input);
    }

    #[Test]
    public function execute_fails_when_event_has_started(): void
    {
        $event = Event::create(
            EventId::generate(),
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of(10),
            new DateTimeImmutable('+1 month')
        );
        $event->publish();
        $registration = $event->register(UserId::generate(), UserName::fromString('山田太郎'));

        $pastEvent = Event::reconstruct(
            $event->id(),
            $event->title(),
            $event->price(),
            $event->capacity(),
            new DateTimeImmutable('-1 day'),
            $event->status(),
            $event->registrations()
        );
        $this->eventRepository->save($pastEvent);

        $input = new CancelRegistrationInput(
            eventId: $pastEvent->id()->value(),
            registrationId: $registration->id()->value()
        );

        $this->expectException(EventAlreadyStartedException::class);

        $this->useCase->execute($input);
    }
}
