<?php

declare(strict_types=1);

namespace KiraKyuukyoku\AltchaBundle\Enum;

enum Complexity: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function iterations(): int
    {
        return match ($this) {
            self::Low => 5_000,
            self::Medium => 50_000,
            self::High => 200_000,
        };
    }
}
