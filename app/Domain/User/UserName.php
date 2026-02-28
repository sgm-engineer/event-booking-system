<?php

declare(strict_types=1);

namespace App\Domain\User;

use InvalidArgumentException;

final readonly class UserName
{
    private const MIN_LENGTH = 1;
    private const MAX_LENGTH = 100;

    private function __construct(
        private string $value
    ) {
    }

    public static function fromString(string $value): self
    {
        $trimmed = trim($value);

        if (strlen($trimmed) < self::MIN_LENGTH) {
            throw new InvalidArgumentException('UserName cannot be empty');
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            throw new InvalidArgumentException(
                sprintf('UserName cannot exceed %d characters', self::MAX_LENGTH)
            );
        }

        return new self($trimmed);
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
