<?php

namespace App\Enums;

enum JenisBukti: string
{
    case SURAT = 'surat';
    case FOTO = 'foto';
    case DOKUMEN = 'dokumen';

    public function label(): string
    {
        return match ($this) {
            self::SURAT => 'Surat',
            self::FOTO => 'Foto',
            self::DOKUMEN => 'Dokumen',
        };
    }
}
