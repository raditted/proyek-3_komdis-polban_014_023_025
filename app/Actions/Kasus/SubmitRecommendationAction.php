<?php

namespace App\Actions\Kasus;

use App\Enums\JenisCatatanInvestigasi;
use App\Enums\LuasDampak;
use App\Enums\StatusKasus;
use App\Enums\TingkatPelanggaran;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitRecommendationAction
{
    /**
     * Menetapkan tingkat pelanggaran dan mengirim 1 rekomendasi sanksi terberat ke Direktur (FR-07, BR-03, BR-08, BR-09).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Laporan $laporan, User $actor, array $data): RekomendasiKeputusan
    {
        if ($laporan->status !== StatusKasus::DALAM_INVESTIGASI) {
            throw ValidationException::withMessages([
                'status' => 'Rekomendasi sanksi hanya dapat dikirim saat kasus berstatus Dalam Investigasi.',
            ]);
        }

        $hasInvestigasiRecord = $laporan->catatanInvestigasi()
            ->whereIn('jenis_catatan', [
                JenisCatatanInvestigasi::WAWANCARA_TERLAPOR->value,
                JenisCatatanInvestigasi::WAWANCARA_SAKSI->value,
                JenisCatatanInvestigasi::DATA_PENDUKUNG->value,
            ])
            ->exists();

        if (! $hasInvestigasiRecord) {
            throw ValidationException::withMessages([
                'catatan_investigasi' => 'Syarat BR-03 belum terpenuhi: wajib ada minimal 1 catatan wawancara atau data pendukung sebelum mengirim rekomendasi.',
            ]);
        }

        $hasPembelaan = $laporan->catatanInvestigasi()
            ->where('jenis_catatan', JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR->value)
            ->exists();

        $unattendedSummonsCount = $laporan->catatanInvestigasi()
            ->where('jenis_catatan', JenisCatatanInvestigasi::PEMANGGILAN_TERTULIS->value)
            ->where('dihadiri', false)
            ->count();

        if (! $hasPembelaan && $unattendedSummonsCount < 2) {
            throw ValidationException::withMessages([
                'pembelaan' => 'Syarat BR-09 belum terpenuhi: wajib ada minimal 1 catatan pembelaan terlapor atau minimal 2 kali pemanggilan tertulis yang tidak dihadiri.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $actor, $data): RekomendasiKeputusan {
            $dasarPenetapan = trim((string) $data['dasar_penetapan']);

            $rekomendasi = RekomendasiKeputusan::query()->updateOrCreate(
                ['laporan_id' => $laporan->id],
                [
                    'kriteria_ditetapkan_id' => (int) $data['kriteria_ditetapkan_id'],
                    'tingkat_ditetapkan' => TingkatPelanggaran::from((string) $data['tingkat_ditetapkan'])->value,
                    'luas_dampak' => LuasDampak::from((string) $data['luas_dampak'])->value,
                    'dasar_penetapan' => $dasarPenetapan,
                    'rekomendasi_sanksi' => trim((string) $data['rekomendasi_sanksi']),
                    'direktur_id' => null,
                    'status_keputusan' => null,
                    'diputuskan_pada' => null,
                ],
            );

            $laporan->transitionTo(
                StatusKasus::MENUNGGU_KEPUTUSAN,
                $actor,
                $dasarPenetapan,
            );

            return $rekomendasi;
        });
    }
}
