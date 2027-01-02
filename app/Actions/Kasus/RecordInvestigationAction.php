<?php

namespace App\Actions\Kasus;

use App\Enums\JenisCatatanInvestigasi;
use App\Enums\StatusKasus;
use App\Models\CatatanInvestigasi;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordInvestigationAction
{
    /**
     * Mencatat hasil investigasi pada kasus berstatus Dalam Investigasi (FR-06, AC-13, AC-14).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Laporan $laporan,
        User $actor,
        array $data,
        ?UploadedFile $lampiran = null,
    ): CatatanInvestigasi {
        if ($laporan->status !== StatusKasus::DALAM_INVESTIGASI) {
            throw ValidationException::withMessages([
                'status' => 'Catatan investigasi hanya dapat ditambahkan pada kasus berstatus Dalam Investigasi.',
            ]);
        }

        return DB::transaction(function () use ($laporan, $actor, $data, $lampiran): CatatanInvestigasi {
            $jenis = JenisCatatanInvestigasi::from((string) $data['jenis_catatan']);
            $lampiranPath = null;

            if ($lampiran instanceof UploadedFile) {
                $stored = $lampiran->store("lampiran-investigasi/{$laporan->nomor_laporan}", 'local');
                $lampiranPath = $stored !== false ? $stored : null;
            }

            $dihadiri = $jenis === JenisCatatanInvestigasi::PEMANGGILAN_TERTULIS
                ? filter_var($data['dihadiri'] ?? false, FILTER_VALIDATE_BOOLEAN)
                : null;

            $dicatatPada = isset($data['dicatat_pada']) && is_string($data['dicatat_pada']) && trim($data['dicatat_pada']) !== ''
                ? Carbon::parse($data['dicatat_pada'])
                : now();

            return CatatanInvestigasi::query()->create([
                'laporan_id' => $laporan->id,
                'pencatat_id' => $actor->id,
                'jenis_catatan' => $jenis->value,
                'isi_catatan' => trim((string) $data['isi_catatan']),
                'dihadiri' => $dihadiri,
                'lampiran_path' => $lampiranPath,
                'dicatat_pada' => $dicatatPada,
            ]);
        });
    }
}
