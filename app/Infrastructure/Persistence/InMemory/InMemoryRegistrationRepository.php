<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\InMemory;

use App\Domain\Event\EventId;
use App\Domain\Registration\Registration;
use App\Domain\Registration\RegistrationId;
use App\Domain\Registration\RegistrationRepositoryInterface;
use App\Domain\User\UserId;

final class InMemoryRegistrationRepository implements RegistrationRepositoryInterface
{
    /** @var array<string, Registration> */
    private array $registrations = [];

    public function findById(RegistrationId $id): ?Registration
    {
        return $this->registrations[$id->value()] ?? null;
    }

    public function save(Registration $registration): void
    {
        $this->registrations[$registration->id()->value()] = $registration;
    }

    public function delete(RegistrationId $id): void
    {
        unset($this->registrations[$id->value()]);
    }

    /** @return Registration[] */
    public function findByEventId(EventId $eventId): array
    {
        return array_values(array_filter(
            $this->registrations,
            fn(Registration $r) => $r->eventId()->equals($eventId)
        ));
    }

    /** @return Registration[] */
    public function findByUserId(UserId $userId): array
    {
        return array_values(array_filter(
            $this->registrations,
            fn(Registration $r) => $r->userId()->equals($userId)
        ));
    }

    public function clear(): void
    {
        $this->registrations = [];
    }
}
