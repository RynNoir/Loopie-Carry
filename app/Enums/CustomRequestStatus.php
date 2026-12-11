<?php

namespace App\Enums;

enum CustomRequestStatus: string
{
    case Diajukan = 'diajukan';
    case Ditinjau = 'ditinjau';
    case PenawaranDikirim = 'penawaran_dikirim';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Ditinjau => 'Ditinjau',
            self::PenawaranDikirim => 'Penawaran Dikirim',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Diajukan, self::PenawaranDikirim => 'waiting',
            self::Ditinjau => 'process',
            self::Disetujui => 'success',
            self::Ditolak, self::Dibatalkan => 'danger',
        };
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Diajukan => [self::Ditinjau, self::PenawaranDikirim, self::Ditolak, self::Dibatalkan],
            self::Ditinjau => [self::PenawaranDikirim, self::Ditolak, self::Dibatalkan],
            self::PenawaranDikirim => [self::Disetujui, self::Ditolak, self::Dibatalkan],
            self::Disetujui, self::Ditolak, self::Dibatalkan => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
