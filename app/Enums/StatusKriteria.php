<?php

namespace App\Enums;

enum StatusKriteria: string
{
    case AKTIF = 'aktif';
    case ARSIP = 'arsip';

    public function label(): string
    {
        return match ($this) {
            self::AKTIF => 'Aktif',
            self::ARSIP => 'Arsip',
        };
    }
}
