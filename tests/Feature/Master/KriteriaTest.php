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
use Inertia\Testing\AssertableInertia as Assert;

test('AC-21: komdis pusat dapat melihat, memfilter, dan menerbitkan kriteria pelanggaran baru', function () {
    $komdis = User::factory()->komdisPusat()->create();

    $payload = [
        'kode' => 'akd-99',
        'kategori_aturan' => KategoriAturan::AKADEMIK->value,
        'nama_pelanggaran' => 'Pemalsuan Nilai atau Transkrip',
        'tingkat' => TingkatPelanggaran::BERAT->value,
        'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
        'pasal' => 'Pasal 24 Ayat (2)',
        'tautan_resmi' => 'https://polban.ac.id/peraturan-akademik-2025',
        'deskripsi' => 'Mengubah atau memalsukan dokumen nilai resmi.',
        'sanksi_minimal' => 'Skorsing 1 semester (huruf e)',
        'sanksi_maksimal' => 'Dikeluarkan permanen / DO (huruf f)',
        'sanksi_acuan' => 'Ranah Komdis Pusat dan Direktur (sanksi e–h)',
    ];

    $this->actingAs($komdis)
        ->post(route('master.kriteria.store'), $payload)
        ->assertRedirect(route('master.kriteria.index'))
        ->assertSessionHas('success');

    $created = KriteriaPelanggaran::query()->where('kode', 'AKD-99')->firstOrFail();

    expect($created->versi)->toBe(1)
        ->and($created->parent_id)->toBeNull()
        ->and($created->status)->toBe(StatusKriteria::AKTIF)
        ->and($created->kategori_aturan)->toBe(KategoriAturan::AKADEMIK);

    $this->actingAs($komdis)
        ->get(route('master.kriteria.index', ['search' => 'transkrip']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('master/kriteria/Index')
            ->has('kriteria', 1)
            ->where('kriteria.0.kode', 'AKD-99'));
});

test('AC-22: tamu dan direktur ditolak mengakses seluruh endpoint master kriteria', function () {
    $direktur = User::factory()->direktur()->create();

    $kriteria = KriteriaPelanggaran::query()->create([
        'kode' => 'DIS-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN,
        'nama_pelanggaran' => 'Pelanggaran Ketertiban',
        'tingkat' => TingkatPelanggaran::SEDANG,
        'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa 2012',
        'pasal' => 'Pasal 8',
        'deskripsi' => 'Mengganggu ketertiban umum kampus.',
        'sanksi_minimal' => 'Skorsing 1 semester',
        'sanksi_maksimal' => 'Skorsing 2 semester',
        'status' => StatusKriteria::AKTIF,
    ]);

    $this->get(route('master.kriteria.index'))->assertRedirect(route('login'));
    $this->post(route('master.kriteria.store'), [])->assertRedirect(route('login'));

    $this->actingAs($direktur)->get(route('master.kriteria.index'))->assertForbidden();
    $this->actingAs($direktur)->post(route('master.kriteria.store'), [])->assertForbidden();
    $this->actingAs($direktur)->put(route('master.kriteria.update', $kriteria), [])->assertForbidden();
    $this->actingAs($direktur)->patch(route('master.kriteria.archive', $kriteria))->assertForbidden();
});

test('AC-30: menerbitkan kriteria tanpa dokumen sumber, pasal, atau rentang sanksi ditolak validasi BR-07', function () {
    $komdis = User::factory()->komdisPusat()->create();

    $this->actingAs($komdis)
        ->post(route('master.kriteria.store'), [
            'kode' => 'ETK-01',
            'kategori_aturan' => KategoriAturan::KODE_ETIK->value,
            'nama_pelanggaran' => 'Pelanggaran Etik',
            'tingkat' => TingkatPelanggaran::RINGAN->value,
            'dokumen_sumber' => '',
            'pasal' => '',
            'deskripsi' => 'Deskripsi uji.',
            'sanksi_minimal' => '',
            'sanksi_maksimal' => '',
        ])
        ->assertSessionHasErrors([
            'dokumen_sumber',
            'pasal',
            'sanksi_minimal',
            'sanksi_maksimal',
        ]);

    expect(KriteriaPelanggaran::query()->count())->toBe(0);
});

test('AC-30 & BR-07: pembaruan kriteria mengarsipkan versi lama, membuat versi baru, dan menjaga rujukan kasus lama', function () {
    $komdis = User::factory()->komdisPusat()->create();

    $versi1 = KriteriaPelanggaran::query()->create([
        'kode' => 'AKD-10',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::AKADEMIK,
        'nama_pelanggaran' => 'Pemalsuan Tanda Tangan',
        'tingkat' => TingkatPelanggaran::BERAT,
        'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
        'pasal' => 'Pasal 12',
        'deskripsi' => 'Pemalsuan tanda tangan dosen/pejabat.',
        'sanksi_minimal' => 'Skorsing 6 bulan',
        'sanksi_maksimal' => 'Dikeluarkan (DO)',
        'status' => StatusKriteria::AKTIF,
    ]);

    $jurusan = Jurusan::query()->create(['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika']);
    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251511099',
        'nama' => 'Mahasiswa Uji',
    ]);

    $laporanLama = Laporan::query()->create([
        'nomor_laporan' => 'KMD-2026-0099',
        'tahun_akademik' => '2025/2026',
        'nama_pelapor' => 'Pelapor Rahasia',
        'no_hp_pelapor' => '081234567890',
        'status_pelapor' => StatusPelapor::DOSEN,
        'terlapor_id' => $terlapor->id,
        'jurusan_id' => $jurusan->id,
        'kriteria_dugaan_id' => $versi1->id,
        'uraian' => 'Dugaan pemalsuan tanda tangan.',
        'tanggal_kejadian' => '2026-11-10',
        'persetujuan_itikad_baik' => true,
        'status' => StatusKasus::DIAJUKAN,
    ]);

    $this->actingAs($komdis)
        ->put(route('master.kriteria.update', $versi1), [
            'kategori_aturan' => KategoriAturan::AKADEMIK->value,
            'nama_pelanggaran' => 'Pemalsuan Tanda Tangan & Stempel',
            'tingkat' => TingkatPelanggaran::BERAT->value,
            'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
            'pasal' => 'Pasal 12 Ayat (3)',
            'tautan_resmi' => 'https://polban.ac.id/akademik',
            'deskripsi' => 'Pemalsuan tanda tangan atau stempel resmi.',
            'sanksi_minimal' => 'Skorsing 1 tahun',
            'sanksi_maksimal' => 'Dikeluarkan permanen (DO)',
            'sanksi_acuan' => 'Wajib diteruskan ke Direktur',
        ])
        ->assertRedirect(route('master.kriteria.index'))
        ->assertSessionHas('success');

    $versi1->refresh();
    $versi2 = KriteriaPelanggaran::query()
        ->where('kode', 'AKD-10')
        ->where('versi', 2)
        ->firstOrFail();

    expect($versi1->status)->toBe(StatusKriteria::ARSIP)
        ->and($versi2->status)->toBe(StatusKriteria::AKTIF)
        ->and($versi2->parent_id)->toBe($versi1->id)
        ->and(KriteriaPelanggaran::active()->pluck('id')->all())->toBe([$versi2->id])
        ->and($laporanLama->fresh()?->kriteria_dugaan_id)->toBe($versi1->id);

    $this->actingAs($komdis)
        ->put(route('master.kriteria.update', $versi1), [
            'kategori_aturan' => KategoriAturan::AKADEMIK->value,
            'nama_pelanggaran' => 'Coba Edit Arsip',
            'tingkat' => TingkatPelanggaran::BERAT->value,
            'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
            'pasal' => 'Pasal 12',
            'deskripsi' => 'Tidak boleh membuat cabang dari versi arsip.',
            'sanksi_minimal' => 'Skorsing 1 tahun',
            'sanksi_maksimal' => 'DO',
        ])
        ->assertSessionHasErrors('kriteria');

    $this->actingAs($komdis)
        ->patch(route('master.kriteria.archive', $versi2))
        ->assertRedirect(route('master.kriteria.index'));

    expect($versi2->fresh()?->status)->toBe(StatusKriteria::ARSIP);
});
