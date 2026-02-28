<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Shared;

use App\Domain\Shared\Money;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[Test]
    public function of_creates_money_with_valid_values(): void
    {
        $money = Money::of(1000, 'JPY');

        $this->assertSame(1000, $money->amount());
        $this->assertSame('JPY', $money->currency());
    }

    #[Test]
    public function of_defaults_to_jpy(): void
    {
        $money = Money::of(1000);

        $this->assertSame('JPY', $money->currency());
    }

    #[Test]
    public function of_rejects_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Money amount cannot be negative');

        Money::of(-100);
    }

    #[Test]
    public function of_rejects_invalid_currency_code(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency code must be 3 characters');

        Money::of(100, 'INVALID');
    }

    #[Test]
    public function add_returns_sum(): void
    {
        $money1 = Money::of(1000, 'JPY');
        $money2 = Money::of(500, 'JPY');

        $result = $money1->add($money2);

        $this->assertSame(1500, $result->amount());
        $this->assertSame('JPY', $result->currency());
    }

    #[Test]
    public function add_fails_with_different_currencies(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency mismatch');

        $money1 = Money::of(1000, 'JPY');
        $money2 = Money::of(100, 'USD');

        $money1->add($money2);
    }

    #[Test]
    public function subtract_returns_difference(): void
    {
        $money1 = Money::of(1000, 'JPY');
        $money2 = Money::of(300, 'JPY');

        $result = $money1->subtract($money2);

        $this->assertSame(700, $result->amount());
    }

    #[Test]
    public function subtract_fails_when_result_would_be_negative(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot subtract: result would be negative');

        $money1 = Money::of(100, 'JPY');
        $money2 = Money::of(200, 'JPY');

        $money1->subtract($money2);
    }

    #[Test]
    public function multiply_returns_product(): void
    {
        $money = Money::of(1000, 'JPY');

        $result = $money->multiply(3);

        $this->assertSame(3000, $result->amount());
    }

    #[Test]
    public function multiply_fails_with_negative_multiplier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Multiplier cannot be negative');

        $money = Money::of(1000, 'JPY');
        $money->multiply(-2);
    }

    #[Test]
    public function equals_compares_amount_and_currency(): void
    {
        $money1 = Money::of(1000, 'JPY');
        $money2 = Money::of(1000, 'JPY');
        $money3 = Money::of(500, 'JPY');
        $money4 = Money::of(1000, 'USD');

        $this->assertTrue($money1->equals($money2));
        $this->assertFalse($money1->equals($money3));
        $this->assertFalse($money1->equals($money4));
    }

    #[Test]
    public function is_zero_returns_correct_value(): void
    {
        $zero = Money::of(0, 'JPY');
        $nonZero = Money::of(100, 'JPY');

        $this->assertTrue($zero->isZero());
        $this->assertFalse($nonZero->isZero());
    }

    #[Test]
    public function format_returns_formatted_string(): void
    {
        $jpy = Money::of(1000, 'JPY');
        $usd = Money::of(1000, 'USD');

        $this->assertSame('¥1,000', $jpy->format());
        $this->assertSame('USD 1,000', $usd->format());
    }

    #[Test]
    public function comparison_methods_work_correctly(): void
    {
        $money1 = Money::of(1000, 'JPY');
        $money2 = Money::of(500, 'JPY');

        $this->assertTrue($money1->isGreaterThan($money2));
        $this->assertFalse($money1->isLessThan($money2));
        $this->assertTrue($money2->isLessThan($money1));
    }
}
