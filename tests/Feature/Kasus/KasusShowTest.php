<?php

use App\Enums\StatusKasus;
use App\Models\Laporan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('tamu diarahkan ke login saat membuka detail kasus D07', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $laporan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();

    $this->get(route('kasus.show', $laporan))
        ->assertRedirect(route('login'));
});

test('komdis pusat dapat melihat detail kasus semua status beserta identitas pelapor rahasia dan panel izin', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $komdis = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
    $diajukan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();
    $investigasi = Laporan::query()->where('status', StatusKasus::DALAM_INVESTIGASI)->firstOrFail();

    $this->actingAs($komdis)
        ->get(route('kasus.show', $diajukan))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kasus/Show')
            ->where('laporan.nomor_laporan', $diajukan->nomor_laporan)
            ->where('laporan.nama_pelapor', $diajukan->nama_pelapor)
            ->where('laporan.no_hp_pelapor', $diajukan->no_hp_pelapor)
            ->where('can.startInvestigation', true)
            ->where('can.reject', true)
            ->where('can.recordInvestigation', false)
            ->where('can.decide', false)
            ->has('bukti', 1)
            ->has('riwayatStatus')
            ->has('anggotaKomdis')
            ->has('kriteriaAktif'));

    $this->actingAs($komdis)
        ->get(route('kasus.show', $investigasi))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kasus/Show')
            ->where('can.startInvestigation', false)
            ->where('can.recordInvestigation', true)
            ->where('can.submitRecommendation', true)
            ->has('catatanInvestigasi'));
});

test('direktur ditolak pada status awal dan tidak menerima identitas atau nomor HP pelapor saat meninjau kasus BR-04', function () {
    Storage::fake('local');
    $this->seed(DatabaseSeeder::class);

    $direktur = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();
    $diajukan = Laporan::query()->where('status', StatusKasus::DIAJUKAN)->firstOrFail();
    $ditolak = Laporan::query()->where('status', StatusKasus::DITOLAK)->firstOrFail();
    $investigasi = Laporan::query()->where('status', StatusKasus::DALAM_INVESTIGASI)->firstOrFail();
    $menunggu = Laporan::query()->where('status', StatusKasus::MENUNGGU_KEPUTUSAN)->firstOrFail();

    $this->actingAs($direktur)->get(route('kasus.show', $diajukan))->assertForbidden();
    $this->actingAs($direktur)->get(route('kasus.show', $ditolak))->assertForbidden();
    $this->actingAs($direktur)->get(route('kasus.show', $investigasi))->assertForbidden();

    $this->actingAs($direktur)
        ->get(route('kasus.show', $menunggu))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('kasus/Show')
            ->where('laporan.nomor_laporan', $menunggu->nomor_laporan)
            ->missing('laporan.nama_pelapor')
            ->missing('laporan.no_hp_pelapor')
            ->missing('laporan.email_pelapor')
            ->missing('laporan.status_pelapor')
            ->where('can.decide', true)
            ->where('can.startInvestigation', false)
            ->where('can.reject', false)
            ->where('can.close', false)
            ->has('rekomendasi'));
});
