<?php

declare(strict_types=1);

namespace App\Domain\Registration;

enum RegistrationStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    public function canBeCancelled(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }

    public function canBeConfirmed(): bool
    {
        return $this === self::Pending;
    }

    public function isActive(): bool
    {
        return $this === self::Pending || $this === self::Confirmed;
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => '申込中',
            self::Confirmed => '確定',
            self::Cancelled => 'キャンセル済み',
        };
    }
}
