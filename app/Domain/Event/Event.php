<?php

declare(strict_types=1);

namespace App\Domain\Event;

use App\Domain\Exception\AlreadyRegisteredException;
use App\Domain\Exception\CapacityExceededException;
use App\Domain\Exception\EventAlreadyStartedException;
use App\Domain\Exception\EventNotPublishedException;
use App\Domain\Exception\RegistrationCannotBeCancelledException;
use App\Domain\Exception\RegistrationNotFoundException;
use App\Domain\Registration\Registration;
use App\Domain\Registration\RegistrationId;
use App\Domain\Shared\Money;
use App\Domain\User\UserId;
use App\Domain\User\UserName;
use DateTimeImmutable;

final class Event
{
    /** @var array<string, Registration> */
    private array $registrations = [];

    private function __construct(
        private EventId $id,
        private string $title,
        private Money $price,
        private Capacity $capacity,
        private DateTimeImmutable $eventDate,
        private EventStatus $status
    ) {
    }

    public static function create(
        EventId $id,
        string $title,
        Money $price,
        Capacity $capacity,
        DateTimeImmutable $eventDate
    ): self {
        return new self(
            $id,
            $title,
            $price,
            $capacity,
            $eventDate,
            EventStatus::Draft
        );
    }

    public static function reconstruct(
        EventId $id,
        string $title,
        Money $price,
        Capacity $capacity,
        DateTimeImmutable $eventDate,
        EventStatus $status,
        array $registrations = []
    ): self {
        $event = new self($id, $title, $price, $capacity, $eventDate, $status);
        foreach ($registrations as $registration) {
            $event->registrations[$registration->id()->value()] = $registration;
        }

        return $event;
    }

    public function id(): EventId
    {
        return $this->id;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function price(): Money
    {
        return $this->price;
    }

    public function capacity(): Capacity
    {
        return $this->capacity;
    }

    public function eventDate(): DateTimeImmutable
    {
        return $this->eventDate;
    }

    public function status(): EventStatus
    {
        return $this->status;
    }

    /** @return array<string, Registration> */
    public function registrations(): array
    {
        return $this->registrations;
    }

    public function publish(): void
    {
        $this->status = EventStatus::Published;
    }

    public function close(): void
    {
        $this->status = EventStatus::Closed;
    }

    public function cancel(): void
    {
        $this->status = EventStatus::Cancelled;
    }

    public function register(UserId $userId, UserName $userName): Registration
    {
        $this->ensureCanRegister($userId);

        $registrationId = RegistrationId::generate();
        $registration = Registration::create(
            $registrationId,
            $this->id,
            $userId,
            $userName
        );

        $this->registrations[$registrationId->value()] = $registration;

        return $registration;
    }

    public function cancelRegistration(RegistrationId $registrationId): void
    {
        $registration = $this->findRegistration($registrationId);

        if (!$registration->canBeCancelled()) {
            throw new RegistrationCannotBeCancelledException($registrationId);
        }

        $this->ensureNotStarted();

        $registration->cancel();
    }

    public function confirmRegistration(RegistrationId $registrationId): void
    {
        $registration = $this->findRegistration($registrationId);
        $registration->confirm();
    }

    public function findRegistration(RegistrationId $registrationId): Registration
    {
        $registration = $this->registrations[$registrationId->value()] ?? null;

        if ($registration === null) {
            throw new RegistrationNotFoundException($registrationId);
        }

        return $registration;
    }

    public function activeRegistrationCount(): int
    {
        return count(array_filter(
            $this->registrations,
            fn(Registration $r) => $r->isActive()
        ));
    }

    public function hasAvailableCapacity(): bool
    {
        return $this->capacity->hasRoom($this->activeRegistrationCount());
    }

    public function remainingCapacity(): int
    {
        return $this->capacity->remainingSlots($this->activeRegistrationCount());
    }

    public function isRegisteredUser(UserId $userId): bool
    {
        foreach ($this->registrations as $registration) {
            if ($registration->userId()->equals($userId) && $registration->isActive()) {
                return true;
            }
        }

        return false;
    }

    public function hasStarted(): bool
    {
        return $this->eventDate <= new DateTimeImmutable();
    }

    private function ensureCanRegister(UserId $userId): void
    {
        if (!$this->status->canAcceptRegistrations()) {
            throw new EventNotPublishedException($this->id);
        }

        $this->ensureNotStarted();

        if ($this->isRegisteredUser($userId)) {
            throw new AlreadyRegisteredException($this->id, $userId);
        }

        if (!$this->hasAvailableCapacity()) {
            throw new CapacityExceededException($this->id);
        }
    }

    private function ensureNotStarted(): void
    {
        if ($this->hasStarted()) {
            throw new EventAlreadyStartedException($this->id);
        }
    }
}
