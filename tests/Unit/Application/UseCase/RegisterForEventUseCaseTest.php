<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase;

use App\Application\UseCase\RegisterForEvent\RegisterForEventInput;
use App\Application\UseCase\RegisterForEvent\RegisterForEventUseCase;
use App\Domain\Event\Capacity;
use App\Domain\Event\Event;
use App\Domain\Event\EventId;
use App\Domain\Exception\AlreadyRegisteredException;
use App\Domain\Exception\CapacityExceededException;
use App\Domain\Registration\RegistrationId;
use App\Domain\Registration\RegistrationStatus;
use App\Domain\Shared\Money;
use App\Domain\User\UserId;
use App\Infrastructure\Payment\MockPaymentGateway;
use App\Infrastructure\Persistence\InMemory\InMemoryEventRepository;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class RegisterForEventUseCaseTest extends TestCase
{
    private InMemoryEventRepository $eventRepository;
    private MockPaymentGateway $paymentGateway;
    private RegisterForEventUseCase $useCase;

    protected function setUp(): void
    {
        $this->eventRepository = new InMemoryEventRepository();
        $this->paymentGateway = new MockPaymentGateway();
        $this->useCase = new RegisterForEventUseCase(
            $this->eventRepository,
            $this->paymentGateway
        );
    }

    private function createPublishedEvent(int $capacity = 10, int $price = 1000): Event
    {
        $event = Event::create(
            EventId::generate(),
            'Laravel勉強会',
            Money::of($price, 'JPY'),
            Capacity::of($capacity),
            new DateTimeImmutable('+1 month')
        );
        $event->publish();
        $this->eventRepository->save($event);

        return $event;
    }

    #[Test]
    public function execute_registers_user_and_confirms_with_payment(): void
    {
        $event = $this->createPublishedEvent();
        $userId = UserId::generate();

        $input = new RegisterForEventInput(
            eventId: $event->id()->value(),
            userId: $userId->value(),
            userName: '山田太郎'
        );

        $output = $this->useCase->execute($input);

        $this->assertNotEmpty($output->registrationId);

        $savedEvent = $this->eventRepository->findById($event->id());
        $registration = $savedEvent->findRegistration(RegistrationId::fromString($output->registrationId));
        $this->assertSame(RegistrationStatus::Confirmed, $registration->status());
    }

    #[Test]
    public function execute_registers_user_and_confirms_free_event(): void
    {
        $event = $this->createPublishedEvent(price: 0);
        $userId = UserId::generate();

        $input = new RegisterForEventInput(
            eventId: $event->id()->value(),
            userId: $userId->value(),
            userName: '山田太郎'
        );

        $output = $this->useCase->execute($input);

        $savedEvent = $this->eventRepository->findById($event->id());
        $registration = $savedEvent->findRegistration(RegistrationId::fromString($output->registrationId));
        $this->assertSame(RegistrationStatus::Confirmed, $registration->status());
    }

    #[Test]
    public function execute_fails_when_event_not_found(): void
    {
        $input = new RegisterForEventInput(
            eventId: EventId::generate()->value(),
            userId: UserId::generate()->value(),
            userName: '山田太郎'
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Event not found');

        $this->useCase->execute($input);
    }

    #[Test]
    public function execute_fails_when_capacity_exceeded(): void
    {
        $event = $this->createPublishedEvent(capacity: 1);
        $event->register(UserId::generate(), \App\Domain\User\UserName::fromString('User 1'));
        $this->eventRepository->save($event);

        $input = new RegisterForEventInput(
            eventId: $event->id()->value(),
            userId: UserId::generate()->value(),
            userName: '山田太郎'
        );

        $this->expectException(CapacityExceededException::class);

        $this->useCase->execute($input);
    }

    #[Test]
    public function execute_fails_when_user_already_registered(): void
    {
        $event = $this->createPublishedEvent();
        $userId = UserId::generate();
        $event->register($userId, \App\Domain\User\UserName::fromString('山田太郎'));
        $this->eventRepository->save($event);

        $input = new RegisterForEventInput(
            eventId: $event->id()->value(),
            userId: $userId->value(),
            userName: '山田太郎'
        );

        $this->expectException(AlreadyRegisteredException::class);

        $this->useCase->execute($input);
    }
}
