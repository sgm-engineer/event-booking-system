<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\InMemory;

use App\Domain\Event\Event;
use App\Domain\Event\EventId;
use App\Domain\Event\EventRepositoryInterface;

final class InMemoryEventRepository implements EventRepositoryInterface
{
    /** @var array<string, Event> */
    private array $events = [];

    public function findById(EventId $id): ?Event
    {
        return $this->events[$id->value()] ?? null;
    }

    public function save(Event $event): void
    {
        $this->events[$event->id()->value()] = $event;
    }

    public function delete(EventId $id): void
    {
        unset($this->events[$id->value()]);
    }

    /** @return Event[] */
    public function findAll(): array
    {
        return array_values($this->events);
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
