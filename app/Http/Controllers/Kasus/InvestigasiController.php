<?php

namespace App\Http\Controllers\Kasus;

use App\Actions\Kasus\RecordInvestigationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasus\StoreCatatanInvestigasiRequest;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class InvestigasiController extends Controller
{
    public function store(
        StoreCatatanInvestigasiRequest $request,
        Laporan $laporan,
        RecordInvestigationAction $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();
        $lampiran = $request->file('lampiran');

        $action->handle(
            $laporan,
            $actor,
            $request->validated(),
            $lampiran instanceof UploadedFile ? $lampiran : null,
        );

        return back(fallback: route('kasus.show', $laporan))
            ->with('success', 'Catatan investigasi berhasil disimpan.');
    }
}
