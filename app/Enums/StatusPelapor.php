<?php

namespace App\Enums;

enum StatusPelapor: string
{
    case MAHASISWA = 'mahasiswa';
    case DOSEN = 'dosen';
    case KAJUR = 'kajur';
    case STAF = 'staf';
    case LAINNYA = 'lainnya';

    public function label(): string
    {
        return match ($this) {
            self::MAHASISWA => 'Mahasiswa',
            self::DOSEN => 'Dosen',
            self::KAJUR => 'Ketua Jurusan',
            self::STAF => 'Staf / Tendik',
            self::LAINNYA => 'Lainnya',
        };
    }
}
