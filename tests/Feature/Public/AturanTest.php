<?php

use App\Enums\KategoriAturan;
use App\Enums\StatusKriteria;
use App\Enums\TingkatPelanggaran;
use App\Models\KriteriaPelanggaran;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-29 & AC-30: halaman pusat informasi aturan dapat diakses tanpa login dan hanya menampilkan kriteria aktif', function () {
    $arsip = KriteriaPelanggaran::query()->create([
        'kode' => 'KDP-11',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN,
        'nama_pelanggaran' => 'Versi Lama Diarsipkan',
        'tingkat' => TingkatPelanggaran::BERAT,
        'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa 2012',
        'pasal' => 'Pasal 5',
        'deskripsi' => 'Tidak boleh tampil di halaman publik.',
        'sanksi_minimal' => 'Skorsing 1 semester',
        'sanksi_maksimal' => 'DO',
        'status' => StatusKriteria::ARSIP,
    ]);

    $aktif = KriteriaPelanggaran::query()->create([
        'kode' => 'KDP-11',
        'versi' => 2,
        'parent_id' => $arsip->id,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN,
        'nama_pelanggaran' => 'Pemalsuan Surat Sakit atau Tanda Tangan',
        'tingkat' => TingkatPelanggaran::BERAT,
        'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa 2012',
        'pasal' => 'Pasal 5 dan Pasal 10',
        'tautan_resmi' => 'https://www.polban.ac.id/peraturan-kedisiplinan',
        'deskripsi' => 'Versi aktif terbaru.',
        'sanksi_minimal' => 'Skorsing 6 bulan',
        'sanksi_maksimal' => 'Dikeluarkan (DO)',
        'status' => StatusKriteria::AKTIF,
    ]);

    $this->get(route('public.aturan.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/aturan/Index')
            ->has('peraturanList', 4)
            ->has('kriteria', 1)
            ->where('kriteria.0.id', $aktif->id)
            ->where('kriteria.0.status', StatusKriteria::AKTIF->value)
            ->where('totalAktif', 1));
});

test('AC-33: filter kategori dan pencarian pada halaman aturan berjalan akurat', function () {
    KriteriaPelanggaran::query()->create([
        'kode' => 'AKD-11',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::AKADEMIK,
        'nama_pelanggaran' => 'Kecurangan Ujian Akhir',
        'tingkat' => TingkatPelanggaran::SEDANG,
        'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
        'pasal' => 'Pasal 32',
        'tautan_resmi' => 'https://www.polban.ac.id/peraturan-akademik',
        'deskripsi' => 'Menyontek saat ujian.',
        'sanksi_minimal' => 'Skorsing 1 semester (sanksi e)',
        'sanksi_maksimal' => 'DO (sanksi f)',
        'status' => StatusKriteria::AKTIF,
    ]);

    KriteriaPelanggaran::query()->create([
        'kode' => 'ORM-11',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::ORMAWA,
        'nama_pelanggaran' => 'Kegiatan Ormawa Tanpa Izin',
        'tingkat' => TingkatPelanggaran::RINGAN,
        'dokumen_sumber' => 'Pedoman Perilaku Mahasiswa & Ormawa',
        'pasal' => 'Pasal 23',
        'deskripsi' => 'Mengadakan acara tanpa izin resmi.',
        'sanksi_minimal' => 'Teguran tertulis',
        'sanksi_maksimal' => 'Pembekuan kegiatan',
        'status' => StatusKriteria::AKTIF,
    ]);

    $this->get(route('public.aturan.index', [
        'kategori' => KategoriAturan::AKADEMIK->value,
        'search' => 'ujian',
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/aturan/Index')
            ->has('kriteria', 1)
            ->where('kriteria.0.kode', 'AKD-11'));
});

test('AC-23 & AC-33: unduh PDF ringkasan aturan mengembalikan PDF valid tanpa login dan hanya memuat kriteria aktif', function () {
    KriteriaPelanggaran::query()->create([
        'kode' => 'ETK-OLD',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KODE_ETIK,
        'nama_pelanggaran' => 'Aturan Arsip Rahasia',
        'tingkat' => TingkatPelanggaran::RINGAN,
        'dokumen_sumber' => 'Kode Etik 2023',
        'pasal' => 'Pasal 1',
        'deskripsi' => 'Versi arsip.',
        'sanksi_minimal' => 'Teguran',
        'sanksi_maksimal' => 'Skorsing',
        'status' => StatusKriteria::ARSIP,
    ]);

    KriteriaPelanggaran::query()->create([
        'kode' => 'ETK-NEW',
        'versi' => 2,
        'kategori_aturan' => KategoriAturan::KODE_ETIK,
        'nama_pelanggaran' => 'Perusakan Fasilitas Kampus',
        'tingkat' => TingkatPelanggaran::SEDANG,
        'dokumen_sumber' => 'Peraturan Direktur Kode Etik 2023',
        'pasal' => 'Pasal 10 Ayat 5',
        'tautan_resmi' => 'https://www.polban.ac.id/kode-etik-mahasiswa',
        'deskripsi' => 'Merusak sarana kampus.',
        'sanksi_minimal' => 'Ganti rugi dan teguran tertulis',
        'sanksi_maksimal' => 'Skorsing 1 semester',
        'status' => StatusKriteria::AKTIF,
    ]);

    $response = $this->get(route('public.aturan.pdf'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    $body = (string) $response->getContent();

    expect($body)->toStartWith('%PDF-1.4')
        ->and($body)->toContain('ETK-NEW')
        ->and($body)->toContain('Perusakan Fasilitas Kampus')
        ->and($body)->toContain('Sanksi a, b, c, d')
        ->and($body)->toContain('Sanksi e, f, g, h')
        ->and($body)->not->toContain('ETK-OLD')
        ->and($body)->not->toContain('Aturan Arsip Rahasia');
});
