<?php

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\RekomendasiKeputusan;
use App\Models\User;
use App\Notifications\StatusKasusChangedNotification;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

test('AC-19: komdis pusat mengunggah SK dan mencatat pelaksanaan sanksi lalu menutup kasus menjadi selesai', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::DIPUTUSKAN)->firstOrFail();
    $fileSk = UploadedFile::fake()->create('sk-final.pdf', 250, 'application/pdf');

    $this->actingAs($komdis)
        ->post(route('kasus.upload-sk', $laporan), [
            'file_sk' => $fileSk,
            'nomor_sk' => 'SK/DIR/KMD/2026/010',
            'tanggal_sk' => now()->toDateString(),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $rekomendasi = RekomendasiKeputusan::query()->where('laporan_id', $laporan->id)->firstOrFail();
    expect($rekomendasi->file_sk_path)->not->toBeNull();
    Storage::disk('local')->assertExists((string) $rekomendasi->file_sk_path);

    $this->actingAs($komdis)
        ->post(route('kasus.close', $laporan), [
            'pelaksanaan_sanksi' => 'SK telah diserahkan kepada terlapor dan diteruskan ke jurusan.',
            'sanksi_terlaksana_pada' => now()->toDateString(),
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $laporan->refresh();
    $rekomendasi->refresh();

    expect($laporan->status)->toBe(StatusKasus::SELESAI)
        ->and($rekomendasi->pelaksanaan_sanksi)->toBe('SK telah diserahkan kepada terlapor dan diteruskan ke jurusan.')
        ->and(Laporan::countedInRecap()->where('id', $laporan->id)->exists())->toBeTrue();

    expect(
        Notifikasi::query()
            ->where('user_id', $direktur->id)
            ->where('laporan_id', $laporan->id)
            ->where('judul', 'like', '%Kasus Selesai Ditutup%')
            ->exists(),
    )->toBeTrue();

    Notification::assertSentTo(
        $direktur,
        StatusKasusChangedNotification::class,
        fn (StatusKasusChangedNotification $notification): bool => $notification->laporan->id === $laporan->id
            && ! str_contains($notification->pesan, $laporan->no_hp_pelapor),
    );
});

test('AC-20: menutup kasus tanpa SK terunggah atau tanpa catatan pelaksanaan sanksi ditolak BR-06', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::DIPUTUSKAN)->firstOrFail();

    // Tanpa SK dan tanpa catatan pelaksanaan
    $this->actingAs($komdis)
        ->post(route('kasus.close', $laporan), [
            'pelaksanaan_sanksi' => '',
        ])
        ->assertSessionHasErrors('pelaksanaan_sanksi');

    // Dengan catatan pelaksanaan, tapi belum ada file SK
    $this->actingAs($komdis)
        ->post(route('kasus.close', $laporan), [
            'pelaksanaan_sanksi' => 'Catatan lengkap tanpa file SK terunggah.',
        ])
        ->assertSessionHasErrors('file_sk');

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DIPUTUSKAN);
});

test('AC-19 & BR-06: tamu dan direktur ditolak pada endpoint SK dan penutupan kasus', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::DIPUTUSKAN)->firstOrFail();

    $this->post(route('kasus.upload-sk', $laporan), [])->assertRedirect(route('login'));
    $this->post(route('kasus.close', $laporan), [])->assertRedirect(route('login'));

    $this->actingAs($direktur)->post(route('kasus.upload-sk', $laporan), [])->assertForbidden();
    $this->actingAs($direktur)->post(route('kasus.close', $laporan), [])->assertForbidden();

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DIPUTUSKAN);
});

test('observer mengirim notifikasi internal saat rekomendasi ditolak Direktur kembali ke investigasi', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);
    Notification::fake();

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();

    $laporan->transitionTo(StatusKasus::DALAM_INVESTIGASI, $direktur, 'Mohon lengkapi saksi.');

    expect(
        Notifikasi::query()
            ->where('user_id', $komdis->id)
            ->where('laporan_id', $laporan->id)
            ->where('judul', 'like', '%Ditolak Direktur%')
            ->exists(),
    )->toBeTrue();

    Notification::assertSentTo($komdis, StatusKasusChangedNotification::class);
});

test('tidak dapat menutup kasus yang statusnya bukan diputuskan', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();

    $this->actingAs($komdis)
        ->post(route('kasus.close', $laporan), [
            'pelaksanaan_sanksi' => 'Mencoba menutup kasus yang belum diputuskan.',
        ])
        ->assertForbidden();

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DIAJUKAN);
});
