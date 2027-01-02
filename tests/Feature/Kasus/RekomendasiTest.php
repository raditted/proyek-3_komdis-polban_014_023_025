<?php

use App\Enums\JenisCatatanInvestigasi;
use App\Enums\KategoriAturan;
use App\Enums\LuasDampak;
use App\Enums\StatusKasus;
use App\Enums\StatusKeputusanDirektur;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\CatatanInvestigasi;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\Terlapor;
use App\Models\User;

function buatLaporanSiapRekomendasi(StatusKasus $status = StatusKasus::DALAM_INVESTIGASI): array
{
    $jurusan = Jurusan::query()->create(['kode' => 'JTE', 'nama' => 'Teknik Elektro']);
    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251311055',
        'nama' => 'Mahasiswa Terlapor Rekomendasi',
    ]);
    $kriteria = KriteriaPelanggaran::query()->create([
        'kode' => 'AKD-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::AKADEMIK->value,
        'nama_pelanggaran' => 'Pemalsuan Tanda Tangan Akademik',
        'tingkat' => TingkatPelanggaran::BERAT->value,
        'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
        'pasal' => 'Pasal 33',
        'deskripsi' => 'Pemalsuan dokumen akademik.',
        'sanksi_minimal' => 'Skorsing 1 semester',
        'sanksi_maksimal' => 'Dikeluarkan permanen / DO',
        'status' => StatusKriteria::AKTIF->value,
    ]);

    $laporan = Laporan::query()->create([
        'nomor_laporan' => 'KMD-2026-0801',
        'tahun_akademik' => '2026/2027',
        'nama_pelapor' => 'Pelapor Akademik',
        'no_hp_pelapor' => '081299998888',
        'status_pelapor' => StatusPelapor::KAJUR->value,
        'terlapor_id' => $terlapor->id,
        'jurusan_id' => $jurusan->id,
        'kriteria_dugaan_id' => $kriteria->id,
        'uraian' => 'Dugaan pemalsuan tanda tangan.',
        'tanggal_kejadian' => now()->subDays(3)->toDateString(),
        'persetujuan_itikad_baik' => true,
        'status' => $status->value,
    ]);

    return [$laporan, $kriteria];
}

test('AC-15 & AC-32: komdis pusat dapat mengirim 1 rekomendasi sanksi terberat setelah BR-03 dan BR-09 terpenuhi', function () {
    $komdis = User::factory()->komdisPusat()->create();
    [$laporan, $kriteria] = buatLaporanSiapRekomendasi();

    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::WAWANCARA_TERLAPOR->value,
        'isi_catatan' => 'Terlapor mengakui perbuatannya saat klarifikasi.',
        'dicatat_pada' => now(),
    ]);
    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR->value,
        'isi_catatan' => 'Terlapor menyampaikan permohonan keringanan.',
        'dicatat_pada' => now(),
    ]);

    $this->actingAs($komdis)
        ->post(route('kasus.rekomendasi.store', $laporan), [
            'kriteria_ditetapkan_id' => $kriteria->id,
            'luas_dampak' => LuasDampak::POLBAN_DAN_NEGARA->value,
            'tingkat_ditetapkan' => TingkatPelanggaran::BERAT->value,
            'dasar_penetapan' => 'Berdasarkan hasil wawancara dan pembuktian dokumen resmi.',
            'rekomendasi_sanksi' => 'Skorsing 2 semester (huruf e) disertai pembinaan akademik.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $laporan->refresh();
    $rekomendasi = RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->firstOrFail();

    expect($laporan->status)->toBe(StatusKasus::MENUNGGU_KEPUTUSAN)
        ->and($rekomendasi->tingkat_ditetapkan)->toBe(TingkatPelanggaran::BERAT)
        ->and($rekomendasi->luas_dampak)->toBe(LuasDampak::POLBAN_DAN_NEGARA);
});

test('AC-16: kirim rekomendasi ditolak jika belum ada catatan wawancara atau data pendukung BR-03', function () {
    $komdis = User::factory()->komdisPusat()->create();
    [$laporan, $kriteria] = buatLaporanSiapRekomendasi();

    $this->actingAs($komdis)
        ->post(route('kasus.rekomendasi.store', $laporan), [
            'kriteria_ditetapkan_id' => $kriteria->id,
            'luas_dampak' => LuasDampak::KELUARGA_BESAR_POLBAN->value,
            'tingkat_ditetapkan' => TingkatPelanggaran::SEDANG->value,
            'dasar_penetapan' => 'Dasar penetapan tanpa investigasi.',
            'rekomendasi_sanksi' => 'Skorsing 1 semester.',
        ])
        ->assertSessionHasErrors('catatan_investigasi');

    expect($laporan->fresh()->status)->toBe(StatusKasus::DALAM_INVESTIGASI);
});

