<?php

namespace App\Http\Controllers\Report;

use App\Actions\Report\BuildRekapDataAction;
use App\Exports\RekapKasusExport;
use App\Http\Controllers\Controller;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class RekapKasusController extends Controller
{
    public function index(Request $request, BuildRekapDataAction $action): Response
    {
        return Inertia::render('report/Rekap', $action->handle($request));
    }

    public function exportPdf(Request $request, BuildRekapDataAction $action): HttpResponse
    {
        $data = $action->handle($request);

        return Pdf::loadView('pdf.rekap-kasus', $data)
            ->setPaper('a4', 'landscape')
            ->download('rekap-kasus-komdis-polban.pdf');
    }

    public function exportExcel(
        Request $request,
        BuildRekapDataAction $action,
        RekapKasusExport $export,
    ): BinaryFileResponse {
        $data = $action->handle($request);
        $filePath = $export->createTempFile($data['rows']);

        return response()
            ->download(
                $filePath,
                'rekap-kasus-komdis-polban.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            )
            ->deleteFileAfterSend(true);
    }
}
