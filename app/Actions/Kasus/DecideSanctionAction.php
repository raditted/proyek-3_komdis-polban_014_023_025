<?php

namespace App\Actions\Kasus;

use App\Enums\StatusKasus;
use App\Enums\StatusKeputusanDirektur;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DecideSanctionAction
{
    /**
     * Menetapkan keputusan akhir Direktur (Setujui / Ubah / Tolak rekomendasi) sesuai FR-08.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Laporan $laporan,
        User $direktur,
        array $data,
        ?UploadedFile $fileSk = null,
    ): Laporan {
        if ($laporan->status !== StatusKasus::MENUNGGU_KEPUTUSAN) {
            throw ValidationException::withMessages([
                'status' => 'Keputusan hanya dapat diambil pada kasus berstatus Menunggu Keputusan.',
            ]);
        }

        $rekomendasi = $laporan->rekomendasiKeputusan;

        if (! $rekomendasi instanceof RekomendasiKeputusan) {
            throw ValidationException::withMessages([
                'rekomendasi' => 'Data rekomendasi Komdis Pusat belum tersedia untuk kasus ini.',
            ]);
        }

        $statusKeputusan = StatusKeputusanDirektur::from((string) $data['status_keputusan']);
        $catatan = isset($data['catatan_direktur']) && is_string($data['catatan_direktur']) && trim($data['catatan_direktur']) !== ''
            ? trim($data['catatan_direktur'])
            : null;
        $storedPath = null;

        try {
            return DB::transaction(function () use ($laporan, $rekomendasi, $direktur, $data, $statusKeputusan, $catatan, $fileSk, &$storedPath): Laporan {
                if ($statusKeputusan === StatusKeputusanDirektur::DITOLAK) {
                    $rekomendasi->update([
                        'direktur_id' => $direktur->id,
                        'status_keputusan' => StatusKeputusanDirektur::DITOLAK,
                        'keputusan_sanksi' => null,
                        'catatan_direktur' => $catatan,
                        'diputuskan_pada' => now(),
                        'nomor_sk' => null,
                        'tanggal_sk' => null,
                    ]);

                    $laporan->transitionTo(
                        StatusKasus::DALAM_INVESTIGASI,
                        $direktur,
                        $catatan ?? 'Rekomendasi ditolak oleh Direktur dan dikembalikan untuk investigasi ulang.',
                    );

                    return $laporan;
                }

                $fileSkPath = $rekomendasi->file_sk_path;

                if ($fileSk instanceof UploadedFile) {
                    $uploaded = $fileSk->store("sk/{$laporan->nomor_laporan}", 'local');

                    if ($uploaded === false) {
                        throw new RuntimeException('Gagal menyimpan berkas SK Direktur.');
                    }

                    $storedPath = $uploaded;
                    $fileSkPath = $uploaded;
                }

                $keputusanSanksi = trim((string) $data['keputusan_sanksi']);
                $nomorSk = trim((string) $data['nomor_sk']);
                $tanggalSk = (string) $data['tanggal_sk'];

                $rekomendasi->update([
                    'direktur_id' => $direktur->id,
                    'status_keputusan' => $statusKeputusan,
                    'keputusan_sanksi' => $keputusanSanksi,
                    'catatan_direktur' => $catatan,
                    'diputuskan_pada' => now(),
                    'nomor_sk' => $nomorSk,
                    'tanggal_sk' => $tanggalSk,
                    'file_sk_path' => $fileSkPath,
                ]);

                $note = $catatan ?? sprintf(
                    'Direktur menetapkan keputusan (%s) dengan SK %s.',
                    $statusKeputusan->label(),
                    $nomorSk,
                );

                $laporan->transitionTo(StatusKasus::DIPUTUSKAN, $direktur, $note);

                return $laporan;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }
    }
}
