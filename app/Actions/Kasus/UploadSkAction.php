<?php

namespace App\Actions\Kasus;

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UploadSkAction
{
    /**
     * Mengunggah atau memperbarui berkas SK Direktur pada kasus berstatus Diputuskan (FR-09, BR-06).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Laporan $laporan, UploadedFile $fileSk, array $data = []): RekomendasiKeputusan
    {
        if ($laporan->status !== StatusKasus::DIPUTUSKAN) {
            throw ValidationException::withMessages([
                'status' => 'Berkas SK hanya dapat diunggah pada kasus berstatus Diputuskan.',
            ]);
        }

        $rekomendasi = $laporan->rekomendasiKeputusan;

        if (! $rekomendasi instanceof RekomendasiKeputusan) {
            throw ValidationException::withMessages([
                'rekomendasi' => 'Data keputusan Direktur belum tersedia untuk kasus ini.',
            ]);
        }

        $oldPath = $rekomendasi->file_sk_path;
        $storedPath = $fileSk->store("sk/{$laporan->nomor_laporan}", 'local');

        if ($storedPath === false) {
            throw new RuntimeException('Gagal menyimpan berkas SK Direktur.');
        }

        try {
            $updated = DB::transaction(function () use ($rekomendasi, $storedPath, $data): RekomendasiKeputusan {
                $payload = [
                    'file_sk_path' => $storedPath,
                ];

                if (isset($data['nomor_sk']) && is_string($data['nomor_sk']) && trim($data['nomor_sk']) !== '') {
                    $payload['nomor_sk'] = trim($data['nomor_sk']);
                }

                if (isset($data['tanggal_sk']) && is_string($data['tanggal_sk']) && trim($data['tanggal_sk']) !== '') {
                    $payload['tanggal_sk'] = trim($data['tanggal_sk']);
                }

                $rekomendasi->update($payload);

                return $rekomendasi;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPath);

            throw $exception;
        }

        if ($oldPath !== null && $oldPath !== $storedPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $updated;
    }
}
