<?php

namespace App\Enums;

enum JenisAnggotaKomdis: string
{
    case PUSAT = 'pusat';
    case JURUSAN = 'jurusan';

    public function label(): string
    {
        return match ($this) {
            self::PUSAT => 'Komdis Pusat',
            self::JURUSAN => 'Komdis Jurusan',
        };
    }
}
