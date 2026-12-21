<?php

namespace App\Actions\Laporan;

use App\Enums\JenisBukti;
use App\Enums\RoleUser;
use App\Enums\StatusKasus;
use App\Models\Bukti;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Terlapor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CreateLaporanAction
{
    /**
     * Membuat laporan pelanggaran publik beserta data terlapor, bukti privat, dan notifikasi Komdis Pusat.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{jenis_bukti: string, file: UploadedFile}>  $buktiItems
     */
    public function handle(array $data, array $buktiItems = []): Laporan
    {
        /** @var list<string> $storedPaths */
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($data, $buktiItems, &$storedPaths): Laporan {
                $jurusanId = (int) $data['jurusan_id'];
                $terlaporNama = trim((string) $data['terlapor_nama']);
                $terlaporNim = isset($data['terlapor_nim']) && trim((string) $data['terlapor_nim']) !== ''
                    ? trim((string) $data['terlapor_nim'])
                    : null;

                $terlapor = $terlaporNim !== null
                    ? Terlapor::query()->firstOrCreate(
                        ['nim' => $terlaporNim],
                        [
                            'jurusan_id' => $jurusanId,
                            'nama' => $terlaporNama,
                        ],
                    )
                    : Terlapor::query()->create([
                        'jurusan_id' => $jurusanId,
                        'nim' => null,
                        'nama' => $terlaporNama,
                    ]);

                $now = Carbon::now();
                $nomorLaporan = $this->generateNomorLaporan($now);
                $tahunAkademik = $this->resolveTahunAkademik($now);

                $laporan = Laporan::query()->create([
                    'nomor_laporan' => $nomorLaporan,
                    'tahun_akademik' => $tahunAkademik,
                    'nama_pelapor' => trim((string) $data['nama_pelapor']),
                    'no_hp_pelapor' => trim((string) $data['no_hp_pelapor']),
                    'email_pelapor' => isset($data['email_pelapor']) && trim((string) $data['email_pelapor']) !== ''
                        ? trim((string) $data['email_pelapor'])
                        : null,
                    'status_pelapor' => (string) $data['status_pelapor'],
                    'terlapor_id' => $terlapor->id,
                    'jurusan_id' => $jurusanId,
                    'kriteria_dugaan_id' => (int) $data['kriteria_dugaan_id'],
                    'uraian' => trim((string) $data['uraian']),
                    'tanggal_kejadian' => (string) $data['tanggal_kejadian'],
                    'penerbit_dokumen' => isset($data['penerbit_dokumen']) && trim((string) $data['penerbit_dokumen']) !== ''
                        ? trim((string) $data['penerbit_dokumen'])
                        : null,
                    'persetujuan_itikad_baik' => (bool) $data['persetujuan_itikad_baik'],
                    'status' => StatusKasus::DIAJUKAN->value,
                ]);

                foreach ($buktiItems as $item) {
                    $file = $item['file'];
                    $storedPath = $file->store("bukti/{$laporan->nomor_laporan}", 'local');

                    if ($storedPath === false) {
                        throw new RuntimeException('Gagal menyimpan berkas bukti.');
                    }

                    $storedPaths[] = $storedPath;

                    Bukti::query()->create([
                        'laporan_id' => $laporan->id,
                        'jenis_bukti' => JenisBukti::from($item['jenis_bukti'])->value,
                        'file_path' => $storedPath,
                        'nama_file' => $file->getClientOriginalName(),
                        'ukuran_byte' => (int) ($file->getSize() ?: 0),
                    ]);
                }

                $komdisUsers = User::query()
                    ->where('role', RoleUser::KOMDIS_PUSAT->value)
                    ->get(['id']);

                foreach ($komdisUsers as $komdisUser) {
                    Notifikasi::query()->create([
                        'user_id' => $komdisUser->id,
                        'laporan_id' => $laporan->id,
                        'judul' => "Laporan Baru: {$laporan->nomor_laporan}",
                        'pesan' => 'Laporan dugaan pelanggaran baru telah masuk dan menunggu penapisan awal Komdis Pusat.',
                    ]);
                }

                return $laporan;
            });
        } catch (Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }
    }

    private function generateNomorLaporan(Carbon $date): string
    {
        $year = $date->format('Y');
        $prefix = "KMD-{$year}-";

        $latestNomor = Laporan::query()
            ->where('nomor_laporan', 'like', "{$prefix}%")
            ->orderByDesc('nomor_laporan')
            ->value('nomor_laporan');

        $nextSequence = 1;

        if (is_string($latestNomor) && str_starts_with($latestNomor, $prefix)) {
            $suffix = substr($latestNomor, strlen($prefix));

            if (is_numeric($suffix)) {
                $nextSequence = ((int) $suffix) + 1;
            }
        }

        return sprintf('%s%04d', $prefix, $nextSequence);
    }

    private function resolveTahunAkademik(Carbon $date): string
    {
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');

        if ($month >= 8) {
            return sprintf('%d/%d', $year, $year + 1);
        }

        return sprintf('%d/%d', $year - 1, $year);
    }
}
