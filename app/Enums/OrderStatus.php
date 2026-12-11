<?php

namespace App\Enums;

enum OrderStatus: string
{
    case MenungguDp = 'menunggu_dp';
    case DpDibayar = 'dp_dibayar';
    case Diproduksi = 'diproduksi';
    case FotoHasilDikirim = 'foto_hasil_dikirim';
    case MenungguPelunasan = 'menunggu_pelunasan';
    case MenungguPembayaran = 'menunggu_pembayaran';
    case Lunas = 'lunas';
    case Dikemas = 'dikemas';
    case Dikirim = 'dikirim';
    case Selesai = 'selesai';
    case Dibatalkan = 'dibatalkan';
    case Kedaluwarsa = 'kedaluwarsa';

    public function label(): string
    {
        return match ($this) {
            self::MenungguDp => 'Menunggu DP',
            self::DpDibayar => 'DP Dibayar',
            self::Diproduksi => 'Diproduksi',
            self::FotoHasilDikirim => 'Foto Hasil Dikirim',
            self::MenungguPelunasan => 'Menunggu Pelunasan',
            self::MenungguPembayaran => 'Menunggu Pembayaran',
            self::Lunas => 'Lunas',
            self::Dikemas => 'Dikemas',
            self::Dikirim => 'Dikirim',
            self::Selesai => 'Selesai',
            self::Dibatalkan => 'Dibatalkan',
            self::Kedaluwarsa => 'Kedaluwarsa',
        };
    }

    /** Nama warna badge (Design Guideline §2.3): success, waiting, process, danger. */
    public function color(): string
    {
        return match ($this) {
            self::Lunas, self::Selesai => 'success',
            self::MenungguDp, self::DpDibayar, self::MenungguPelunasan, self::MenungguPembayaran => 'waiting',
            self::Diproduksi, self::FotoHasilDikirim, self::Dikemas, self::Dikirim => 'process',
            self::Dibatalkan, self::Kedaluwarsa => 'danger',
        };
    }

    /** Status awal pesanan baru. */
    public static function initialFor(ProductType $type): self
    {
        return $type->usesDownPayment() ? self::MenungguDp : self::MenungguPembayaran;
    }

    /**
     * Status berikutnya yang diizinkan.
     * Telat bayar DP/pembayaran → kedaluwarsa; telat pelunasan → dibatalkan.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::MenungguDp => [self::DpDibayar, self::Kedaluwarsa, self::Dibatalkan],
            self::DpDibayar => [self::Diproduksi, self::Dibatalkan],
            self::Diproduksi => [self::FotoHasilDikirim, self::Dibatalkan],
            self::FotoHasilDikirim => [self::MenungguPelunasan, self::Dibatalkan],
            self::MenungguPelunasan => [self::Lunas, self::Dibatalkan],
            self::MenungguPembayaran => [self::Lunas, self::Kedaluwarsa, self::Dibatalkan],
            self::Lunas => [self::Dikemas, self::Dibatalkan],
            self::Dikemas => [self::Dikirim],
            self::Dikirim => [self::Selesai],
            self::Selesai, self::Dibatalkan, self::Kedaluwarsa => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}
