<?php

namespace App\Http\Controllers\Public;

use App\Actions\Public\BuildAnonStatsAction;
use App\Actions\Public\ExportStatistikPdfAction;
use App\Enums\KategoriAturan;
use App\Enums\TingkatPelanggaran;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class StatistikController extends Controller
{
    public function home(BuildAnonStatsAction $action): Response
    {
        $stats = $action->handle();

        return Inertia::render('public/Home', [
            'topHighlights' => array_slice($stats['highlights'], 0, 5),
            'fallbackRegulasi' => $stats['fallbackRegulasi'],
            'hasCountedCases' => $stats['hasCountedCases'],
            'officialRegulations' => $action->officialRegulations(),
        ]);
    }

    public function index(Request $request, BuildAnonStatsAction $action): Response
    {
        $tahunAkademik = $request->string('tahun_akademik')->trim()->toString();
        $kategori = $request->string('kategori')->trim()->toString();
        $tingkat = $request->string('tingkat')->trim()->toString();

        $stats = $action->handle(
            $tahunAkademik !== '' ? $tahunAkademik : null,
            $kategori !== '' ? $kategori : null,
            $tingkat !== '' ? $tingkat : null,
        );

        return Inertia::render('public/statistik/Index', [
            'highlights' => $stats['highlights'],
            'fallbackRegulasi' => $stats['fallbackRegulasi'],
            'hasCountedCases' => $stats['hasCountedCases'],
            'tahunAkademikOptions' => $stats['tahunAkademikOptions'],
            'filters' => [
                'tahun_akademik' => $tahunAkademik,
                'kategori' => $kategori,
                'tingkat' => $tingkat,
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

    public function downloadPdf(Request $request, ExportStatistikPdfAction $action): HttpResponse
    {
        $tahunAkademik = $request->string('tahun_akademik')->trim()->toString();
        $kategori = $request->string('kategori')->trim()->toString();
        $tingkat = $request->string('tingkat')->trim()->toString();

        $result = $action->handle(
            $tahunAkademik !== '' ? $tahunAkademik : null,
            $kategori !== '' ? $kategori : null,
            $tingkat !== '' ? $tingkat : null,
        );

        return response($result['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
        ]);
    }
}
