<?php

namespace App\Http\Controllers\Kasus;

use App\Actions\Kasus\CloseCaseAction;
use App\Actions\Kasus\UploadSkAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kasus\CloseCaseRequest;
use App\Http\Requests\Kasus\UploadSkRequest;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class PenutupanController extends Controller
{
    public function uploadSk(
        UploadSkRequest $request,
        Laporan $laporan,
        UploadSkAction $action,
    ): RedirectResponse {
        Gate::authorize('close', $laporan);

        /** @var UploadedFile $fileSk */
        $fileSk = $request->file('file_sk');

        $action->handle($laporan, $fileSk, $request->validated());

        return back(fallback: route('kasus.show', $laporan))
            ->with('success', 'Berkas SK Direktur berhasil diunggah.');
    }

    public function close(
        CloseCaseRequest $request,
        Laporan $laporan,
        CloseCaseAction $action,
    ): RedirectResponse {
        Gate::authorize('close', $laporan);

        /** @var User $actor */
        $actor = $request->user();
        $fileSk = $request->file('file_sk');

        $action->handle(
            $laporan,
            $actor,
            $request->validated(),
            $fileSk instanceof UploadedFile ? $fileSk : null,
        );

        return back(fallback: route('kasus.show', $laporan))
            ->with('success', 'Pelaksanaan sanksi tercatat dan kasus resmi ditutup (Selesai).');
    }
}
