<?php

use App\Enums\KategoriAturan;
use App\Enums\LuasDampak;
use App\Enums\StatusKasus;
use App\Enums\StatusKeputusanDirektur;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\RekomendasiKeputusan;
use App\Models\Terlapor;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('AC-29: beranda publik dan halaman statistik dapat diakses tanpa login meski data putusan masih 0', function () {
    KriteriaPelanggaran::query()->create([
        'kode' => 'KDP-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN->value,
        'nama_pelanggaran' => 'Pemalsuan Tanda Tangan',
        'tingkat' => TingkatPelanggaran::BERAT->value,
        'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa 2012',
        'pasal' => 'Pasal 12',
        'deskripsi' => 'Memalsukan tanda tangan.',
        'sanksi_minimal' => 'Skorsing 6 bulan',
        'sanksi_maksimal' => 'DO',
        'status' => StatusKriteria::AKTIF->value,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Home')
            ->where('hasCountedCases', false)
            ->has('topHighlights', 0)
            ->has('fallbackRegulasi', 1));

    $this->get(route('public.statistik.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/statistik/Index')
            ->where('hasCountedCases', false)
            ->has('highlights', 0));
});

test('AC-26 & BR-01 & BR-04: hanya kasus diputuskan atau selesai yang dihitung dan tidak ada data sensitif yang bocor', function () {
    $direktur = User::factory()->direktur()->create();
    $jurusan = Jurusan::query()->create(['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika']);
    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251511999',
        'nama' => 'Rahasia Terlapor',
    ]);

    $kriteriaA = KriteriaPelanggaran::query()->create([
        'kode' => 'KDP-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN->value,
        'nama_pelanggaran' => 'Pemalsuan Surat Sakit',
        'tingkat' => TingkatPelanggaran::BERAT->value,
        'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa 2012',
        'pasal' => 'Pasal 12 Ayat (1)',
        'deskripsi' => 'Pemalsuan surat.',
        'sanksi_minimal' => 'Skorsing 6 bulan',
        'sanksi_maksimal' => 'DO',
        'status' => StatusKriteria::AKTIF->value,
    ]);

    $kriteriaB = KriteriaPelanggaran::query()->create([
        'kode' => 'ORM-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::ORMAWA->value,
        'nama_pelanggaran' => 'Pelanggaran Kegiatan Ormawa',
        'tingkat' => TingkatPelanggaran::RINGAN->value,
        'dokumen_sumber' => 'Pedoman Ormawa',
        'pasal' => 'Pasal 4',
        'deskripsi' => 'Pelanggaran ormawa.',
        'sanksi_minimal' => 'Pembekuan kegiatan',
        'sanksi_maksimal' => 'Skorsing',
        'status' => StatusKriteria::AKTIF->value,
    ]);

    // 2 kasus countedInRecap (diputuskan & selesai) untuk KDP-01
    foreach ([StatusKasus::DIPUTUSKAN, StatusKasus::SELESAI] as $idx => $status) {
        $laporan = Laporan::query()->create([
            'nomor_laporan' => 'KMD-2026-090'.($idx + 1),
            'tahun_akademik' => '2025/2026',
            'nama_pelapor' => 'Pelapor Sangat Rahasia',
            'no_hp_pelapor' => '081200001111',
            'email_pelapor' => 'rahasia@polban.ac.id',
            'status_pelapor' => StatusPelapor::MAHASISWA->value,
            'terlapor_id' => $terlapor->id,
            'jurusan_id' => $jurusan->id,
            'kriteria_dugaan_id' => $kriteriaA->id,
            'uraian' => 'Kronologi rahasia.',
            'tanggal_kejadian' => now()->subDays(5)->toDateString(),
            'persetujuan_itikad_baik' => true,
            'status' => $status->value,
        ]);

        RekomendasiKeputusan::query()->create([
            'laporan_id' => $laporan->id,
            'kriteria_ditetapkan_id' => $kriteriaA->id,
            'tingkat_ditetapkan' => TingkatPelanggaran::BERAT->value,
            'luas_dampak' => LuasDampak::POLBAN_DAN_NEGARA->value,
            'rekomendasi_sanksi' => 'Skorsing 1 semester',
            'direktur_id' => $direktur->id,
            'status_keputusan' => StatusKeputusanDirektur::DISETUJUI->value,
            'keputusan_sanksi' => 'Skorsing 1 semester',
            'diputuskan_pada' => now(),
        ]);
    }

    // 3 kasus masih DIAJUKAN untuk ORM-01 -> TIDAK boleh masuk rekap!
    for ($i = 0; $i < 3; $i++) {
        Laporan::query()->create([
            'nomor_laporan' => 'KMD-2026-099'.$i,
            'tahun_akademik' => '2025/2026',
            'nama_pelapor' => 'Pelapor Belum Diputus',
            'no_hp_pelapor' => '081299990000',
            'status_pelapor' => StatusPelapor::DOSEN->value,
            'terlapor_id' => $terlapor->id,
            'jurusan_id' => $jurusan->id,
            'kriteria_dugaan_id' => $kriteriaB->id,
            'uraian' => 'Belum diputuskan.',
            'tanggal_kejadian' => now()->subDays(2)->toDateString(),
            'persetujuan_itikad_baik' => true,
            'status' => StatusKasus::DIAJUKAN->value,
        ]);
    }

    $response = $this->get(route('public.statistik.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/statistik/Index')
            ->where('hasCountedCases', true)
            ->has('highlights', 1)
            ->where('highlights.0.kode', 'KDP-01')
            ->where('highlights.0.peringkat', 1)
            ->missing('highlights.0.total_kasus')
            ->missing('highlights.0.nama_pelapor')
            ->missing('highlights.0.no_hp_pelapor')
            ->missing('highlights.0.jurusan'));

    $content = $response->getContent();
    expect($content)->not->toContain('Pelapor Sangat Rahasia')
        ->and($content)->not->toContain('081200001111')
        ->and($content)->not->toContain('Rahasia Terlapor')
        ->and($content)->not->toContain('251511999')
        ->and($content)->not->toContain('KMD-2026-0901');
});

