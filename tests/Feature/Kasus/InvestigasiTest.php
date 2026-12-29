<?php

use App\Enums\JenisCatatanInvestigasi;
use App\Enums\KategoriAturan;
use App\Enums\StatusKasus;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\CatatanInvestigasi;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\Terlapor;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function buatLaporanUntukInvestigasi(StatusKasus $status = StatusKasus::DALAM_INVESTIGASI): Laporan
{
    $jurusan = Jurusan::query()->create(['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika']);
    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251511077',
        'nama' => 'Terlapor Investigasi',
    ]);
    $kriteria = KriteriaPelanggaran::query()->create([
        'kode' => 'KDP-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN->value,
        'nama_pelanggaran' => 'Pemalsuan Dokumen',
        'tingkat' => TingkatPelanggaran::BERAT->value,
        'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa 2012',
        'pasal' => 'Pasal 12',
        'deskripsi' => 'Pemalsuan dokumen resmi.',
        'sanksi_minimal' => 'Skorsing 6 bulan',
        'sanksi_maksimal' => 'DO',
        'status' => StatusKriteria::AKTIF->value,
    ]);

    return Laporan::query()->create([
        'nomor_laporan' => 'KMD-2026-0701',
        'tahun_akademik' => '2026/2027',
        'nama_pelapor' => 'Pelapor Rahasia',
        'no_hp_pelapor' => '081234567890',
        'status_pelapor' => StatusPelapor::DOSEN->value,
        'terlapor_id' => $terlapor->id,
        'jurusan_id' => $jurusan->id,
        'kriteria_dugaan_id' => $kriteria->id,
        'uraian' => 'Dugaan pemalsuan tanda tangan.',
        'tanggal_kejadian' => now()->subDays(2)->toDateString(),
        'persetujuan_itikad_baik' => true,
        'status' => $status->value,
    ]);
}

test('AC-13: komdis pusat dapat mencatat hasil wawancara, pemanggilan tertulis, dan lampiran pada kasus dalam investigasi', function () {
    Storage::fake('local');

    $komdis = User::factory()->komdisPusat()->create();
    $laporan = buatLaporanUntukInvestigasi(StatusKasus::DALAM_INVESTIGASI);
    $lampiran = UploadedFile::fake()->create('bap-saksi.pdf', 300, 'application/pdf');

    $this->actingAs($komdis)
        ->post(route('kasus.investigasi.store', $laporan), [
            'jenis_catatan' => JenisCatatanInvestigasi::WAWANCARA_SAKSI->value,
            'isi_catatan' => 'Saksi menyatakan melihat terlapor menandatangani surat secara tidak sah.',
            'lampiran' => $lampiran,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->actingAs($komdis)
        ->post(route('kasus.investigasi.store', $laporan), [
            'jenis_catatan' => JenisCatatanInvestigasi::PEMANGGILAN_TERTULIS->value,
            'isi_catatan' => 'Pemanggilan tertulis pertama dikirim, terlapor tidak hadir tanpa keterangan.',
            'dihadiri' => false,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $catatan = CatatanInvestigasi::query()
        ->where('laporan_id', $laporan->id)
        ->orderBy('id')
        ->get();

    expect($catatan)->toHaveCount(2)
        ->and($catatan[0]->pencatat_id)->toBe($komdis->id)
        ->and($catatan[0]->lampiran_path)->not->toBeNull()
        ->and($catatan[1]->dihadiri)->toBeFalse();

    Storage::disk('local')->assertExists((string) $catatan[0]->lampiran_path);
});

test('AC-14: mencatat hasil investigasi ditolak apabila status kasus bukan dalam investigasi', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $laporan = buatLaporanUntukInvestigasi(StatusKasus::DIAJUKAN);

    $this->actingAs($komdis)
        ->post(route('kasus.investigasi.store', $laporan), [
            'jenis_catatan' => JenisCatatanInvestigasi::WAWANCARA_TERLAPOR->value,
            'isi_catatan' => 'Mencoba mencatat sebelum investigasi dimulai.',
        ])
        ->assertSessionHasErrors('status');

    expect(CatatanInvestigasi::query()->count())->toBe(0);
});

test('AC-28: direktur dan tamu ditolak mencatat hasil investigasi', function () {
    $direktur = User::factory()->direktur()->create();
    $laporan = buatLaporanUntukInvestigasi(StatusKasus::DALAM_INVESTIGASI);

    $this->post(route('kasus.investigasi.store', $laporan), [
        'jenis_catatan' => JenisCatatanInvestigasi::DATA_PENDUKUNG->value,
        'isi_catatan' => 'Akses anonim harus ditolak.',
    ])->assertRedirect(route('login'));

    $this->actingAs($direktur)
        ->post(route('kasus.investigasi.store', $laporan), [
            'jenis_catatan' => JenisCatatanInvestigasi::DATA_PENDUKUNG->value,
            'isi_catatan' => 'Direktur tidak berwenang mencatat investigasi.',
        ])
        ->assertForbidden();

    expect(CatatanInvestigasi::query()->count())->toBe(0);
});
