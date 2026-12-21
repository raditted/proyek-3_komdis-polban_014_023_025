<?php

namespace App\Http\Controllers\Kasus;

use App\Enums\RoleUser;
use App\Http\Controllers\Controller;
use App\Models\AnggotaKomdis;
use App\Models\Bukti;
use App\Models\CatatanInvestigasi;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class KasusShowController extends Controller
{
    public function __invoke(Request $request, Laporan $laporan): Response
    {
        Gate::authorize('view', $laporan);

        /** @var User $user */
        $user = $request->user();
        $isKomdisPusat = $user->hasRole(RoleUser::KOMDIS_PUSAT);

        $laporan->load([
            'terlapor:id,jurusan_id,nim,nama',
            'jurusan:id,kode,nama',
            'kriteriaDugaan:id,kode,versi,kategori_aturan,nama_pelanggaran,tingkat,dokumen_sumber,pasal,sanksi_minimal,sanksi_maksimal',
            'pjKomdis:id,user_id,jurusan_id,jenis,jabatan,is_penanggung_jawab',
            'pjKomdis.user:id,name',
            'pjKomdis.jurusan:id,kode,nama',
            'bukti',
            'catatanInvestigasi.pencatat:id,name',
            'rekomendasiKeputusan.kriteriaDitetapkan:id,kode,versi,kategori_aturan,nama_pelanggaran,tingkat,dokumen_sumber,pasal,sanksi_minimal,sanksi_maksimal',
            'rekomendasiKeputusan.direktur:id,name',
            'riwayatStatus.pelaku:id,name',
        ]);

        $laporanPayload = [
            'id' => $laporan->id,
            'nomor_laporan' => $laporan->nomor_laporan,
            'tahun_akademik' => $laporan->tahun_akademik,
            'terlapor_id' => $laporan->terlapor_id,
            'jurusan_id' => $laporan->jurusan_id,
            'kriteria_dugaan_id' => $laporan->kriteria_dugaan_id,
            'pj_komdis_id' => $laporan->pj_komdis_id,
            'uraian' => $laporan->uraian,
            'tanggal_kejadian' => $laporan->tanggal_kejadian->toDateString(),
            'penerbit_dokumen' => $laporan->penerbit_dokumen,
            'persetujuan_itikad_baik' => $laporan->persetujuan_itikad_baik,
            'status' => $laporan->status->value,
            'status_label' => $laporan->status->label(),
            'checklist_verifikasi' => $laporan->checklist_verifikasi,
            'catatan_verifikasi' => $laporan->catatan_verifikasi,
            'alasan_penolakan' => $laporan->alasan_penolakan,
            'terlapor' => $laporan->terlapor,
            'jurusan' => $laporan->jurusan,
            'kriteria_dugaan' => $laporan->kriteriaDugaan,
            'pj_komdis' => $laporan->pjKomdis,
            'created_at' => $laporan->created_at?->toIso8601String(),
        ];

        // Identitas & kontak pelapor bersifat rahasia (BR-04): hanya dikirim ke Komdis Pusat.
        if ($isKomdisPusat) {
            $laporanPayload['nama_pelapor'] = $laporan->nama_pelapor;
            $laporanPayload['no_hp_pelapor'] = $laporan->no_hp_pelapor;
            $laporanPayload['email_pelapor'] = $laporan->email_pelapor;
            $laporanPayload['status_pelapor'] = $laporan->status_pelapor->value;
            $laporanPayload['status_pelapor_label'] = $laporan->status_pelapor->label();
        }

        $buktiPayload = $laporan->bukti->map(static fn (Bukti $item): array => [
            'id' => $item->id,
            'jenis_bukti' => $item->jenis_bukti->value,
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
                'jenis_catatan' => $item->jenis_catatan->value,
                'jenis_catatan_label' => $item->jenis_catatan->label(),
                'isi_catatan' => $item->isi_catatan,
                'dihadiri' => $item->dihadiri,
                'has_lampiran' => $item->lampiran_path !== null,
                'dicatat_pada' => $item->dicatat_pada->toIso8601String(),
                'pencatat_name' => $item->pencatat->name ?? 'Sistem',
            ]);

        $rekomendasi = $laporan->rekomendasiKeputusan;
        $rekomendasiPayload = $rekomendasi instanceof RekomendasiKeputusan ? [
            'id' => $rekomendasi->id,
            'kriteria_ditetapkan_id' => $rekomendasi->kriteria_ditetapkan_id,
            'kriteria_ditetapkan' => $rekomendasi->kriteriaDitetapkan,
            'tingkat_ditetapkan' => $rekomendasi->tingkat_ditetapkan->value,
            'tingkat_ditetapkan_label' => $rekomendasi->tingkat_ditetapkan->label(),
            'luas_dampak' => $rekomendasi->luas_dampak->value,
            'luas_dampak_label' => $rekomendasi->luas_dampak->label(),
            'dasar_penetapan' => $rekomendasi->dasar_penetapan,
            'rekomendasi_sanksi' => $rekomendasi->rekomendasi_sanksi,
            'direktur_name' => $rekomendasi->direktur?->name,
            'status_keputusan' => $rekomendasi->status_keputusan?->value,
            'status_keputusan_label' => $rekomendasi->status_keputusan?->label(),
            'keputusan_sanksi' => $rekomendasi->keputusan_sanksi,
            'catatan_direktur' => $rekomendasi->catatan_direktur,
            'diputuskan_pada' => $rekomendasi->diputuskan_pada?->toIso8601String(),
            'nomor_sk' => $rekomendasi->nomor_sk,
            'tanggal_sk' => $rekomendasi->tanggal_sk?->toDateString(),
            'has_file_sk' => $rekomendasi->file_sk_path !== null,
            'sk_url' => $rekomendasi->file_sk_path !== null ? route('files.sk.show', $laporan) : null,
            'pelaksanaan_sanksi' => $rekomendasi->pelaksanaan_sanksi,
            'sanksi_terlaksana_pada' => $rekomendasi->sanksi_terlaksana_pada?->toIso8601String(),
        ] : null;

        $riwayatPayload = $laporan->riwayatStatus->map(static fn (RiwayatStatus $item): array => [
            'id' => $item->id,
            'status_lama' => $item->status_lama?->value,
            'status_lama_label' => $item->status_lama?->label(),
            'status_baru' => $item->status_baru->value,
            'status_baru_label' => $item->status_baru->label(),
            'catatan' => $item->catatan,
            'pelaku_name' => $item->pelaku->name ?? 'Pelapor Publik',
            'diubah_pada' => $item->diubah_pada->toIso8601String(),
        ])->values();

        $kriteriaAktif = $isKomdisPusat
            ? KriteriaPelanggaran::query()
                ->active()
                ->orderBy('kategori_aturan')
                ->orderBy('kode')
                ->get([
                    'id',
                    'kode',
                    'versi',
                    'kategori_aturan',
                    'nama_pelanggaran',
                    'tingkat',
                    'dokumen_sumber',
                    'pasal',
                    'sanksi_minimal',
                    'sanksi_maksimal',
                ])
            : [];

        $anggotaKomdis = $isKomdisPusat
            ? AnggotaKomdis::query()
                ->with(['user:id,name', 'jurusan:id,kode,nama'])
                ->orderByDesc('is_penanggung_jawab')
                ->orderBy('id')
                ->get()
            : [];

        $riwayatPutusanTerlapor = Laporan::query()
            ->countedInRecap()
            ->where('terlapor_id', $laporan->terlapor_id)
            ->where('id', '!=', $laporan->id)
            ->with(['rekomendasiKeputusan.kriteriaDitetapkan:id,kode,nama_pelanggaran,pasal'])
            ->latest('id')
            ->get(['id', 'nomor_laporan', 'tahun_akademik', 'status']);

        return Inertia::render('kasus/Show', [
            'laporan' => $laporanPayload,
            'bukti' => $buktiPayload,
            'catatanInvestigasi' => $catatanPayload,
            'rekomendasi' => $rekomendasiPayload,
            'riwayatStatus' => $riwayatPayload,
            'kriteriaAktif' => $kriteriaAktif,
            'anggotaKomdis' => $anggotaKomdis,
            'riwayatPutusanTerlapor' => $riwayatPutusanTerlapor,
            'can' => [
                'reject' => $user->can('reject', $laporan),
                'startInvestigation' => $user->can('startInvestigation', $laporan),
                'recordInvestigation' => $user->can('recordInvestigation', $laporan),
                'submitRecommendation' => $user->can('submitRecommendation', $laporan),
                'decide' => $user->can('decide', $laporan),
                'close' => $user->can('close', $laporan),
            ],
        ]);
    }
}
