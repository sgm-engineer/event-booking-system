<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Event;

use App\Domain\Event\Capacity;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CapacityTest extends TestCase
{
    #[Test]
    public function of_creates_capacity_with_valid_value(): void
    {
        $capacity = Capacity::of(10);

        $this->assertSame(10, $capacity->value());
    }

    #[Test]
    public function of_rejects_zero_capacity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Capacity must be at least 1');

        Capacity::of(0);
    }

    #[Test]
    public function of_rejects_negative_capacity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Capacity must be at least 1');

        Capacity::of(-5);
    }

    #[Test]
    public function has_room_returns_true_when_under_capacity(): void
    {
        $capacity = Capacity::of(10);

        $this->assertTrue($capacity->hasRoom(5));
        $this->assertTrue($capacity->hasRoom(9));
    }

    #[Test]
    public function has_room_returns_false_when_at_capacity(): void
    {
        $capacity = Capacity::of(10);

        $this->assertFalse($capacity->hasRoom(10));
        $this->assertFalse($capacity->hasRoom(15));
    }

    #[Test]
    public function remaining_slots_calculates_correctly(): void
    {
        $capacity = Capacity::of(10);

        $this->assertSame(7, $capacity->remainingSlots(3));
        $this->assertSame(0, $capacity->remainingSlots(10));
        $this->assertSame(0, $capacity->remainingSlots(15));
    }

    #[Test]
    public function is_full_returns_correct_value(): void
    {
        $capacity = Capacity::of(10);

        $this->assertFalse($capacity->isFull(5));
        $this->assertTrue($capacity->isFull(10));
        $this->assertTrue($capacity->isFull(15));
    }

    #[Test]
    public function equals_compares_values(): void
    {
        $capacity1 = Capacity::of(10);
        $capacity2 = Capacity::of(10);
        $capacity3 = Capacity::of(5);

        $this->assertTrue($capacity1->equals($capacity2));
        $this->assertFalse($capacity1->equals($capacity3));
    }
}
