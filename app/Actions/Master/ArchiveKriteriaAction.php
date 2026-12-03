<?php

namespace App\Actions\Master;

use App\Enums\StatusKriteria;
use App\Models\KriteriaPelanggaran;

class ArchiveKriteriaAction
{
    /**
     * Mengarsipkan kriteria pelanggaran tanpa menghapus riwayat referensi kasus lama (BR-07).
     */
    public function handle(KriteriaPelanggaran $kriteria): KriteriaPelanggaran
    {
        if ($kriteria->status !== StatusKriteria::ARSIP) {
            $kriteria->update([
                'status' => StatusKriteria::ARSIP,
            ]);
        }

        return $kriteria;
    }
}
