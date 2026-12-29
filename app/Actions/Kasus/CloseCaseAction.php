<?php

namespace App\Actions\Kasus;

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CloseCaseAction
{
    /**
     * Mencatat pelaksanaan sanksi dan menutup kasus ke status Selesai dengan syarat BR-06 (AC-19, AC-20).
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(
        Laporan $laporan,
        User $actor,
        array $data,
        ?UploadedFile $fileSk = null,
    ): Laporan {
        if ($laporan->status !== StatusKasus::DIPUTUSKAN) {
            throw ValidationException::withMessages([
                'status' => 'Hanya kasus berstatus Diputuskan yang dapat ditutup ke status Selesai.',
            ]);
        }

        $rekomendasi = $laporan->rekomendasiKeputusan;

        if (! $rekomendasi instanceof RekomendasiKeputusan) {
            throw ValidationException::withMessages([
                'rekomendasi' => 'Data keputusan Direktur belum tersedia untuk kasus ini.',
            ]);
        }

        $pelaksanaan = isset($data['pelaksanaan_sanksi']) && is_string($data['pelaksanaan_sanksi'])
            ? trim($data['pelaksanaan_sanksi'])
            : '';

        $errors = [];

        if ($pelaksanaan === '') {
            $errors['pelaksanaan_sanksi'] = 'Catatan pelaksanaan sanksi wajib diisi sebelum menutup kasus (BR-06).';
        }

        $hasExistingSk = $rekomendasi->file_sk_path !== null && trim($rekomendasi->file_sk_path) !== '';

        if (! $hasExistingSk && ! $fileSk instanceof UploadedFile) {
            $errors['file_sk'] = 'Berkas SK Direktur wajib diunggah sebelum kasus dapat ditutup (BR-06).';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $oldPath = $rekomendasi->file_sk_path;
        $storedPath = null;

        if ($fileSk instanceof UploadedFile) {
            $uploaded = $fileSk->store("sk/{$laporan->nomor_laporan}", 'local');

            if ($uploaded === false) {
                throw new RuntimeException('Gagal menyimpan berkas SK Direktur.');
            }

            $storedPath = $uploaded;
        }

        try {
            $result = DB::transaction(function () use ($laporan, $rekomendasi, $actor, $data, $pelaksanaan, $storedPath): Laporan {
                $terlaksanaPada = isset($data['sanksi_terlaksana_pada']) && is_string($data['sanksi_terlaksana_pada']) && trim($data['sanksi_terlaksana_pada']) !== ''
                    ? Carbon::parse($data['sanksi_terlaksana_pada'])
                    : now();

                $payload = [
                    'pelaksanaan_sanksi' => $pelaksanaan,
                    'sanksi_terlaksana_pada' => $terlaksanaPada,
                ];

                if ($storedPath !== null) {
                    $payload['file_sk_path'] = $storedPath;
                }

                if (isset($data['nomor_sk']) && is_string($data['nomor_sk']) && trim($data['nomor_sk']) !== '') {
                    $payload['nomor_sk'] = trim($data['nomor_sk']);
                }

                if (isset($data['tanggal_sk']) && is_string($data['tanggal_sk']) && trim($data['tanggal_sk']) !== '') {
                    $payload['tanggal_sk'] = trim($data['tanggal_sk']);
                }

                $rekomendasi->update($payload);

                $laporan->transitionTo(
                    StatusKasus::SELESAI,
                    $actor,
                    "SK terunggah, sanksi terlaksana: {$pelaksanaan}",
                );

                return $laporan;
            });
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk('local')->delete($storedPath);
            }

            throw $exception;
        }

        if ($storedPath !== null && $oldPath !== null && $oldPath !== $storedPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $result;
    }
}
