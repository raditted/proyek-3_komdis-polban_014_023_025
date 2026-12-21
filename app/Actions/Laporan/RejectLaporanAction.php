<?php

namespace App\Actions\Laporan;

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectLaporanAction
{
    /**
     * Menolak atau mengalihkan laporan berstatus Diajukan dengan alasan wajib (FR-04, BR-05, AC-08, AC-09).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Laporan $laporan, User $actor, array $data): Laporan
    {
        if ($laporan->status !== StatusKasus::DIAJUKAN) {
            throw ValidationException::withMessages([
                'status' => 'Penolakan atau pengalihan hanya dapat dilakukan pada laporan berstatus Diajukan.',
            ]);
        }

        $alasan = isset($data['alasan_penolakan']) && is_string($data['alasan_penolakan'])
            ? trim($data['alasan_penolakan'])
            : '';

        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Alasan penolakan atau pengalihan ke Kajur wajib diisi sesuai BR-05.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $actor, $data, $alasan): Laporan {
            $laporan->alasan_penolakan = $alasan;

            if (isset($data['catatan_verifikasi']) && is_string($data['catatan_verifikasi']) && trim($data['catatan_verifikasi']) !== '') {
                $laporan->catatan_verifikasi = trim($data['catatan_verifikasi']);
            }

            if (array_key_exists('checklist_verifikasi', $data) && is_array($data['checklist_verifikasi'])) {
                $laporan->checklist_verifikasi = $data['checklist_verifikasi'];
            }

            $laporan->transitionTo(
                StatusKasus::DITOLAK,
                $actor,
                $alasan,
            );

            return $laporan;
        });
    }
}
