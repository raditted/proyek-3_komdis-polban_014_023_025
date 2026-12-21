<?php

namespace App\Actions\Kasus;

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StartInvestigationAction
{
    /**
     * Menunjuk penanggung jawab dan memulai investigasi dari laporan berstatus Diajukan (FR-05, AC-11, AC-12).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Laporan $laporan, User $actor, array $data): Laporan
    {
        if ($laporan->status !== StatusKasus::DIAJUKAN) {
            throw ValidationException::withMessages([
                'status' => 'Investigasi hanya dapat dimulai dari laporan berstatus Diajukan.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $actor, $data): Laporan {
            $catatan = isset($data['catatan_verifikasi']) && is_string($data['catatan_verifikasi']) && trim($data['catatan_verifikasi']) !== ''
                ? trim($data['catatan_verifikasi'])
                : null;

            $laporan->pj_komdis_id = (int) $data['pj_komdis_id'];

            if ($catatan !== null) {
                $laporan->catatan_verifikasi = $catatan;
            }

            if (array_key_exists('checklist_verifikasi', $data) && is_array($data['checklist_verifikasi'])) {
                $laporan->checklist_verifikasi = $data['checklist_verifikasi'];
            }

            $laporan->transitionTo(
                StatusKasus::DALAM_INVESTIGASI,
                $actor,
                $catatan ?? 'Penanggung jawab ditunjuk dan investigasi dimulai.',
            );

            return $laporan;
        });
    }
}
