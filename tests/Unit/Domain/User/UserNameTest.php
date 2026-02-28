<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\User;

use App\Domain\User\UserName;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UserNameTest extends TestCase
{
    #[Test]
    public function from_string_creates_user_name(): void
    {
        $userName = UserName::fromString('山田太郎');

        $this->assertSame('山田太郎', $userName->value());
    }

    #[Test]
    public function from_string_trims_whitespace(): void
    {
        $userName = UserName::fromString('  山田太郎  ');

        $this->assertSame('山田太郎', $userName->value());
    }

    #[Test]
    public function from_string_rejects_empty_string(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('UserName cannot be empty');

        UserName::fromString('');
    }

    #[Test]
    public function from_string_rejects_whitespace_only(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('UserName cannot be empty');

        UserName::fromString('   ');
    }

    #[Test]
    public function from_string_rejects_too_long_name(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('UserName cannot exceed 100 characters');

        UserName::fromString(str_repeat('あ', 101));
    }

    #[Test]
    public function equals_compares_values(): void
    {
        $name1 = UserName::fromString('山田太郎');
        $name2 = UserName::fromString('山田太郎');
        $name3 = UserName::fromString('田中花子');

        $this->assertTrue($name1->equals($name2));
        $this->assertFalse($name1->equals($name3));
    }

    #[Test]
    public function to_string_returns_value(): void
    {
        $userName = UserName::fromString('山田太郎');

        $this->assertSame('山田太郎', (string) $userName);
    }
}
