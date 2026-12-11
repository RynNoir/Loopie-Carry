<?php

namespace App\Enums;

enum ProductType: string
{
    case Ready = 'ready';
    case Preorder = 'preorder';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Ready => 'Ready',
            self::Preorder => 'Pre-order',
            self::Custom => 'Custom',
        };
    }

    /** Nama warna label (Design Guideline §2.2): ready, preorder, custom. */
    public function color(): string
    {
        return $this->value;
    }

    /** Pre-order dan custom dibayar DP dulu. */
    public function usesDownPayment(): bool
    {
        return $this !== self::Ready;
    }
}
