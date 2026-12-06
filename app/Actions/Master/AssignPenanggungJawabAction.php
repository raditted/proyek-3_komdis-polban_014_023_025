<?php

namespace App\Actions\Master;

use App\Models\AnggotaKomdis;

class AssignPenanggungJawabAction
{
    /**
     * Menunjuk atau mencabut status Penanggung Jawab anggota Komdis.
     */
    public function handle(AnggotaKomdis $anggotaKomdis, bool $isPenanggungJawab = true): AnggotaKomdis
    {
        $anggotaKomdis->update([
            'is_penanggung_jawab' => $isPenanggungJawab,
        ]);

        return $anggotaKomdis;
    }
}
