<?php

use App\Enums\JenisAnggotaKomdis;
use App\Enums\KategoriAturan;
use App\Enums\StatusKasus;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\AnggotaKomdis;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\Terlapor;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function buatFixtureKasus(StatusKasus $status = StatusKasus::DIAJUKAN, string $nomor = 'KMD-2026-0101', string $kodeJurusan = 'JTK'): array
{
    $jurusan = Jurusan::query()->firstOrCreate(
        ['kode' => $kodeJurusan],
        ['nama' => 'Jurusan '.$kodeJurusan],
    );

    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251511'.str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT),
        'nama' => 'Mahasiswa Uji '.$kodeJurusan,
    ]);

    $kriteria = KriteriaPelanggaran::query()->firstOrCreate(
        ['kode' => 'AKD-DEV06', 'versi' => 1],
        [
            'kategori_aturan' => KategoriAturan::AKADEMIK,
            'nama_pelanggaran' => 'Pemalsuan Surat Keterangan',
            'tingkat' => TingkatPelanggaran::BERAT,
            'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
            'pasal' => 'Pasal 24 Ayat (2)',
            'deskripsi' => 'Dugaan pemalsuan surat keterangan resmi.',
            'sanksi_minimal' => 'Skorsing 1 semester (huruf e)',
            'sanksi_maksimal' => 'Dikeluarkan permanen / DO (huruf f)',
            'status' => StatusKriteria::AKTIF,
        ],
    );

    $laporan = Laporan::query()->create([
        'nomor_laporan' => $nomor,
        'tahun_akademik' => '2025/2026',
        'nama_pelapor' => 'Pelapor Rahasia',
        'no_hp_pelapor' => '081234567890',
        'status_pelapor' => StatusPelapor::MAHASISWA,
        'terlapor_id' => $terlapor->id,
        'jurusan_id' => $jurusan->id,
        'kriteria_dugaan_id' => $kriteria->id,
        'uraian' => 'Kronologi dugaan pelanggaran untuk pengujian DEV-06.',
        'tanggal_kejadian' => '2026-12-01',
        'persetujuan_itikad_baik' => true,
        'status' => $status,
    ]);

    return [$laporan, $jurusan, $terlapor, $kriteria];
}

test('AC-07 & AC-11: komdis pusat dapat memfilter daftar kasus, menunjuk PJ, dan memulai investigasi', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $pjUser = User::factory()->komdisPusat()->create(['name' => 'Ketua Komdis Uji']);
    $pj = AnggotaKomdis::query()->create([
        'user_id' => $pjUser->id,
        'jurusan_id' => null,
        'jenis' => JenisAnggotaKomdis::PUSAT,
        'jabatan' => 'Ketua Komdis',
        'is_penanggung_jawab' => true,
    ]);

    [$laporanJtk, $jurusanJtk] = buatFixtureKasus(StatusKasus::DIAJUKAN, 'KMD-2026-0101', 'JTK');
    buatFixtureKasus(StatusKasus::DALAM_INVESTIGASI, 'KMD-2026-0102', 'JTE');

    $this->actingAs($komdis)
        ->get(route('kasus.index', ['jurusan_id' => $jurusanJtk->id, 'status' => StatusKasus::DIAJUKAN->value]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kasus/Index')
            ->has('laporan', 1)
            ->where('laporan.0.nomor_laporan', 'KMD-2026-0101')
            ->has('statusSummary', 6));

    $this->actingAs($komdis)
        ->from(route('kasus.index'))
        ->post(route('kasus.start-investigation', $laporanJtk), [
            'pj_komdis_id' => $pj->id,
            'catatan_verifikasi' => 'Bukti awal sudah dikonfirmasi ke penerbit surat.',
            'checklist_verifikasi' => [
                'identitas_pelapor_valid' => true,
                'bukti_awal_memadai' => true,
                'ranah_komdis_pusat' => true,
            ],
        ])
        ->assertRedirect(route('kasus.index'))
        ->assertSessionHas('success');

    $laporanJtk->refresh();
    $latestHistory = $laporanJtk->riwayatStatus()->reorder()->latest('id')->firstOrFail();

    expect($laporanJtk->status)->toBe(StatusKasus::DALAM_INVESTIGASI)
        ->and($laporanJtk->pj_komdis_id)->toBe($pj->id)
        ->and($laporanJtk->catatan_verifikasi)->toBe('Bukti awal sudah dikonfirmasi ke penerbit surat.')
        ->and($laporanJtk->checklist_verifikasi)->toMatchArray(['bukti_awal_memadai' => true])
        ->and($latestHistory->pelaku_id)->toBe($komdis->id)
        ->and($latestHistory->status_lama)->toBe(StatusKasus::DIAJUKAN)
        ->and($latestHistory->status_baru)->toBe(StatusKasus::DALAM_INVESTIGASI);
});

test('AC-10: tamu dan direktur ditolak mengakses daftar kasus dan endpoint mulai investigasi', function () {
    $direktur = User::factory()->direktur()->create();
    [$laporan] = buatFixtureKasus(StatusKasus::DIAJUKAN, 'KMD-2026-0103', 'JTK');

    $this->get(route('kasus.index'))->assertRedirect(route('login'));
    $this->post(route('kasus.start-investigation', $laporan), [])->assertRedirect(route('login'));

    $this->actingAs($direktur)->get(route('kasus.index'))->assertForbidden();
    $this->actingAs($direktur)->post(route('kasus.start-investigation', $laporan), [])->assertForbidden();
});

test('AC-12: memulai investigasi pada laporan berstatus ditolak atau selain diajukan ditolak sistem', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $pjUser = User::factory()->komdisPusat()->create();
    $pj = AnggotaKomdis::query()->create([
        'user_id' => $pjUser->id,
        'jurusan_id' => null,
        'jenis' => JenisAnggotaKomdis::PUSAT,
        'jabatan' => 'Anggota Komdis',
        'is_penanggung_jawab' => true,
    ]);

    [$laporanDitolak] = buatFixtureKasus(StatusKasus::DITOLAK, 'KMD-2026-0104', 'JTK');
    [$laporanSelesai] = buatFixtureKasus(StatusKasus::SELESAI, 'KMD-2026-0105', 'JTM');

    $this->actingAs($komdis)
        ->post(route('kasus.start-investigation', $laporanDitolak), [
            'pj_komdis_id' => $pj->id,
        ])
        ->assertSessionHasErrors('status');

    $this->actingAs($komdis)
        ->post(route('kasus.start-investigation', $laporanSelesai), [
            'pj_komdis_id' => $pj->id,
        ])
        ->assertSessionHasErrors('status');

    expect($laporanDitolak->fresh()?->status)->toBe(StatusKasus::DITOLAK)
        ->and($laporanDitolak->fresh()?->pj_komdis_id)->toBeNull()
        ->and($laporanSelesai->fresh()?->status)->toBe(StatusKasus::SELESAI);
});

test('validasi mewajibkan pemilihan pj_komdis_id yang valid saat memulai investigasi', function () {
    $komdis = User::factory()->komdisPusat()->create();
    [$laporan] = buatFixtureKasus(StatusKasus::DIAJUKAN, 'KMD-2026-0106', 'JTK');

    $this->actingAs($komdis)
        ->post(route('kasus.start-investigation', $laporan), [
            'pj_komdis_id' => null,
        ])
        ->assertSessionHasErrors('pj_komdis_id');

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DIAJUKAN);
});
