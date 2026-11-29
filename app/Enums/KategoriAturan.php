<?php

namespace App\Enums;

enum KategoriAturan: string
{
    case KEDISIPLINAN = 'kedisiplinan';
    case AKADEMIK = 'akademik';
    case KODE_ETIK = 'kode_etik';
    case ORMAWA = 'ormawa';

    public function label(): string
    {
        return match ($this) {
            self::KEDISIPLINAN => 'Peraturan Kedisiplinan',
            self::AKADEMIK => 'Peraturan Akademik',
            self::KODE_ETIK => 'Kode Etik & Pedoman Perilaku',
            self::ORMAWA => 'Organisasi Kemahasiswaan',
        };
    }
}
