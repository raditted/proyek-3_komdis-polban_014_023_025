<?php

namespace App\Enums;

enum StatusKeputusanDirektur: string
{
    case DISETUJUI = 'disetujui';
    case DIUBAH = 'diubah';
    case DITOLAK = 'ditolak';

    public function label(): string
    {
        return match ($this) {
            self::DISETUJUI => 'Disetujui',
            self::DIUBAH => 'Diubah',
            self::DITOLAK => 'Ditolak',
        };
    }
}
