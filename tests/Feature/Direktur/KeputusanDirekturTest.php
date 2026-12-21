<?php

use App\Enums\StatusKasus;
use App\Enums\StatusKeputusanDirektur;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-17: direktur menyetujui rekomendasi dengan nomor SK dan opsional file SK sehingga masuk rekap BR-01', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();
    $fileSk = UploadedFile::fake()->create('sk-direktur.pdf', 300, 'application/pdf');

    $this->actingAs($direktur)
        ->get(route('direktur.keputusan.show', $laporan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('direktur/keputusan/Show')
            ->where('canDecide', true)
            ->missing('laporan.nama_pelapor')
            ->missing('laporan.no_hp_pelapor')
            ->missing('laporan.email_pelapor'));

    $this->actingAs($direktur)
        ->post(route('direktur.keputusan.decide', $laporan), [
            'status_keputusan' => StatusKeputusanDirektur::DISETUJUI->value,
            'keputusan_sanksi' => 'Skorsing 1 semester dan penundaan wisuda.',
            'nomor_sk' => 'SK/DIR/KMD/2026/002',
            'tanggal_sk' => now()->toDateString(),
            'file_sk' => $fileSk,
        ])
        ->assertRedirect(route('direktur.keputusan.index'))
        ->assertSessionHas('success');

    $laporan->refresh();
    $rekomendasi = RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->firstOrFail();

    expect($laporan->status)->toBe(StatusKasus::DIPUTUSKAN)
        ->and($rekomendasi->status_keputusan)->toBe(StatusKeputusanDirektur::DISETUJUI)
        ->and($rekomendasi->direktur_id)->toBe($direktur->id)
        ->and($rekomendasi->nomor_sk)->toBe('SK/DIR/KMD/2026/002')
        ->and($rekomendasi->file_sk_path)->not->toBeNull()
        ->and(Laporan::countedInRecap()->where('id', $laporan->id)->exists())->toBeTrue();

    Storage::disk('local')->assertExists((string) $rekomendasi->file_sk_path);
});

test('AC-17: direktur dapat mengubah sanksi dari rekomendasi Komdis Pusat', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();

    $this->actingAs($direktur)
        ->post(route('direktur.keputusan.decide', $laporan), [
            'status_keputusan' => StatusKeputusanDirektur::DIUBAH->value,
            'keputusan_sanksi' => 'Skorsing 2 semester penuh.',
            'nomor_sk' => 'SK/DIR/KMD/2026/003',
            'tanggal_sk' => now()->toDateString(),
            'catatan_direktur' => 'Diberatkan karena dampak luas terhadap institusi.',
        ])
        ->assertRedirect(route('direktur.keputusan.index'));

    $laporan->refresh();
    $rekomendasi = RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->firstOrFail();

    expect($laporan->status)->toBe(StatusKasus::DIPUTUSKAN)
        ->and($rekomendasi->status_keputusan)->toBe(StatusKeputusanDirektur::DIUBAH)
        ->and($rekomendasi->keputusan_sanksi)->toBe('Skorsing 2 semester penuh.');
});

test('AC-18: tamu dan komdis pusat ditolak mengakses endpoint keputusan direktur', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();

    $this->get(route('direktur.keputusan.index'))->assertRedirect(route('login'));
    $this->post(route('direktur.keputusan.decide', $laporan), [])->assertRedirect(route('login'));

    $this->actingAs($komdis)->get(route('direktur.keputusan.index'))->assertForbidden();
    $this->actingAs($komdis)->get(route('direktur.keputusan.show', $laporan))->assertForbidden();
    $this->actingAs($komdis)->post(route('direktur.keputusan.decide', $laporan), [])->assertForbidden();

    expect($laporan->fresh()?->status)->toBe(StatusKasus::MENUNGGU_KEPUTUSAN);
});

test('AC-27: direktur menolak rekomendasi tanpa catatan gagal validasi, dengan catatan kembali ke investigasi', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();

    $this->actingAs($direktur)
        ->post(route('direktur.keputusan.decide', $laporan), [
            'status_keputusan' => StatusKeputusanDirektur::DITOLAK->value,
            'catatan_direktur' => '',
        ])
        ->assertSessionHasErrors('catatan_direktur');

    $catatan = 'Bukti saksi belum lengkap, mohon pemeriksaan tambahan.';

    $this->actingAs($direktur)
        ->post(route('direktur.keputusan.decide', $laporan), [
            'status_keputusan' => StatusKeputusanDirektur::DITOLAK->value,
            'catatan_direktur' => $catatan,
        ])
        ->assertRedirect(route('direktur.keputusan.index'))
        ->assertSessionHas('success');

    $laporan->refresh();
    $rekomendasi = RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->firstOrFail();

    expect($laporan->status)->toBe(StatusKasus::DALAM_INVESTIGASI)
        ->and($rekomendasi->status_keputusan)->toBe(StatusKeputusanDirektur::DITOLAK)
        ->and($rekomendasi->catatan_direktur)->toBe($catatan)
        ->and(Laporan::countedInRecap()->where('id', $laporan->id)->exists())->toBeFalse();
});
