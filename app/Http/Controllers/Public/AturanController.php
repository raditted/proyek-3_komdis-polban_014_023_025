<?php

namespace App\Http\Controllers\Public;

use App\Actions\Public\ExportRingkasanAturanPdfAction;
use App\Enums\KategoriAturan;
use App\Enums\TingkatPelanggaran;
use App\Http\Controllers\Controller;
use App\Models\KriteriaPelanggaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class AturanController extends Controller
{
    public function index(Request $request): Response
    {
        $kategori = $request->string('kategori')->trim()->toString();
        $tingkat = $request->string('tingkat')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $kriteria = KriteriaPelanggaran::active()
            ->when(
                $kategori !== '' && KategoriAturan::tryFrom($kategori) instanceof KategoriAturan,
                fn (Builder $builder): Builder => $builder->where('kategori_aturan', $kategori),
            )
            ->when(
                $tingkat !== '' && TingkatPelanggaran::tryFrom($tingkat) instanceof TingkatPelanggaran,
                fn (Builder $builder): Builder => $builder->where('tingkat', $tingkat),
            )
            ->when(
                $search !== '',
                function (Builder $builder) use ($search): Builder {
                    $keyword = '%'.mb_strtolower($search).'%';

                    return $builder->where(function (Builder $nested) use ($keyword): void {
                        $nested->whereRaw('LOWER(kode) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(nama_pelanggaran) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(pasal) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(dokumen_sumber) LIKE ?', [$keyword])
                            ->orWhereRaw('LOWER(deskripsi) LIKE ?', [$keyword]);
                    });
                },
            )
            ->orderBy('kategori_aturan')
            ->orderBy('kode')
            ->get();

        return Inertia::render('public/aturan/Index', [
            'kriteria' => $kriteria,
            'totalAktif' => KriteriaPelanggaran::active()->count(),
            'peraturanList' => $this->officialRegulations(),
            'filters' => [
                'kategori' => $kategori,
                'tingkat' => $tingkat,
                'search' => $search,
            ],
            'kategoriOptions' => array_map(
                static fn (KategoriAturan $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                KategoriAturan::cases(),
            ),
            'tingkatOptions' => array_map(
                static fn (TingkatPelanggaran $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                TingkatPelanggaran::cases(),
            ),
        ]);
    }

    public function downloadPdf(Request $request, ExportRingkasanAturanPdfAction $action): HttpResponse
    {
        $kategori = $request->string('kategori')->trim()->toString();
        $tingkat = $request->string('tingkat')->trim()->toString();

        $result = $action->handle(
            $kategori !== '' ? $kategori : null,
            $tingkat !== '' ? $tingkat : null,
        );

        return response($result['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
        ]);
    }

    /**
     * Daftar 4 peraturan resmi terbaru Polban sesuai arahan dosen (30 Nov 2026).
     *
     * @return list<array{kategori: string, judul: string, tahun: string, status: string, ringkasan: string, highlight_pasal: string, tautan_resmi: string}>
     */
    private function officialRegulations(): array
    {
        return [
            [
                'kategori' => KategoriAturan::KEDISIPLINAN->value,
                'judul' => 'Peraturan Kedisiplinan Mahasiswa',
                'tahun' => '2012',
                'status' => 'Versi terbaru (masih berlaku)',
                'ringkasan' => 'Mengatur tata tertib, kewajiban mahasiswa, larangan pemalsuan dokumen/surat sakit/tanda tangan, serta konsekuensi kedisiplinan di lingkungan Polban.',
                'highlight_pasal' => 'Pasal 5, Pasal 10, dan Pasal 12 (Pemalsuan dokumen/tanda tangan: skorsing hingga DO).',
                'tautan_resmi' => 'https://www.polban.ac.id/peraturan-kedisiplinan',
            ],
            [
                'kategori' => KategoriAturan::AKADEMIK->value,
                'judul' => 'Peraturan Akademik Polban',
                'tahun' => '2025',
                'status' => 'Terbaru',
                'ringkasan' => 'Memuat ketentuan evaluasi akademik, integritas ujian/plagiarisme, dan pemisahan tegas kewenangan sanksi huruf a–d (Kajur) vs huruf e–h (Komdis Pusat & Direktur).',
                'highlight_pasal' => 'Pasal 14 dan Pasal 32–35 (Kecurangan ujian, plagiarisme, dan hierarki sanksi a–h).',
                'tautan_resmi' => 'https://www.polban.ac.id/peraturan-akademik',
            ],
            [
                'kategori' => KategoriAturan::KODE_ETIK->value,
                'judul' => 'Peraturan Direktur / Kode Etik Mahasiswa',
                'tahun' => '2023',
                'status' => 'Terbaru',
                'ringkasan' => 'Mengatur standar etika akademik, norma pergaulan sivitas akademika, menjaga nama baik institusi, dan larangan perusakan fasilitas kampus.',
                'highlight_pasal' => 'Pasal 10 Ayat (5) (Perusakan fasilitas dan pelanggaran etika kampus).',
                'tautan_resmi' => 'https://www.polban.ac.id/kode-etik-mahasiswa',
            ],
            [
                'kategori' => KategoriAturan::ORMAWA->value,
                'judul' => 'Pedoman Perilaku Mahasiswa & Organisasi Kemahasiswaan',
                'tahun' => 'Berlaku',
                'status' => 'Pedoman Aktif',
                'ringkasan' => 'Mengatur perilaku keseharian mahasiswa serta tata kelola izin, pertanggungjawaban, dan sanksi kegiatan organisasi kemahasiswaan (Ormawa).',
                'highlight_pasal' => 'Pasal 23–26 (Tata kelola kegiatan Ormawa, pembekuan kegiatan, hingga pencabutan beasiswa/jabatan).',
                'tautan_resmi' => 'https://www.polban.ac.id/pedoman-perilaku-ormawa',
            ],
        ];
    }
}
