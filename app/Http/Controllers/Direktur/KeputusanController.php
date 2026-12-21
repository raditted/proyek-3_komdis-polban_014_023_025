<?php

namespace App\Http\Controllers\Direktur;

use App\Actions\Kasus\DecideSanctionAction;
use App\Enums\StatusKasus;
use App\Enums\StatusKeputusanDirektur;
use App\Http\Controllers\Controller;
use App\Http\Requests\Direktur\DecideSanctionRequest;
use App\Models\Bukti;
use App\Models\CatatanInvestigasi;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class KeputusanController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->string('status')->trim()->toString();
        $allowedStatuses = [
            StatusKasus::MENUNGGU_KEPUTUSAN->value,
            StatusKasus::DIPUTUSKAN->value,
            StatusKasus::SELESAI->value,
        ];

        $laporanList = Laporan::query()
            ->whereIn('status', $allowedStatuses)
            ->when(
                in_array($statusFilter, $allowedStatuses, true),
                fn ($query) => $query->where('status', $statusFilter),
            )
            ->with([
                'terlapor:id,jurusan_id,nim,nama',
                'jurusan:id,kode,nama',
                'rekomendasiKeputusan.kriteriaDitetapkan:id,kode,nama_pelanggaran,pasal,tingkat',
            ])
            ->latest('id')
            ->get()
            ->map(static fn (Laporan $item): array => [
                'id' => $item->id,
                'nomor_laporan' => $item->nomor_laporan,
                'tahun_akademik' => $item->tahun_akademik,
                'status' => $item->status->value,
                'status_label' => $item->status->label(),
                'tanggal_kejadian' => $item->tanggal_kejadian->toDateString(),
                'terlapor' => $item->terlapor,
                'jurusan' => $item->jurusan,
                'rekomendasi' => $item->rekomendasiKeputusan instanceof RekomendasiKeputusan ? [
                    'tingkat_ditetapkan_label' => $item->rekomendasiKeputusan->tingkat_ditetapkan->label(),
                    'luas_dampak_label' => $item->rekomendasiKeputusan->luas_dampak->label(),
                    'rekomendasi_sanksi' => $item->rekomendasiKeputusan->rekomendasi_sanksi,
                    'status_keputusan_label' => $item->rekomendasiKeputusan->status_keputusan?->label(),
                    'nomor_sk' => $item->rekomendasiKeputusan->nomor_sk,
                    'kriteria_ditetapkan' => $item->rekomendasiKeputusan->kriteriaDitetapkan,
                ] : null,
            ])
            ->values();

        $rawCounts = Laporan::query()
            ->whereIn('status', $allowedStatuses)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $summary = [
            'menunggu_keputusan' => (int) ($rawCounts[StatusKasus::MENUNGGU_KEPUTUSAN->value] ?? 0),
            'diputuskan' => (int) ($rawCounts[StatusKasus::DIPUTUSKAN->value] ?? 0),
            'selesai' => (int) ($rawCounts[StatusKasus::SELESAI->value] ?? 0),
        ];

        return Inertia::render('direktur/keputusan/Index', [
            'laporan' => $laporanList,
            'summary' => $summary,
            'filters' => [
                'status' => in_array($statusFilter, $allowedStatuses, true) ? $statusFilter : '',
            ],
        ]);
    }

    public function show(Request $request, Laporan $laporan): Response
    {
        Gate::authorize('view', $laporan);

        /** @var User $user */
        $user = $request->user();

        $laporan->load([
            'terlapor:id,jurusan_id,nim,nama',
            'jurusan:id,kode,nama',
            'kriteriaDugaan:id,kode,nama_pelanggaran,tingkat,dokumen_sumber,pasal,sanksi_minimal,sanksi_maksimal',
            'pjKomdis:id,user_id,jurusan_id,jabatan',
            'pjKomdis.user:id,name',
            'bukti',
            'catatanInvestigasi.pencatat:id,name',
            'rekomendasiKeputusan.kriteriaDitetapkan:id,kode,nama_pelanggaran,tingkat,dokumen_sumber,pasal,sanksi_minimal,sanksi_maksimal',
            'rekomendasiKeputusan.direktur:id,name',
            'riwayatStatus.pelaku:id,name',
        ]);

        // Privasi BR-04: tidak mengirim nama_pelapor, no_hp_pelapor, email_pelapor, atau status_pelapor ke Direktur.
        $laporanPayload = [
            'id' => $laporan->id,
            'nomor_laporan' => $laporan->nomor_laporan,
            'tahun_akademik' => $laporan->tahun_akademik,
            'status' => $laporan->status->value,
            'status_label' => $laporan->status->label(),
            'tanggal_kejadian' => $laporan->tanggal_kejadian->toDateString(),
            'penerbit_dokumen' => $laporan->penerbit_dokumen,
            'uraian' => $laporan->uraian,
            'terlapor' => $laporan->terlapor,
            'jurusan' => $laporan->jurusan,
            'kriteria_dugaan' => $laporan->kriteriaDugaan,
            'pj_komdis_name' => $laporan->pjKomdis?->user?->name,
        ];

        $buktiPayload = $laporan->bukti->map(static fn (Bukti $item): array => [
            'id' => $item->id,
            'jenis_bukti_label' => $item->jenis_bukti->label(),
            'nama_file' => $item->nama_file,
            'ukuran_byte' => $item->ukuran_byte,
            'preview_url' => route('files.bukti.show', $item),
        ])->values();

        $catatanPayload = $laporan->catatanInvestigasi
            ->sortByDesc('dicatat_pada')
            ->values()
            ->map(static fn (CatatanInvestigasi $item): array => [
                'id' => $item->id,
                'jenis_catatan_label' => $item->jenis_catatan->label(),
                'isi_catatan' => $item->isi_catatan,
                'dihadiri' => $item->dihadiri,
                'dicatat_pada' => $item->dicatat_pada->toIso8601String(),
                'pencatat_name' => $item->pencatat->name ?? 'Komdis Pusat',
            ]);

        $rekomendasi = $laporan->rekomendasiKeputusan;
        $rekomendasiPayload = $rekomendasi instanceof RekomendasiKeputusan ? [
            'id' => $rekomendasi->id,
            'kriteria_ditetapkan' => $rekomendasi->kriteriaDitetapkan,
            'tingkat_ditetapkan_label' => $rekomendasi->tingkat_ditetapkan->label(),
            'luas_dampak_label' => $rekomendasi->luas_dampak->label(),
            'dasar_penetapan' => $rekomendasi->dasar_penetapan,
            'rekomendasi_sanksi' => $rekomendasi->rekomendasi_sanksi,
            'status_keputusan' => $rekomendasi->status_keputusan?->value,
            'status_keputusan_label' => $rekomendasi->status_keputusan?->label(),
            'keputusan_sanksi' => $rekomendasi->keputusan_sanksi,
            'catatan_direktur' => $rekomendasi->catatan_direktur,
            'diputuskan_pada' => $rekomendasi->diputuskan_pada?->toIso8601String(),
            'direktur_name' => $rekomendasi->direktur?->name,
            'nomor_sk' => $rekomendasi->nomor_sk,
            'tanggal_sk' => $rekomendasi->tanggal_sk?->toDateString(),
            'sk_url' => $rekomendasi->file_sk_path !== null ? route('files.sk.show', $laporan) : null,
        ] : null;

        $riwayatPayload = $laporan->riwayatStatus->map(static fn (RiwayatStatus $item): array => [
            'id' => $item->id,
            'status_baru_label' => $item->status_baru->label(),
            'catatan' => $item->catatan,
            'pelaku_name' => $item->pelaku->name ?? 'Pelapor Publik',
            'diubah_pada' => $item->diubah_pada->toIso8601String(),
        ])->values();

        $riwayatPutusanTerlapor = Laporan::query()
            ->countedInRecap()
            ->where('terlapor_id', $laporan->terlapor_id)
            ->where('id', '!=', $laporan->id)
            ->with(['rekomendasiKeputusan.kriteriaDitetapkan:id,kode,nama_pelanggaran,pasal'])
            ->latest('id')
            ->get(['id', 'nomor_laporan', 'tahun_akademik', 'status']);

        return Inertia::render('direktur/keputusan/Show', [
            'laporan' => $laporanPayload,
            'bukti' => $buktiPayload,
            'catatanInvestigasi' => $catatanPayload,
            'rekomendasi' => $rekomendasiPayload,
            'riwayatStatus' => $riwayatPayload,
            'riwayatPutusanTerlapor' => $riwayatPutusanTerlapor,
            'canDecide' => $user->can('decide', $laporan),
            'keputusanOptions' => array_map(
                static fn (StatusKeputusanDirektur $item): array => [
                    'value' => $item->value,
                    'label' => $item->label(),
                ],
                StatusKeputusanDirektur::cases(),
            ),
        ]);
    }

    public function decide(
        DecideSanctionRequest $request,
        Laporan $laporan,
        DecideSanctionAction $action,
    ): RedirectResponse {
        Gate::authorize('decide', $laporan);

        /** @var User $direktur */
        $direktur = $request->user();
        $fileSk = $request->file('file_sk');

        $action->handle(
            $laporan,
            $direktur,
            $request->validated(),
            $fileSk instanceof UploadedFile ? $fileSk : null,
        );

        return to_route('direktur.keputusan.index')
            ->with('success', 'Keputusan Direktur berhasil disimpan.');
    }
}
