<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    /** Bukti transfer sudah diunggah; jangan dikedaluwarsakan otomatis. */
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Paid = 'paid';
    case Expired = 'expired';
    case Failed = 'failed';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Pembayaran',
            self::MenungguVerifikasi => 'Menunggu Verifikasi',
            self::Paid => 'Lunas',
            self::Expired => 'Kedaluwarsa',
            self::Failed => 'Gagal',
            self::Rejected => 'Ditolak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'process',
            self::MenungguVerifikasi => 'waiting',
            self::Paid => 'success',
            self::Expired, self::Failed, self::Rejected => 'danger',
        };
    }
}