test('AC-31: kirim rekomendasi ditolak jika belum ada pembelaan dan pemanggilan tak dihadiri kurang dari 2 kali BR-09', function () {
    $komdis = User::factory()->komdisPusat()->create();
    [$laporan, $kriteria] = buatLaporanSiapRekomendasi();

    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::WAWANCARA_SAKSI->value,
        'isi_catatan' => 'Wawancara saksi sudah dilakukan.',
        'dicatat_pada' => now(),
    ]);
    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::PEMANGGILAN_TERTULIS->value,
        'isi_catatan' => 'Pemanggilan tertulis pertama tidak dihadiri.',
        'dihadiri' => false,
        'dicatat_pada' => now(),
    ]);

    $this->actingAs($komdis)
        ->post(route('kasus.rekomendasi.store', $laporan), [
            'kriteria_ditetapkan_id' => $kriteria->id,
            'luas_dampak' => LuasDampak::KELUARGA_BESAR_POLBAN->value,
            'tingkat_ditetapkan' => TingkatPelanggaran::SEDANG->value,
            'dasar_penetapan' => 'Baru satu kali pemanggilan tidak dihadiri.',
            'rekomendasi_sanksi' => 'Skorsing 1 semester.',
        ])
        ->assertSessionHasErrors('pembelaan');

    expect($laporan->fresh()->status)->toBe(StatusKasus::DALAM_INVESTIGASI);

    // Pemanggilan kedua yang tidak dihadiri memenuhi BR-09
    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::PEMANGGILAN_TERTULIS->value,
        'isi_catatan' => 'Pemanggilan tertulis kedua juga tidak dihadiri.',
        'dihadiri' => false,
        'dicatat_pada' => now(),
    ]);

    $this->actingAs($komdis)
        ->post(route('kasus.rekomendasi.store', $laporan), [
            'kriteria_ditetapkan_id' => $kriteria->id,
            'luas_dampak' => LuasDampak::POLBAN_DAN_NEGARA->value,
            'tingkat_ditetapkan' => TingkatPelanggaran::BERAT->value,
            'dasar_penetapan' => 'Dua kali pemanggilan tertulis resmi tidak dihadiri terlapor.',
            'rekomendasi_sanksi' => 'Skorsing 2 semester.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($laporan->fresh()->status)->toBe(StatusKasus::MENUNGGU_KEPUTUSAN);
});

test('AC-27: revisi rekomendasi setelah ditolak direktur memakai updateOrCreate dan mereset status keputusan', function () {
    $komdis = User::factory()->komdisPusat()->create();
    $direktur = User::factory()->direktur()->create();
    [$laporan, $kriteria] = buatLaporanSiapRekomendasi();

    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::DATA_PENDUKUNG->value,
        'isi_catatan' => 'Bukti verifikasi tambahan telah dilampirkan.',
        'dicatat_pada' => now(),
    ]);
    CatatanInvestigasi::query()->create([
        'laporan_id' => $laporan->id,
        'pencatat_id' => $komdis->id,
        'jenis_catatan' => JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR->value,
        'isi_catatan' => 'Pembelaan terlapor sudah dicatat.',
        'dicatat_pada' => now(),
    ]);

    RekomendasiKeputusan::query()->create([
        'laporan_id' => $laporan->id,
        'kriteria_ditetapkan_id' => $kriteria->id,
        'tingkat_ditetapkan' => TingkatPelanggaran::SEDANG->value,
        'luas_dampak' => LuasDampak::KELUARGA_BESAR_POLBAN->value,
        'dasar_penetapan' => 'Rekomendasi awal.',
        'rekomendasi_sanksi' => 'Skorsing 1 semester.',
        'direktur_id' => $direktur->id,
        'status_keputusan' => StatusKeputusanDirektur::DITOLAK->value,
        'catatan_direktur' => 'Mohon pertegas dasar pembuktian.',
        'diputuskan_pada' => now()->subHour(),
    ]);

    $this->actingAs($komdis)
        ->post(route('kasus.rekomendasi.store', $laporan), [
            'kriteria_ditetapkan_id' => $kriteria->id,
            'luas_dampak' => LuasDampak::POLBAN_DAN_NEGARA->value,
            'tingkat_ditetapkan' => TingkatPelanggaran::BERAT->value,
            'dasar_penetapan' => 'Revisi rekomendasi dengan dasar pembuktian lebih lengkap.',
            'rekomendasi_sanksi' => 'Skorsing 2 semester.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $rekomendasi = RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->firstOrFail();

    expect(RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->count())->toBe(1)
        ->and($rekomendasi->status_keputusan)->toBeNull()
        ->and($rekomendasi->direktur_id)->toBeNull()
        ->and($rekomendasi->diputuskan_pada)->toBeNull()
        ->and($laporan->fresh()->status)->toBe(StatusKasus::MENUNGGU_KEPUTUSAN);
});

test('AC-28: direktur ditolak mengakses endpoint kirim rekomendasi', function () {
    $direktur = User::factory()->direktur()->create();
    [$laporan, $kriteria] = buatLaporanSiapRekomendasi();

    $this->actingAs($direktur)
        ->post(route('kasus.rekomendasi.store', $laporan), [
            'kriteria_ditetapkan_id' => $kriteria->id,
            'luas_dampak' => LuasDampak::ORGANISASI_MAHASISWA->value,
            'tingkat_ditetapkan' => TingkatPelanggaran::RINGAN->value,
            'dasar_penetapan' => 'Tidak berwenang.',
            'rekomendasi_sanksi' => 'Tidak berwenang.',
        ])
        ->assertForbidden();
});
