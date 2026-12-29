<?php

use App\Enums\RoleUser;
use App\Enums\StatusKasus;
use App\Enums\StatusPelapor;
use App\Models\Bukti;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('seeder menyediakan 2 role akun dan 6 status kasus Kontrak v2 dengan pelapor non-login', function () {
    Storage::fake('local');

    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('role', RoleUser::KOMDIS_PUSAT)->count())->toBe(2)
        ->and(User::query()->where('role', RoleUser::DIREKTUR)->count())->toBe(1)
        ->and(KriteriaPelanggaran::active()->count())->toBe(4);

    foreach (StatusKasus::cases() as $status) {
        expect(Laporan::query()->where('status', $status)->exists())->toBeTrue();
    }

    $diajukan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();

    expect($diajukan->nama_pelapor)->not->toBeEmpty()
        ->and($diajukan->no_hp_pelapor)->not->toBeEmpty()
        ->and($diajukan->status_pelapor)->toBeInstanceOf(StatusPelapor::class)
        ->and($diajukan->riwayatStatus()->firstOrFail()->pelaku_id)->toBeNull();
});

test('AC-01: komdis pusat dan direktur menerima shared props role yang sesuai di dashboard', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdisPusat = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();

    $expectedKomdisUnread = $komdisPusat->notifikasi()->whereNull('dibaca_pada')->count();
    $expectedDirekturUnread = $direktur->notifikasi()->whereNull('dibaca_pada')->count();

    expect($expectedKomdisUnread)->toBeGreaterThanOrEqual(1)
        ->and($expectedDirekturUnread)->toBeGreaterThanOrEqual(1);

    $this->actingAs($komdisPusat)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.role', RoleUser::KOMDIS_PUSAT->value)
            ->where('auth.user.role_label', 'Komdis Pusat')
            ->where('notifications.unread_count', $expectedKomdisUnread));

    $this->actingAs($direktur)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('auth.user.role', RoleUser::DIREKTUR->value)
            ->where('auth.user.role_label', 'Direktur')
            ->where('notifications.unread_count', $expectedDirekturUnread));
});

test('AC-02: middleware role menolak tamu dan role yang tidak berwenang', function () {
    Route::middleware(['auth', 'role:direktur'])->get('/_test-direktur-only', fn () => 'ok');

    $this->get('/_test-direktur-only')->assertRedirect(route('login'));

    $komdisPusat = User::factory()->komdisPusat()->create();
    $direktur = User::factory()->direktur()->create();

    $this->actingAs($komdisPusat)
        ->get('/_test-direktur-only')
        ->assertForbidden();

    $this->actingAs($direktur)
        ->get('/_test-direktur-only')
        ->assertOk();
});

test('BR-01 & scope: countedInRecap hanya menghitung status diputuskan dan selesai serta forJurusan memfilter jurusan', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $recapStatuses = Laporan::countedInRecap()
        ->get()
        ->map(fn (Laporan $laporan): string => $laporan->status->value)
        ->all();

    expect($recapStatuses)->toHaveCount(2)
        ->and($recapStatuses)->each->toBeIn(StatusKasus::recapValues());

    $jte = Jurusan::query()->where('kode', 'JTE')->firstOrFail();

    expect(Laporan::forJurusan($jte->id)->count())->toBe(2);
});

test('state machine 6 status mencatat riwayat status dan menolak transisi tidak valid', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $laporan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();

    expect(fn () => $laporan->transitionTo(StatusKasus::SELESAI, $komdis))
        ->toThrow(InvalidArgumentException::class);

    $laporan->transitionTo(StatusKasus::DALAM_INVESTIGASI, $komdis, 'Investigasi dimulai.');

    $latestHistory = $laporan->riwayatStatus()->latest('id')->firstOrFail();

    expect($laporan->fresh()?->status)->toBe(StatusKasus::DALAM_INVESTIGASI)
        ->and($latestHistory->pelaku_id)->toBe($komdis->id)
        ->and($latestHistory->status_lama)->toBe(StatusKasus::DIAJUKAN)
        ->and($latestHistory->status_baru)->toBe(StatusKasus::DALAM_INVESTIGASI)
        ->and($latestHistory->catatan)->toBe('Investigasi dimulai.');
});

test('policy dan file access controller membatasi akses bukti dan SK sesuai role dan status kasus', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();

    $laporanDiajukan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();
    $buktiDiajukan = Bukti::query()->where('laporan_id', $laporanDiajukan->id)->firstOrFail();

    $laporanMenunggu = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();
    $buktiMenunggu = Bukti::query()->where('laporan_id', $laporanMenunggu->id)->firstOrFail();

    $laporanSelesai = Laporan::query()->where('status', StatusKasus::SELESAI)->firstOrFail();

    $this->get(route('files.bukti.show', $buktiDiajukan))
        ->assertRedirect(route('login'));

    $this->actingAs($direktur)
        ->get(route('files.bukti.show', $buktiDiajukan))
        ->assertForbidden();

    $this->actingAs($direktur)
        ->get(route('files.bukti.show', $buktiMenunggu))
        ->assertOk();

    $this->actingAs($komdis)
        ->get(route('files.bukti.show', $buktiDiajukan))
        ->assertOk();

    $this->actingAs($komdis)
        ->get(route('files.sk.show', $laporanSelesai))
        ->assertOk();
});
