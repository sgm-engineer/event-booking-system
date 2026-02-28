<?php

declare(strict_types=1);

namespace App\Domain\Event;

use InvalidArgumentException;

final readonly class Capacity
{
    private const MIN_CAPACITY = 1;

    private function __construct(
        private int $value
    ) {
    }

    public static function of(int $value): self
    {
        if ($value < self::MIN_CAPACITY) {
            throw new InvalidArgumentException(
                sprintf('Capacity must be at least %d', self::MIN_CAPACITY)
            );
        }

        return new self($value);
    }

    public function value(): int
    {
        return $this->value;
    }

    public function hasRoom(int $currentCount): bool
    {
        return $currentCount < $this->value;
    }

    public function remainingSlots(int $currentCount): int
    {
        return max(0, $this->value - $currentCount);
    }

    public function isFull(int $currentCount): bool
    {
        return $currentCount >= $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }
}
