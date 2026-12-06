<?php

namespace App\Actions\Master;

use App\Enums\StatusKriteria;
use App\Models\KriteriaPelanggaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateKriteriaVersionAction
{
    /**
     * Memperbarui kriteria aktif dengan mengarsipkan versi lama dan membuat versi baru (BR-07).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(KriteriaPelanggaran $kriteria, array $data): KriteriaPelanggaran
    {
        if ($kriteria->status !== StatusKriteria::AKTIF) {
            throw ValidationException::withMessages([
                'kriteria' => 'Kriteria yang sudah berstatus arsip tidak dapat diperbarui menjadi versi baru.',
            ]);
        }

        return DB::transaction(function () use ($kriteria, $data): KriteriaPelanggaran {
            $kriteria->update([
                'status' => StatusKriteria::ARSIP,
            ]);

            $latestVersion = (int) KriteriaPelanggaran::query()
                ->where('kode', $kriteria->kode)
                ->max('versi');

            return KriteriaPelanggaran::query()->create([
                'kode' => $kriteria->kode,
                'versi' => $latestVersion + 1,
                'parent_id' => $kriteria->id,
                'kategori_aturan' => $data['kategori_aturan'],
                'nama_pelanggaran' => $data['nama_pelanggaran'],
                'tingkat' => $data['tingkat'],
                'dokumen_sumber' => $data['dokumen_sumber'],
                'pasal' => $data['pasal'],
                'tautan_resmi' => $data['tautan_resmi'] ?? null,
                'deskripsi' => $data['deskripsi'],
                'sanksi_minimal' => $data['sanksi_minimal'],
                'sanksi_maksimal' => $data['sanksi_maksimal'],
                'sanksi_acuan' => $data['sanksi_acuan'] ?? null,
                'status' => StatusKriteria::AKTIF,
            ]);
        });
    }
}
