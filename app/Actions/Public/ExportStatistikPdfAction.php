<?php

namespace App\Actions\Public;

use App\Enums\KategoriAturan;
use App\Enums\TingkatPelanggaran;
use Barryvdh\DomPDF\Facade\Pdf;

class ExportStatistikPdfAction
{
    public function __construct(private readonly BuildAnonStatsAction $buildAnonStats) {}

    /**
     * Menghasilkan PDF highlight pelanggaran tersering anonim (RPT-03, BR-01, BR-04, AC-33).
     *
     * @return array{content: string, filename: string}
     */
    public function handle(
        ?string $tahunAkademik = null,
        ?string $kategori = null,
        ?string $tingkat = null,
    ): array {
        $stats = $this->buildAnonStats->handle($tahunAkademik, $kategori, $tingkat);

        $kategoriEnum = $kategori !== null ? KategoriAturan::tryFrom($kategori) : null;
        $tingkatEnum = $tingkat !== null ? TingkatPelanggaran::tryFrom($tingkat) : null;

        $content = Pdf::loadView('pdf.statistik-anonim', [
            'highlights' => $stats['highlights'],
            'generatedAt' => now()->format('d/m/Y H:i'),
            'filters' => [
                'tahun_akademik' => $tahunAkademik ?? '',
                'kategori_label' => $kategoriEnum?->label() ?? 'Semua Kategori',
                'tingkat_label' => $tingkatEnum?->label() ?? 'Semua Tingkat',
            ],
        ])
            ->setPaper('a4', 'portrait')
            ->output();

        return [
            'content' => $content,
            'filename' => 'highlight-pelanggaran-komdis-polban.pdf',
        ];
    }
}
