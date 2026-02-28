<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use App\Domain\Event\Capacity;
use App\Domain\Event\Event;
use App\Domain\Event\EventId;
use App\Domain\Event\EventStatus;
use App\Domain\Exception\AlreadyRegisteredException;
use App\Domain\Exception\CapacityExceededException;
use App\Domain\Exception\EventAlreadyStartedException;
use App\Domain\Exception\EventNotPublishedException;
use App\Domain\Exception\RegistrationCannotBeCancelledException;
use App\Domain\Exception\RegistrationNotFoundException;
use App\Domain\Registration\RegistrationStatus;
use App\Domain\Shared\Money;
use App\Domain\User\UserId;
use App\Domain\User\UserName;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    private function createPublishedEvent(
        ?EventId $id = null,
        int $capacity = 10,
        ?DateTimeImmutable $eventDate = null
    ): Event {
        $event = Event::create(
            $id ?? EventId::generate(),
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of($capacity),
            $eventDate ?? new DateTimeImmutable('+1 month')
        );
        $event->publish();

        return $event;
    }

    #[Test]
    public function create_returns_draft_event(): void
    {
        $eventId = EventId::generate();
        $event = Event::create(
            $eventId,
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of(10),
            new DateTimeImmutable('+1 month')
        );

        $this->assertTrue($event->id()->equals($eventId));
        $this->assertSame('Laravel勉強会', $event->title());
        $this->assertSame(1000, $event->price()->amount());
        $this->assertSame(10, $event->capacity()->value());
        $this->assertSame(EventStatus::Draft, $event->status());
        $this->assertEmpty($event->registrations());
    }

    #[Test]
    public function publish_changes_status_to_published(): void
    {
        $event = Event::create(
            EventId::generate(),
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of(10),
            new DateTimeImmutable('+1 month')
        );

        $event->publish();

        $this->assertSame(EventStatus::Published, $event->status());
    }

    #[Test]
    public function register_creates_registration_for_published_event(): void
    {
        $event = $this->createPublishedEvent();
        $userId = UserId::generate();
        $userName = UserName::fromString('山田太郎');

        $registration = $event->register($userId, $userName);

        $this->assertTrue($registration->userId()->equals($userId));
        $this->assertTrue($registration->userName()->equals($userName));
        $this->assertTrue($registration->eventId()->equals($event->id()));
        $this->assertSame(RegistrationStatus::Pending, $registration->status());
        $this->assertCount(1, $event->registrations());
        $this->assertSame(1, $event->activeRegistrationCount());
    }

    #[Test]
    public function register_fails_for_draft_event(): void
    {
        $event = Event::create(
            EventId::generate(),
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of(10),
            new DateTimeImmutable('+1 month')
        );
        $userId = UserId::generate();
        $userName = UserName::fromString('山田太郎');

        $this->expectException(EventNotPublishedException::class);

        $event->register($userId, $userName);
    }

    #[Test]
    public function register_fails_when_capacity_exceeded(): void
    {
        $event = $this->createPublishedEvent(capacity: 2);

        $event->register(UserId::generate(), UserName::fromString('User 1'));
        $event->register(UserId::generate(), UserName::fromString('User 2'));

        $this->expectException(CapacityExceededException::class);

        $event->register(UserId::generate(), UserName::fromString('User 3'));
    }

    #[Test]
    public function register_fails_when_user_already_registered(): void
    {
        $event = $this->createPublishedEvent();
        $userId = UserId::generate();
        $userName = UserName::fromString('山田太郎');

        $event->register($userId, $userName);

        $this->expectException(AlreadyRegisteredException::class);

        $event->register($userId, UserName::fromString('山田太郎'));
    }

    #[Test]
    public function register_fails_when_event_has_started(): void
    {
        $event = $this->createPublishedEvent(eventDate: new DateTimeImmutable('-1 day'));

        $this->expectException(EventAlreadyStartedException::class);

        $event->register(UserId::generate(), UserName::fromString('山田太郎'));
    }

    #[Test]
    public function cancel_registration_cancels_active_registration(): void
    {
        $event = $this->createPublishedEvent();
        $userId = UserId::generate();
        $userName = UserName::fromString('山田太郎');

        $registration = $event->register($userId, $userName);
        $event->cancelRegistration($registration->id());

        $this->assertSame(RegistrationStatus::Cancelled, $registration->status());
        $this->assertSame(0, $event->activeRegistrationCount());
    }

    #[Test]
    public function cancel_registration_fails_for_nonexistent_registration(): void
    {
        $event = $this->createPublishedEvent();
        $fakeRegistrationId = \App\Domain\Registration\RegistrationId::generate();

        $this->expectException(RegistrationNotFoundException::class);

        $event->cancelRegistration($fakeRegistrationId);
    }

    #[Test]
    public function cancel_registration_fails_when_event_has_started(): void
    {
        $event = $this->createPublishedEvent(eventDate: new DateTimeImmutable('+1 month'));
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

        $this->expectException(EventAlreadyStartedException::class);

        $pastEvent->cancelRegistration($registration->id());
    }

    #[Test]
    public function cancel_registration_fails_for_already_cancelled_registration(): void
    {
        $event = $this->createPublishedEvent();
        $registration = $event->register(UserId::generate(), UserName::fromString('山田太郎'));

        $event->cancelRegistration($registration->id());

        $this->expectException(RegistrationCannotBeCancelledException::class);

        $event->cancelRegistration($registration->id());
    }

    #[Test]
    public function confirm_registration_changes_status_to_confirmed(): void
    {
        $event = $this->createPublishedEvent();
        $registration = $event->register(UserId::generate(), UserName::fromString('山田太郎'));

        $event->confirmRegistration($registration->id());

        $this->assertSame(RegistrationStatus::Confirmed, $registration->status());
    }

    #[Test]
    public function has_available_capacity_returns_correct_value(): void
    {
        $event = $this->createPublishedEvent(capacity: 2);

        $this->assertTrue($event->hasAvailableCapacity());

        $event->register(UserId::generate(), UserName::fromString('User 1'));
        $this->assertTrue($event->hasAvailableCapacity());

        $event->register(UserId::generate(), UserName::fromString('User 2'));
        $this->assertFalse($event->hasAvailableCapacity());
    }

    #[Test]
    public function remaining_capacity_returns_correct_value(): void
    {
        $event = $this->createPublishedEvent(capacity: 5);

        $this->assertSame(5, $event->remainingCapacity());

        $event->register(UserId::generate(), UserName::fromString('User 1'));
        $this->assertSame(4, $event->remainingCapacity());

        $event->register(UserId::generate(), UserName::fromString('User 2'));
        $this->assertSame(3, $event->remainingCapacity());
    }

    #[Test]
    public function cancelled_registration_frees_capacity(): void
    {
        $event = $this->createPublishedEvent(capacity: 2);
        $registration = $event->register(UserId::generate(), UserName::fromString('User 1'));
        $event->register(UserId::generate(), UserName::fromString('User 2'));

        $this->assertFalse($event->hasAvailableCapacity());

        $event->cancelRegistration($registration->id());

        $this->assertTrue($event->hasAvailableCapacity());
        $this->assertSame(1, $event->remainingCapacity());
    }

    #[Test]
    public function is_registered_user_returns_correct_value(): void
    {
        $event = $this->createPublishedEvent();
        $registeredUserId = UserId::generate();
        $unregisteredUserId = UserId::generate();

        $event->register($registeredUserId, UserName::fromString('山田太郎'));

        $this->assertTrue($event->isRegisteredUser($registeredUserId));
        $this->assertFalse($event->isRegisteredUser($unregisteredUserId));
    }

    #[Test]
    public function cancelled_user_is_not_considered_registered(): void
    {
        $event = $this->createPublishedEvent();
        $userId = UserId::generate();

        $registration = $event->register($userId, UserName::fromString('山田太郎'));
        $event->cancelRegistration($registration->id());

        $this->assertFalse($event->isRegisteredUser($userId));
    }

    #[Test]
    public function reconstruct_restores_event_state(): void
    {
        $eventId = EventId::generate();
        $eventDate = new DateTimeImmutable('+1 month');

        $event = Event::reconstruct(
            $eventId,
            'Laravel勉強会',
            Money::of(1000, 'JPY'),
            Capacity::of(10),
            $eventDate,
            EventStatus::Published
        );

        $this->assertTrue($event->id()->equals($eventId));
        $this->assertSame('Laravel勉強会', $event->title());
        $this->assertSame(EventStatus::Published, $event->status());
    }
}
