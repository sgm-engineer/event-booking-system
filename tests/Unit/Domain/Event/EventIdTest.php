<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use App\Domain\Event\EventId;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class EventIdTest extends TestCase
{
    #[Test]
    public function generate_creates_valid_uuid(): void
    {
        $eventId = EventId::generate();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $eventId->value()
        );
    }

    #[Test]
    public function from_string_accepts_valid_uuid(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $eventId = EventId::fromString($uuid);

        $this->assertSame($uuid, $eventId->value());
    }

    #[Test]
    public function from_string_rejects_invalid_uuid(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid EventId format');

        EventId::fromString('invalid-uuid');
    }

    #[Test]
    public function equals_returns_true_for_same_value(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $eventId1 = EventId::fromString($uuid);
        $eventId2 = EventId::fromString($uuid);

        $this->assertTrue($eventId1->equals($eventId2));
    }

    #[Test]
    public function equals_returns_false_for_different_value(): void
    {
        $eventId1 = EventId::generate();
        $eventId2 = EventId::generate();

        $this->assertFalse($eventId1->equals($eventId2));
    }

    #[Test]
    public function to_string_returns_value(): void
    {
        $uuid = '550e8400-e29b-41d4-a716-446655440000';
        $eventId = EventId::fromString($uuid);

        $this->assertSame($uuid, (string) $eventId);
    }
}
