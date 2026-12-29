<?php

namespace App\Actions\Report;

use App\Enums\KategoriAturan;
use App\Enums\StatusKasus;
use App\Enums\TingkatPelanggaran;
use App\Models\Jurusan;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class BuildRekapDataAction
{
    /**
     * Membangun data rekap kasus (RPT-01) hanya dari status Diputuskan & Selesai (BR-01).
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     totals: array{total: int, ringan: int, sedang: int, berat: int, diputuskan: int, selesai: int},
     *     chartByJurusan: list<array{label: string, count: int}>,
     *     chartByKategori: list<array{label: string, count: int}>,
     *     filters: array{tahun_akademik: string, jurusan_id: int|null, tingkat: string, status: string, tanggal_mulai: string, tanggal_selesai: string},
     *     tahunOptions: list<string>,
     *     jurusanOptions: list<array{id: int, kode: string, nama: string}>,
     *     tingkatOptions: list<array{value: string, label: string}>,
     *     statusOptions: list<array{value: string, label: string}>
     * }
     */
    public function handle(Request $request): array
    {
        $tahunAkademik = $request->string('tahun_akademik')->trim()->toString();
        $jurusanId = $request->integer('jurusan_id');
        $tingkat = $request->string('tingkat')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $tanggalMulai = $request->string('tanggal_mulai')->trim()->toString();
        $tanggalSelesai = $request->string('tanggal_selesai')->trim()->toString();

        $recapValues = StatusKasus::recapValues();
        $validTingkat = TingkatPelanggaran::tryFrom($tingkat);
        $validStatus = in_array($status, $recapValues, true) ? $status : '';

        $laporanList = Laporan::query()
            ->countedInRecap()
            ->with([
                'terlapor:id,jurusan_id,nim,nama',
                'jurusan:id,kode,nama',
                'kriteriaDugaan:id,kode,kategori_aturan,nama_pelanggaran,tingkat,pasal',
                'rekomendasiKeputusan.kriteriaDitetapkan:id,kode,kategori_aturan,nama_pelanggaran,tingkat,pasal',
            ])
            ->when(
                $tahunAkademik !== '',
                fn (Builder $builder): Builder => $builder->where('tahun_akademik', $tahunAkademik),
            )
            ->when(
                $jurusanId > 0,
                fn (Builder $builder): Builder => $builder->forJurusan($jurusanId),
            )
            ->when(
                $validTingkat instanceof TingkatPelanggaran,
                fn (Builder $builder): Builder => $builder->whereHas(
                    'rekomendasiKeputusan',
                    fn (Builder $rekomQuery): Builder => $rekomQuery->where('tingkat_ditetapkan', $validTingkat->value),
                ),
            )
            ->when(
                $validStatus !== '',
                fn (Builder $builder): Builder => $builder->where('status', $validStatus),
            )
            ->when(
                $tanggalMulai !== '',
                fn (Builder $builder): Builder => $builder->whereDate('tanggal_kejadian', '>=', $tanggalMulai),
            )
            ->when(
                $tanggalSelesai !== '',
                fn (Builder $builder): Builder => $builder->whereDate('tanggal_kejadian', '<=', $tanggalSelesai),
            )
            ->latest('id')
            ->get();

        $rows = [];
        $totals = [
            'total' => 0,
            'ringan' => 0,
            'sedang' => 0,
            'berat' => 0,
            'diputuskan' => 0,
            'selesai' => 0,
        ];
        /** @var array<string, int> $byJurusan */
        $byJurusan = [];
        /** @var array<string, int> $byKategori */
        $byKategori = [];

        foreach ($laporanList as $laporan) {
            $rekomendasi = $laporan->rekomendasiKeputusan;
            $kriteria = $rekomendasi instanceof RekomendasiKeputusan && $rekomendasi->kriteriaDitetapkan !== null
                ? $rekomendasi->kriteriaDitetapkan
                : $laporan->kriteriaDugaan;

            $tingkatEnum = $rekomendasi instanceof RekomendasiKeputusan
                ? $rekomendasi->tingkat_ditetapkan
                : ($kriteria !== null ? $kriteria->tingkat : TingkatPelanggaran::RINGAN);

            $kategoriEnum = $kriteria !== null
                ? $kriteria->kategori_aturan
                : KategoriAturan::KEDISIPLINAN;

            $jurusanKode = $laporan->jurusan->kode ?? '-';
            $jurusanNama = $laporan->jurusan->nama ?? '-';

            $totals['total']++;
            $totals[$tingkatEnum->value]++;

            if ($laporan->status === StatusKasus::DIPUTUSKAN) {
                $totals['diputuskan']++;
            } elseif ($laporan->status === StatusKasus::SELESAI) {
                $totals['selesai']++;
            }

            $byJurusan[$jurusanKode] = ($byJurusan[$jurusanKode] ?? 0) + 1;
            $kategoriLabel = $kategoriEnum->label();
            $byKategori[$kategoriLabel] = ($byKategori[$kategoriLabel] ?? 0) + 1;

            // Privasi BR-04: data pelapor tidak pernah dimasukkan ke report rekap.
            $rows[] = [
                'id' => $laporan->id,
                'nomor_laporan' => $laporan->nomor_laporan,
                'tahun_akademik' => $laporan->tahun_akademik,
                'status' => $laporan->status->value,
                'status_label' => $laporan->status->label(),
                'tanggal_kejadian' => $laporan->tanggal_kejadian->toDateString(),
                'jurusan_kode' => $jurusanKode,
                'jurusan_nama' => $jurusanNama,
                'terlapor_nama' => $laporan->terlapor->nama ?? '-',
                'terlapor_nim' => $laporan->terlapor->nim ?? '-',
                'kriteria_kode' => $kriteria->kode ?? '-',
                'nama_pelanggaran' => $kriteria->nama_pelanggaran ?? '-',
                'kategori_label' => $kategoriLabel,
                'pasal' => $kriteria->pasal ?? '-',
                'tingkat' => $tingkatEnum->value,
                'tingkat_label' => $tingkatEnum->label(),
                'luas_dampak_label' => $rekomendasi instanceof RekomendasiKeputusan
                    ? $rekomendasi->luas_dampak->label()
                    : '-',
                'keputusan_sanksi' => $rekomendasi instanceof RekomendasiKeputusan
                    ? ($rekomendasi->keputusan_sanksi ?? $rekomendasi->rekomendasi_sanksi)
                    : '-',
                'nomor_sk' => $rekomendasi instanceof RekomendasiKeputusan
                    ? ($rekomendasi->nomor_sk ?? '-')
                    : '-',
                'tanggal_sk' => $rekomendasi instanceof RekomendasiKeputusan
                    ? ($rekomendasi->tanggal_sk?->toDateString() ?? '-')
                    : '-',
                'pelaksanaan_sanksi' => $rekomendasi instanceof RekomendasiKeputusan
                    ? ($rekomendasi->pelaksanaan_sanksi ?? '-')
                    : '-',
            ];
        }

        ksort($byJurusan);
        ksort($byKategori);

        $chartByJurusan = [];
        foreach ($byJurusan as $label => $count) {
            $chartByJurusan[] = ['label' => $label, 'count' => $count];
        }

        $chartByKategori = [];
        foreach ($byKategori as $label => $count) {
            $chartByKategori[] = ['label' => $label, 'count' => $count];
        }

        /** @var list<string> $tahunOptions */
        $tahunOptions = Laporan::query()
            ->countedInRecap()
            ->select('tahun_akademik')
            ->distinct()
            ->orderByDesc('tahun_akademik')
            ->pluck('tahun_akademik')
            ->map(static fn (mixed $value): string => (string) $value)
            ->values()
            ->all();

        $jurusanOptions = array_values(
            Jurusan::query()
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama'])
                ->map(static fn (Jurusan $jurusan): array => [
                    'id' => $jurusan->id,
                    'kode' => $jurusan->kode,
                    'nama' => $jurusan->nama,
                ])
                ->all(),
        );

        return [
            'rows' => $rows,
            'totals' => $totals,
            'chartByJurusan' => $chartByJurusan,
            'chartByKategori' => $chartByKategori,
            'filters' => [
                'tahun_akademik' => $tahunAkademik,
                'jurusan_id' => $jurusanId > 0 ? $jurusanId : null,
                'tingkat' => $validTingkat instanceof TingkatPelanggaran ? $validTingkat->value : '',
                'status' => $validStatus,
                'tanggal_mulai' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
            ],
            'tahunOptions' => $tahunOptions,
            'jurusanOptions' => $jurusanOptions,
            'tingkatOptions' => array_map(
                static fn (TingkatPelanggaran $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                TingkatPelanggaran::cases(),
            ),
            'statusOptions' => array_map(
                static fn (StatusKasus $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                StatusKasus::recapStatuses(),
            ),
        ];
    }
}
