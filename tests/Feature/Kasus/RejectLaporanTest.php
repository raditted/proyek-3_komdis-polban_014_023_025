<?php

use App\Enums\KategoriAturan;
use App\Enums\StatusKasus;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\Terlapor;
use App\Models\User;

function buatLaporanUntukPenolakan(StatusKasus $status = StatusKasus::DIAJUKAN, string $nomor = 'KMD-2026-0201'): Laporan
{
    $jurusan = Jurusan::query()->firstOrCreate(
        ['kode' => 'JTE'],
        ['nama' => 'Teknik Elektro'],
    );

    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251512'.str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT),
        'nama' => 'Mahasiswa Terlapor Uji',
    ]);

    $kriteria = KriteriaPelanggaran::query()->firstOrCreate(
        ['kode' => 'AKD-REJ06', 'versi' => 1],
        [
            'kategori_aturan' => KategoriAturan::AKADEMIK,
            'nama_pelanggaran' => 'Pelanggaran Ringan Ujian',
            'tingkat' => TingkatPelanggaran::RINGAN,
            'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
            'pasal' => 'Pasal 19',
            'deskripsi' => 'Kasus dugaan sanksi huruf a–d.',
            'sanksi_minimal' => 'Peringatan lisan (huruf a)',
            'sanksi_maksimal' => 'Nilai 0 ujian (huruf d)',
            'status' => StatusKriteria::AKTIF,
        ],
    );

    return Laporan::query()->create([
        'nomor_laporan' => $nomor,
        'tahun_akademik' => '2025/2026',
        'nama_pelapor' => 'Pelapor Publik',
        'no_hp_pelapor' => '081298765432',
        'status_pelapor' => StatusPelapor::DOSEN,
        'terlapor_id' => $terlapor->id,
        'jurusan_id' => $jurusan->id,
        'kriteria_dugaan_id' => $kriteria->id,
        'uraian' => 'Laporan untuk pengujian penolakan BR-05.',
        'tanggal_kejadian' => '2026-12-02',
        'persetujuan_itikad_baik' => true,
        'status' => $status,
    ]);
}

test('AC-08: menolak laporan tanpa alasan ditolak validasi BR-05', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $laporan = buatLaporanUntukPenolakan(StatusKasus::DIAJUKAN, 'KMD-2026-0201');

    $this->actingAs($komdis)
        ->post(route('kasus.reject', $laporan), [
            'alasan_penolakan' => '',
        ])
        ->assertSessionHasErrors('alasan_penolakan');

    $this->actingAs($komdis)
        ->post(route('kasus.reject', $laporan), [
            'alasan_penolakan' => 'ok',
        ])
        ->assertSessionHasErrors('alasan_penolakan');

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DIAJUKAN)
        ->and($laporan->fresh()?->alasan_penolakan)->toBeNull();
});

test('AC-09: komdis pusat menolak atau mengalihkan laporan ke kajur dengan alasan wajib dan tidak masuk rekap BR-01', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $laporan = buatLaporanUntukPenolakan(StatusKasus::DIAJUKAN, 'KMD-2026-0202');

    $alasan = 'Termasuk sanksi huruf a–d, dialihkan langsung ke Ketua Jurusan.';

    $this->actingAs($komdis)
        ->from(route('kasus.index'))
        ->post(route('kasus.reject', $laporan), [
            'alasan_penolakan' => $alasan,
            'catatan_verifikasi' => 'Sudah dikoordinasikan dengan perwakilan jurusan.',
            'checklist_verifikasi' => [
                'identitas_pelapor_valid' => true,
                'bukti_awal_memadai' => true,
                'ranah_komdis_pusat' => false,
            ],
        ])
        ->assertRedirect(route('kasus.index'))
        ->assertSessionHas('success');

    $laporan->refresh();
    $latestHistory = $laporan->riwayatStatus()->reorder()->latest('id')->firstOrFail();

    expect($laporan->status)->toBe(StatusKasus::DITOLAK)
        ->and($laporan->alasan_penolakan)->toBe($alasan)
        ->and($latestHistory->pelaku_id)->toBe($komdis->id)
        ->and($latestHistory->status_lama)->toBe(StatusKasus::DIAJUKAN)
        ->and($latestHistory->status_baru)->toBe(StatusKasus::DITOLAK)
        ->and($latestHistory->catatan)->toBe($alasan)
        ->and(Laporan::countedInRecap()->where('id', $laporan->id)->exists())->toBeFalse();
});

test('AC-10: tamu dan direktur ditolak pada endpoint penolakan laporan', function () {
    $direktur = User::factory()->direktur()->create();
    $laporan = buatLaporanUntukPenolakan(StatusKasus::DIAJUKAN, 'KMD-2026-0203');

    $this->post(route('kasus.reject', $laporan), [
        'alasan_penolakan' => 'Ditolak oleh tamu',
    ])->assertRedirect(route('login'));

    $this->actingAs($direktur)
        ->post(route('kasus.reject', $laporan), [
            'alasan_penolakan' => 'Ditolak oleh direktur',
        ])
        ->assertForbidden();

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DIAJUKAN);
});

test('menolak laporan yang statusnya bukan diajukan ditolak sistem', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $laporanInvestigasi = buatLaporanUntukPenolakan(StatusKasus::DALAM_INVESTIGASI, 'KMD-2026-0204');

    $this->actingAs($komdis)
        ->post(route('kasus.reject', $laporanInvestigasi), [
            'alasan_penolakan' => 'Tidak boleh menolak kasus yang sudah dalam investigasi.',
        ])
        ->assertSessionHasErrors('status');

    expect($laporanInvestigasi->fresh()?->status)->toBe(StatusKasus::DALAM_INVESTIGASI);
});