test('AC-33: filter statistik bekerja dan endpoint unduh PDF menghasilkan berkas PDF valid', function () {
    $direktur = User::factory()->direktur()->create();
    $jurusan = Jurusan::query()->create(['kode' => 'JTM', 'nama' => 'Teknik Mesin']);
    $terlapor = Terlapor::query()->create([
        'jurusan_id' => $jurusan->id,
        'nim' => '251211001',
        'nama' => 'Mahasiswa Mesin',
    ]);
    $kriteria = KriteriaPelanggaran::query()->create([
        'kode' => 'AKD-01',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::AKADEMIK->value,
        'nama_pelanggaran' => 'Plagiarisme Tugas Akhir',
        'tingkat' => TingkatPelanggaran::BERAT->value,
        'dokumen_sumber' => 'Peraturan Akademik Polban 2025',
        'pasal' => 'Pasal 34',
        'deskripsi' => 'Plagiarisme karya ilmiah.',
        'sanksi_minimal' => 'Skorsing 1 semester',
        'sanksi_maksimal' => 'DO',
        'status' => StatusKriteria::AKTIF->value,
    ]);

    $laporan = Laporan::query()->create([
        'nomor_laporan' => 'KMD-2026-0950',
        'tahun_akademik' => '2025/2026',
        'nama_pelapor' => 'Dosen Penguji',
        'no_hp_pelapor' => '081233334444',
        'status_pelapor' => StatusPelapor::DOSEN->value,
        'terlapor_id' => $terlapor->id,
        'jurusan_id' => $jurusan->id,
        'kriteria_dugaan_id' => $kriteria->id,
        'uraian' => 'Plagiarisme.',
        'tanggal_kejadian' => now()->subDays(10)->toDateString(),
        'persetujuan_itikad_baik' => true,
        'status' => StatusKasus::SELESAI->value,
    ]);

    RekomendasiKeputusan::query()->create([
        'laporan_id' => $laporan->id,
        'kriteria_ditetapkan_id' => $kriteria->id,
        'tingkat_ditetapkan' => TingkatPelanggaran::BERAT->value,
        'luas_dampak' => LuasDampak::POLBAN_DAN_NEGARA->value,
        'rekomendasi_sanksi' => 'Skorsing 1 semester',
        'direktur_id' => $direktur->id,
        'status_keputusan' => StatusKeputusanDirektur::DISETUJUI->value,
        'keputusan_sanksi' => 'Skorsing 1 semester',
        'diputuskan_pada' => now(),
    ]);

    $this->get(route('public.statistik.index', [
        'tahun_akademik' => '2025/2026',
        'kategori' => KategoriAturan::AKADEMIK->value,
        'tingkat' => TingkatPelanggaran::BERAT->value,
    ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('highlights', 1)
            ->where('highlights.0.kode', 'AKD-01'));

    $pdfResponse = $this->get(route('public.statistik.pdf', [
        'tahun_akademik' => '2025/2026',
        'kategori' => KategoriAturan::AKADEMIK->value,
    ]));

    $pdfResponse->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($pdfResponse->getContent())->toStartWith('%PDF');
});
