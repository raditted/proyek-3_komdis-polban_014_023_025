<?php

namespace App\Actions\Master;

use App\Enums\StatusKriteria;
use App\Models\KriteriaPelanggaran;
use Illuminate\Support\Facades\DB;

class CreateKriteriaAction
{
    /**
     * Menerbitkan kriteria pelanggaran baru versi 1 dengan status aktif.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data): KriteriaPelanggaran
    {
        return DB::transaction(fn (): KriteriaPelanggaran => KriteriaPelanggaran::query()->create([
            'kode' => $data['kode'],
            'versi' => 1,
            'parent_id' => null,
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
        ]));
    }
}
