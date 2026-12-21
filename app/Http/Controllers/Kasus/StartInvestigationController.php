<?php

namespace App\Http\Controllers\Kasus;

use App\Actions\Kasus\StartInvestigationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasus\StartInvestigationRequest;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class StartInvestigationController extends Controller
{
    public function __invoke(
        StartInvestigationRequest $request,
        Laporan $laporan,
        StartInvestigationAction $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $action->handle($laporan, $actor, $request->validated());

        return back(fallback: route('kasus.index'))
            ->with('success', 'Penanggung jawab ditetapkan dan kasus masuk tahap Dalam Investigasi.');
    }
}
