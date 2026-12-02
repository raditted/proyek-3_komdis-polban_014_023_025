<?php

namespace App\Enums;

enum JenisCatatanInvestigasi: string
{
    case WAWANCARA_TERLAPOR = 'wawancara_terlapor';
    case WAWANCARA_SAKSI = 'wawancara_saksi';
    case PEMBELAAN_TERLAPOR = 'pembelaan_terlapor';
    case PEMANGGILAN_TERTULIS = 'pemanggilan_tertulis';
    case DATA_PENDUKUNG = 'data_pendukung';

    public function label(): string
    {
        return match ($this) {
            self::WAWANCARA_TERLAPOR => 'Wawancara Terlapor',
            self::WAWANCARA_SAKSI => 'Wawancara Saksi',
            self::PEMBELAAN_TERLAPOR => 'Pembelaan Terlapor',
            self::PEMANGGILAN_TERTULIS => 'Pemanggilan Tertulis',
            self::DATA_PENDUKUNG => 'Data Pendukung',
        };
    }
}
