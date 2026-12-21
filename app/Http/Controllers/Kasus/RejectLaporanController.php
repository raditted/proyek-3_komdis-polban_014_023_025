<?php

namespace App\Http\Controllers\Kasus;

use App\Actions\Laporan\RejectLaporanAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasus\RejectLaporanRequest;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class RejectLaporanController extends Controller
{
    public function __invoke(
        RejectLaporanRequest $request,
        Laporan $laporan,
        RejectLaporanAction $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $action->handle($laporan, $actor, $request->validated());

        return back(fallback: route('kasus.index'))
            ->with('success', 'Laporan telah ditolak/dialihkan dengan alasan tercatat.');
    }
}
