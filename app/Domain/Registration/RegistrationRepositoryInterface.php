<?php

declare(strict_types=1);

namespace App\Domain\Registration;

use App\Domain\Event\EventId;
use App\Domain\User\UserId;

interface RegistrationRepositoryInterface
{
    public function findById(RegistrationId $id): ?Registration;

    public function save(Registration $registration): void;

    public function delete(RegistrationId $id): void;

    /** @return Registration[] */
    public function findByEventId(EventId $eventId): array;

    /** @return Registration[] */
    public function findByUserId(UserId $userId): array;
}
