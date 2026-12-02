<?php

namespace App\Enums;

enum LuasDampak: string
{
    case ORGANISASI_MAHASISWA = 'organisasi_mahasiswa';
    case KELUARGA_BESAR_POLBAN = 'keluarga_besar_polban';
    case POLBAN_DAN_NEGARA = 'polban_dan_negara';

    public function label(): string
    {
        return match ($this) {
            self::ORGANISASI_MAHASISWA => 'Organisasi Mahasiswa',
            self::KELUARGA_BESAR_POLBAN => 'Keluarga Besar Mahasiswa Polban',
            self::POLBAN_DAN_NEGARA => 'Polban dan Negara',
        };
    }

    /**
     * Pemetaan luas dampak ke tingkat pelanggaran sesuai BR-08.
     */
    public function defaultTingkat(): TingkatPelanggaran
    {
        return match ($this) {
            self::ORGANISASI_MAHASISWA => TingkatPelanggaran::RINGAN,
            self::KELUARGA_BESAR_POLBAN => TingkatPelanggaran::SEDANG,
            self::POLBAN_DAN_NEGARA => TingkatPelanggaran::BERAT,
        };
    }
}
