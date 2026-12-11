<?php

namespace App\Enums;

enum PaymentKind: string
{
    case Dp = 'dp';
    case Remaining = 'remaining';
    case Full = 'full';

    public function label(): string
    {
        return match ($this) {
            self::Dp => 'DP',
            self::Remaining => 'Pelunasan',
            self::Full => 'Lunas',
        };
    }

    public function color(): string
    {
        return $this === self::Dp ? 'waiting' : 'success';
    }
}
