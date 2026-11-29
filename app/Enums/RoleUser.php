<?php

namespace App\Enums;

enum RoleUser: string
{
    case PELAPOR = 'pelapor';
    case KOMDIS_JURUSAN = 'komdis_jurusan';
    case KOMDIS_PUSAT = 'komdis_pusat';
    case DIREKTUR = 'direktur';

    public function label(): string
    {
        return match ($this) {
            self::PELAPOR => 'Pelapor',
            self::KOMDIS_JURUSAN => 'Komdis Jurusan',
            self::KOMDIS_PUSAT => 'Komdis Pusat',
            self::DIREKTUR => 'Direktur',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::PELAPOR => 'dashboard',
            self::KOMDIS_JURUSAN => 'dashboard',
            self::KOMDIS_PUSAT => 'dashboard',
            self::DIREKTUR => 'dashboard',
        };
    }
}
