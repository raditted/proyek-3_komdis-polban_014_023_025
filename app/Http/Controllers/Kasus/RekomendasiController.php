<?php

namespace App\Http\Controllers\Kasus;

use App\Actions\Kasus\SubmitRecommendationAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasus\SubmitRecommendationRequest;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;

class RekomendasiController extends Controller
{
    public function store(
        SubmitRecommendationRequest $request,
        Laporan $laporan,
        SubmitRecommendationAction $action,
    ): RedirectResponse {
        /** @var User $actor */
        $actor = $request->user();

        $action->handle($laporan, $actor, $request->validated());

        return back(fallback: route('kasus.show', $laporan))
            ->with('success', 'Rekomendasi sanksi berhasil dikirim ke Direktur.');
    }
}
