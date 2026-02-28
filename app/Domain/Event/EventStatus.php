<?php

declare(strict_types=1);

namespace App\Domain\Event;

enum EventStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function canAcceptRegistrations(): bool
    {
        return $this === self::Published;
    }

    public function canBeCancelled(): bool
    {
        return $this === self::Draft || $this === self::Published;
    }

    public function canBePublished(): bool
    {
        return $this === self::Draft;
    }

    public function canBeClosed(): bool
    {
        return $this === self::Published;
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => '下書き',
            self::Published => '公開中',
            self::Closed => '終了',
            self::Cancelled => 'キャンセル済み',
        };
    }
}
