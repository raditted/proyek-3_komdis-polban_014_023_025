<?php

use App\Enums\JenisAnggotaKomdis;
use App\Enums\RoleUser;
use App\Models\AnggotaKomdis;
use App\Models\Jurusan;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-21: komdis pusat dapat mengelola anggota komdis, membuat akun baru, dan menunjuk penanggung jawab', function () {
    $adminKomdis = User::factory()->komdisPusat()->create();
    $jurusanJtk = Jurusan::query()->create(['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika']);
    $jurusanJte = Jurusan::query()->create(['kode' => 'JTE', 'nama' => 'Teknik Elektro']);

    $existingKomdisUser = User::factory()->komdisPusat()->create([
        'name' => 'Dosen Perwakilan JTK',
        'email' => 'dosen.jtk@polban.ac.id',
    ]);

    $this->actingAs($adminKomdis)
        ->post(route('master.anggota-komdis.store'), [
            'create_user' => false,
            'user_id' => $existingKomdisUser->id,
            'jenis' => JenisAnggotaKomdis::JURUSAN->value,
            'jurusan_id' => $jurusanJtk->id,
            'jabatan' => 'Perwakilan Jurusan JTK',
            'is_penanggung_jawab' => false,
        ])
        ->assertRedirect(route('master.anggota-komdis.index'))
        ->assertSessionHas('success');

    $anggotaJtk = AnggotaKomdis::query()->where('user_id', $existingKomdisUser->id)->firstOrFail();

    expect($anggotaJtk->jurusan_id)->toBe($jurusanJtk->id)
        ->and($anggotaJtk->jenis)->toBe(JenisAnggotaKomdis::JURUSAN)
        ->and($anggotaJtk->is_penanggung_jawab)->toBeFalse();

    $this->actingAs($adminKomdis)
        ->post(route('master.anggota-komdis.store'), [
            'create_user' => true,
            'name' => 'Sekretaris Komdis Pusat',
            'email' => 'sekretaris.komdis@polban.ac.id',
            'nim_nip' => '198805102015041002',
            'password' => 'rahasia123',
            'jenis' => JenisAnggotaKomdis::PUSAT->value,
            'jurusan_id' => null,
            'jabatan' => 'Sekretaris Komisi Disiplin',
            'is_penanggung_jawab' => true,
        ])
        ->assertRedirect(route('master.anggota-komdis.index'));

    $newUser = User::query()->where('email', 'sekretaris.komdis@polban.ac.id')->firstOrFail();

    expect($newUser->role)->toBe(RoleUser::KOMDIS_PUSAT)
        ->and($newUser->anggotaKomdis?->is_penanggung_jawab)->toBeTrue();

    $this->actingAs($adminKomdis)
        ->put(route('master.anggota-komdis.update', $anggotaJtk), [
            'jenis' => JenisAnggotaKomdis::JURUSAN->value,
            'jurusan_id' => $jurusanJte->id,
            'jabatan' => 'Koordinator Perwakilan JTE',
        ])
        ->assertRedirect(route('master.anggota-komdis.index'));

    expect($anggotaJtk->fresh()?->jurusan_id)->toBe($jurusanJte->id)
        ->and($anggotaJtk->fresh()?->jabatan)->toBe('Koordinator Perwakilan JTE');

    $this->actingAs($adminKomdis)
        ->patch(route('master.anggota-komdis.assign-pj', $anggotaJtk), [
            'is_penanggung_jawab' => true,
        ])
        ->assertRedirect(route('master.anggota-komdis.index'));

    expect($anggotaJtk->fresh()?->is_penanggung_jawab)->toBeTrue();

    $this->actingAs($adminKomdis)
        ->get(route('master.anggota-komdis.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/anggota-komdis/Index')
            ->has('anggotaKomdis', 2)
            ->has('jurusanSummary', 2));
});

test('AC-22: tamu dan direktur ditolak mengakses seluruh endpoint anggota komdis', function () {
    $direktur = User::factory()->direktur()->create();
    $komdisUser = User::factory()->komdisPusat()->create();
    $anggota = AnggotaKomdis::query()->create([
        'user_id' => $komdisUser->id,
        'jurusan_id' => null,
        'jenis' => JenisAnggotaKomdis::PUSAT,
        'jabatan' => 'Ketua Komdis',
        'is_penanggung_jawab' => true,
    ]);

    $this->get(route('master.anggota-komdis.index'))->assertRedirect(route('login'));
    $this->post(route('master.anggota-komdis.store'), [])->assertRedirect(route('login'));

    $this->actingAs($direktur)->get(route('master.anggota-komdis.index'))->assertForbidden();
    $this->actingAs($direktur)->post(route('master.anggota-komdis.store'), [])->assertForbidden();
    $this->actingAs($direktur)->put(route('master.anggota-komdis.update', $anggota), [])->assertForbidden();
    $this->actingAs($direktur)->patch(route('master.anggota-komdis.assign-pj', $anggota))->assertForbidden();
});

test('validasi anggota komdis mewajibkan jurusan untuk perwakilan jurusan dan menolak user ber-role direktur', function () {
    $adminKomdis = User::factory()->komdisPusat()->create();
    $direktur = User::factory()->direktur()->create();

    $this->actingAs($adminKomdis)
        ->post(route('master.anggota-komdis.store'), [
            'create_user' => false,
            'user_id' => $direktur->id,
            'jenis' => JenisAnggotaKomdis::JURUSAN->value,
            'jurusan_id' => null,
            'jabatan' => 'Perwakilan Jurusan',
        ])
        ->assertSessionHasErrors(['user_id', 'jurusan_id']);
});
