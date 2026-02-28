<?php

declare(strict_types=1);

namespace App\Domain\Event;

interface EventRepositoryInterface
{
    public function findById(EventId $id): ?Event;

    public function save(Event $event): void;

    public function delete(EventId $id): void;

    /** @return Event[] */
    public function findAll(): array;
}
