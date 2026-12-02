<?php

namespace App\Enums;

enum RoleUser: string
{
    case KOMDIS_PUSAT = 'komdis_pusat';
    case DIREKTUR = 'direktur';

    public function label(): string
    {
        return match ($this) {
            self::KOMDIS_PUSAT => 'Komdis Pusat',
            self::DIREKTUR => 'Direktur',
        };
    }

    public function homeRoute(): string
    {
        return match ($this) {
            self::KOMDIS_PUSAT => 'dashboard',
            self::DIREKTUR => 'dashboard',
        };
    }
}
