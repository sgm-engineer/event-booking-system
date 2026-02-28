<?php

declare(strict_types=1);

namespace App\Domain\Registration;

use App\Domain\Event\EventId;
use App\Domain\User\UserId;
use App\Domain\User\UserName;
use DateTimeImmutable;

final class Registration
{
    private function __construct(
        private RegistrationId $id,
        private EventId $eventId,
        private UserId $userId,
        private UserName $userName,
        private RegistrationStatus $status,
        private DateTimeImmutable $registeredAt
    ) {
    }

    public static function create(
        RegistrationId $id,
        EventId $eventId,
        UserId $userId,
        UserName $userName
    ): self {
        return new self(
            $id,
            $eventId,
            $userId,
            $userName,
            RegistrationStatus::Pending,
            new DateTimeImmutable()
        );
    }

    public static function reconstruct(
        RegistrationId $id,
        EventId $eventId,
        UserId $userId,
        UserName $userName,
        RegistrationStatus $status,
        DateTimeImmutable $registeredAt
    ): self {
        return new self($id, $eventId, $userId, $userName, $status, $registeredAt);
    }

    public function id(): RegistrationId
    {
        return $this->id;
    }

    public function eventId(): EventId
    {
        return $this->eventId;
    }

    public function userId(): UserId
    {
        return $this->userId;
    }

    public function userName(): UserName
    {
        return $this->userName;
    }

    public function status(): RegistrationStatus
    {
        return $this->status;
    }

    public function registeredAt(): DateTimeImmutable
    {
        return $this->registeredAt;
    }

    public function confirm(): void
    {
        $this->status = RegistrationStatus::Confirmed;
    }

    public function cancel(): void
    {
        $this->status = RegistrationStatus::Cancelled;
    }

    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function canBeCancelled(): bool
    {
        return $this->status->canBeCancelled();
    }
}
