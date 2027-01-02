<?php

namespace App\Actions\Public;

use App\Enums\KategoriAturan;
use App\Enums\StatusKasus;
use App\Enums\TingkatPelanggaran;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BuildAnonStatsAction
{
    /**
     * Membangun daftar highlight pelanggaran tersering secara anonim dari kasus Diputuskan/Selesai (BR-01, BR-04, AC-26, AC-29).
     *
     * @return array{
     *     highlights: list<array{
     *         peringkat: int,
     *         kode: string,
     *         kategori_aturan: string,
     *         kategori_label: string,
     *         tingkat: string,
     *         tingkat_label: string,
     *         nama_pelanggaran: string,
     *         dokumen_sumber: string,
     *         pasal: string,
     *         sanksi_minimal: string,
     *         sanksi_maksimal: string,
     *         tautan_resmi: string|null
     *     }>,
     *     fallbackRegulasi: list<array{
     *         kode: string,
     *         kategori_label: string,
     *         tingkat: string,
     *         tingkat_label: string,
     *         nama_pelanggaran: string,
     *         dokumen_sumber: string,
     *         pasal: string,
     *         sanksi_minimal: string,
     *         sanksi_maksimal: string
     *     }>,
     *     tahunAkademikOptions: list<string>,
     *     hasCountedCases: bool
     * }
     */
    public function handle(
        ?string $tahunAkademik = null,
        ?string $kategori = null,
        ?string $tingkat = null,
    ): array {
        $countedStatuses = [
            StatusKasus::DIPUTUSKAN->value,
            StatusKasus::SELESAI->value,
        ];

        $tahunAkademikOptions = array_values(
            Laporan::query()
                ->countedInRecap()
                ->select('tahun_akademik')
                ->distinct()
                ->orderByDesc('tahun_akademik')
                ->pluck('tahun_akademik')
                ->map(static fn (mixed $val): string => (string) $val)
                ->all(),
        );

        $hasCountedCases = Laporan::query()->countedInRecap()->exists();

        $rows = DB::table('laporan')
            ->leftJoin('rekomendasi_keputusan', 'rekomendasi_keputusan.laporan_id', '=', 'laporan.id')
            ->join('kriteria_pelanggaran', function ($join): void {
                $join->on(
                    'kriteria_pelanggaran.id',
                    '=',
                    DB::raw('COALESCE(rekomendasi_keputusan.kriteria_ditetapkan_id, laporan.kriteria_dugaan_id)'),
                );
            })
            ->whereIn('laporan.status', $countedStatuses)
            ->when(
                $tahunAkademik !== null && $tahunAkademik !== '',
                fn (Builder $query): Builder => $query->where('laporan.tahun_akademik', $tahunAkademik),
            )
            ->when(
                $kategori !== null && $kategori !== '' && KategoriAturan::tryFrom($kategori) instanceof KategoriAturan,
                fn (Builder $query): Builder => $query->where('kriteria_pelanggaran.kategori_aturan', $kategori),
            )
            ->when(
                $tingkat !== null && $tingkat !== '' && TingkatPelanggaran::tryFrom($tingkat) instanceof TingkatPelanggaran,
                fn (Builder $query): Builder => $query->where('kriteria_pelanggaran.tingkat', $tingkat),
            )
            ->select([
                'kriteria_pelanggaran.id',
                'kriteria_pelanggaran.kode',
                'kriteria_pelanggaran.kategori_aturan',
                'kriteria_pelanggaran.nama_pelanggaran',
                'kriteria_pelanggaran.tingkat',
                'kriteria_pelanggaran.dokumen_sumber',
                'kriteria_pelanggaran.pasal',
                'kriteria_pelanggaran.sanksi_minimal',
                'kriteria_pelanggaran.sanksi_maksimal',
                'kriteria_pelanggaran.tautan_resmi',
                DB::raw('COUNT(laporan.id) as total_kasus'),
            ])
            ->groupBy([
                'kriteria_pelanggaran.id',
                'kriteria_pelanggaran.kode',
                'kriteria_pelanggaran.kategori_aturan',
                'kriteria_pelanggaran.nama_pelanggaran',
                'kriteria_pelanggaran.tingkat',
                'kriteria_pelanggaran.dokumen_sumber',
                'kriteria_pelanggaran.pasal',
                'kriteria_pelanggaran.sanksi_minimal',
                'kriteria_pelanggaran.sanksi_maksimal',
                'kriteria_pelanggaran.tautan_resmi',
            ])
            ->orderByDesc('total_kasus')
            ->orderBy('kriteria_pelanggaran.kode')
            ->get();

        $highlights = [];
        foreach ($rows as $index => $row) {
            $kategoriEnum = KategoriAturan::tryFrom((string) $row->kategori_aturan);
            $tingkatEnum = TingkatPelanggaran::tryFrom((string) $row->tingkat);

            $highlights[] = [
                'peringkat' => $index + 1,
                'kode' => (string) $row->kode,
                'kategori_aturan' => (string) $row->kategori_aturan,
                'kategori_label' => $kategoriEnum?->label() ?? (string) $row->kategori_aturan,
                'tingkat' => (string) $row->tingkat,
                'tingkat_label' => $tingkatEnum?->label() ?? (string) $row->tingkat,
                'nama_pelanggaran' => (string) $row->nama_pelanggaran,
                'dokumen_sumber' => (string) $row->dokumen_sumber,
                'pasal' => (string) $row->pasal,
                'sanksi_minimal' => (string) $row->sanksi_minimal,
                'sanksi_maksimal' => (string) $row->sanksi_maksimal,
                'tautan_resmi' => is_string($row->tautan_resmi) && $row->tautan_resmi !== ''
                    ? $row->tautan_resmi
                    : null,
            ];
        }

        $fallbackRegulasi = array_values(
            KriteriaPelanggaran::active()
                ->orderBy('kategori_aturan')
                ->orderBy('kode')
                ->limit(4)
                ->get()
                ->map(static fn (KriteriaPelanggaran $item): array => [
                    'kode' => $item->kode,
                    'kategori_label' => $item->kategori_aturan->label(),
                    'tingkat' => $item->tingkat->value,
                    'tingkat_label' => $item->tingkat->label(),
                    'nama_pelanggaran' => $item->nama_pelanggaran,
                    'dokumen_sumber' => $item->dokumen_sumber,
                    'pasal' => $item->pasal,
                    'sanksi_minimal' => $item->sanksi_minimal,
                    'sanksi_maksimal' => $item->sanksi_maksimal,
                ])
                ->all(),
        );

        return [
            'highlights' => $highlights,
            'fallbackRegulasi' => $fallbackRegulasi,
            'tahunAkademikOptions' => $tahunAkademikOptions,
            'hasCountedCases' => $hasCountedCases,
        ];
    }

    /**
     * Daftar 4 peraturan resmi terbaru Polban.
     *
     * @return list<array{kategori: string, judul: string, tahun: string, ringkasan: string, highlight_pasal: string}>
     */
    public function officialRegulations(): array
    {
        return [
            [
                'kategori' => KategoriAturan::KEDISIPLINAN->value,
                'judul' => 'Peraturan Kedisiplinan Mahasiswa',
                'tahun' => '2012',
                'ringkasan' => 'Mengatur tata tertib, kewajiban mahasiswa, serta larangan pemalsuan dokumen, surat sakit, dan tanda tangan.',
                'highlight_pasal' => 'Pasal 5, Pasal 10, & Pasal 12 (Pemalsuan dokumen/tanda tangan: skorsing hingga DO).',
            ],
            [
                'kategori' => KategoriAturan::AKADEMIK->value,
                'judul' => 'Peraturan Akademik Polban',
                'tahun' => '2025',
                'ringkasan' => 'Mengatur integritas ujian/plagiarisme serta pemisahan kewenangan sanksi a–d (Kajur) dan e–h (Komdis Pusat & Direktur).',
                'highlight_pasal' => 'Pasal 14 & Pasal 32–35 (Kecurangan ujian, plagiarisme, dan hierarki sanksi a–h).',
            ],
            [
                'kategori' => KategoriAturan::KODE_ETIK->value,
                'judul' => 'Peraturan Direktur / Kode Etik Mahasiswa',
                'tahun' => '2023',
                'ringkasan' => 'Pedoman etika pergaulan kampus, penghormatan sivitas akademika, serta etika komunikasi digital.',
                'highlight_pasal' => 'Etika akademik, integritas digital, dan larangan perundungan/pelecehan.',
            ],
            [
                'kategori' => KategoriAturan::ORMAWA->value,
                'judul' => 'Pedoman Perilaku & Organisasi Kemahasiswaan',
                'tahun' => 'Berlaku',
                'ringkasan' => 'Ketentuan perilaku mahasiswa dan tata kelola kegiatan organisasi kemahasiswaan (Ormawa) di lingkungan Polban.',
                'highlight_pasal' => 'Larangan perpeloncoan, penyalahgunaan fasilitas, dan pelanggaran kegiatan Ormawa.',
            ],
        ];
    }
}
