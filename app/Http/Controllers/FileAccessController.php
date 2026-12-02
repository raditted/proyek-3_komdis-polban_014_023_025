<?php

namespace App\Http\Controllers;

use App\Models\Bukti;
use App\Models\Laporan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileAccessController extends Controller
{
    public function showBukti(Bukti $bukti): StreamedResponse
    {
        $laporan = $bukti->laporan;

        if (! $laporan instanceof Laporan) {
            abort(404);
        }

        Gate::authorize('view', $laporan);

        if (! Storage::disk('local')->exists($bukti->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($bukti->file_path, $bukti->nama_file);
    }

    public function showSk(Laporan $laporan): StreamedResponse
    {
        Gate::authorize('view', $laporan);

        $rekomendasi = $laporan->rekomendasiKeputusan;

        if (
            $rekomendasi === null
            || $rekomendasi->file_sk_path === null
            || ! Storage::disk('local')->exists($rekomendasi->file_sk_path)
        ) {
            abort(404);
        }

        return Storage::disk('local')->response($rekomendasi->file_sk_path);
    }
}
