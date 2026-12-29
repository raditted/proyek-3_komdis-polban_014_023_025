<?php

namespace App\Http\Controllers\Report;

use App\Enums\RoleUser;
use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class DetailKasusPdfController extends Controller
{
    public function __invoke(Request $request, Laporan $laporan): Response
    {
        Gate::authorize('view', $laporan);

        /** @var User $user */
        $user = $request->user();
        $showPelapor = $user->hasRole(RoleUser::KOMDIS_PUSAT);

        $laporan->load([
            'terlapor:id,jurusan_id,nim,nama',
            'jurusan:id,kode,nama',
            'kriteriaDugaan:id,kode,kategori_aturan,nama_pelanggaran,tingkat,dokumen_sumber,pasal,sanksi_minimal,sanksi_maksimal',
            'pjKomdis.user:id,name',
            'bukti',
            'catatanInvestigasi.pencatat:id,name',
            'rekomendasiKeputusan.kriteriaDitetapkan:id,kode,kategori_aturan,nama_pelanggaran,tingkat,dokumen_sumber,pasal,sanksi_minimal,sanksi_maksimal',
            'rekomendasiKeputusan.direktur:id,name',
            'riwayatStatus.pelaku:id,name',
        ]);

        return Pdf::loadView('pdf.detail-kasus', [
            'laporan' => $laporan,
            'showPelapor' => $showPelapor,
        ])
            ->setPaper('a4', 'portrait')
            ->download("detail-kasus-{$laporan->nomor_laporan}.pdf");
    }
}
