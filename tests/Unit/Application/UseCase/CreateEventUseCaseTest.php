<?php

declare(strict_types=1);

namespace Tests\Unit\Application\UseCase;

use App\Application\UseCase\CreateEvent\CreateEventInput;
use App\Application\UseCase\CreateEvent\CreateEventUseCase;
use App\Domain\Event\EventId;
use App\Domain\Event\EventStatus;
use App\Infrastructure\Persistence\InMemory\InMemoryEventRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CreateEventUseCaseTest extends TestCase
{
    private InMemoryEventRepository $eventRepository;
    private CreateEventUseCase $useCase;

    protected function setUp(): void
    {
        $this->eventRepository = new InMemoryEventRepository();
        $this->useCase = new CreateEventUseCase($this->eventRepository);
    }

    #[Test]
    public function execute_creates_event(): void
    {
        $input = new CreateEventInput(
            title: 'Laravel勉強会',
            price: 1000,
            currency: 'JPY',
            capacity: 10,
            eventDate: '2026-04-01'
        );

        $output = $this->useCase->execute($input);

        $this->assertNotEmpty($output->eventId);

        $event = $this->eventRepository->findById(EventId::fromString($output->eventId));
        $this->assertNotNull($event);
        $this->assertSame('Laravel勉強会', $event->title());
        $this->assertSame(1000, $event->price()->amount());
        $this->assertSame('JPY', $event->price()->currency());
        $this->assertSame(10, $event->capacity()->value());
        $this->assertSame(EventStatus::Published, $event->status());
    }

    #[Test]
    public function execute_creates_event_with_zero_price(): void
    {
        $input = new CreateEventInput(
            title: '無料イベント',
            price: 0,
            currency: 'JPY',
            capacity: 100,
            eventDate: '2026-05-01'
        );

        $output = $this->useCase->execute($input);

        $event = $this->eventRepository->findById(EventId::fromString($output->eventId));
        $this->assertNotNull($event);
        $this->assertTrue($event->price()->isZero());
    }
}
