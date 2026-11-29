<?php

namespace App\Enums;

enum TingkatPelanggaran: string
{
    case RINGAN = 'ringan';
    case SEDANG = 'sedang';
    case BERAT = 'berat';

    public function label(): string
    {
        return match ($this) {
            self::RINGAN => 'Ringan',
            self::SEDANG => 'Sedang',
            self::BERAT => 'Berat',
        };
    }

    public function severityRank(): int
    {
        return match ($this) {
            self::RINGAN => 1,
            self::SEDANG => 2,
            self::BERAT => 3,
        };
    }
}
