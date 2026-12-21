<?php

use App\Enums\JenisBukti;
use App\Enums\KategoriAturan;
use App\Enums\StatusKasus;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\Bukti;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\RiwayatStatus;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

$createKriteriaAktif = static fn (): KriteriaPelanggaran => KriteriaPelanggaran::query()->create([
    'kode' => 'KDP-01',
    'versi' => 1,
    'kategori_aturan' => KategoriAturan::KEDISIPLINAN->value,
    'nama_pelanggaran' => 'Pemalsuan Tanda Tangan atau Surat',
    'tingkat' => TingkatPelanggaran::BERAT->value,
    'dokumen_sumber' => 'Peraturan Kedisiplinan Mahasiswa Polban 2012',
    'pasal' => 'Pasal 12 Ayat (1)',
    'deskripsi' => 'Memalsukan tanda tangan atau dokumen resmi.',
    'sanksi_minimal' => 'Skorsing minimal 6 bulan (huruf e)',
    'sanksi_maksimal' => 'Dikeluarkan permanen / DO (huruf f)',
    'status' => StatusKriteria::AKTIF->value,
]);

test('AC-03: publik tanpa login dapat membuka form lapor dan hanya melihat kriteria aktif', function () use ($createKriteriaAktif) {
    Jurusan::query()->create(['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika']);
    $aktif = $createKriteriaAktif();

    KriteriaPelanggaran::query()->create([
        'kode' => 'KDP-99',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::KEDISIPLINAN->value,
        'nama_pelanggaran' => 'Kriteria Arsip Lama',
        'tingkat' => TingkatPelanggaran::RINGAN->value,
        'dokumen_sumber' => 'Peraturan Lama',
        'pasal' => 'Pasal 1',
        'deskripsi' => 'Sudah diarsipkan.',
        'sanksi_minimal' => 'Teguran',
        'sanksi_maksimal' => 'Peringatan',
        'status' => StatusKriteria::ARSIP->value,
    ]);

    $this->get(route('pelapor.laporan.create'))
        ->assertOk()
        ->assertSessionHas('pelapor_captcha_answer')
        ->assertInertia(fn (Assert $page) => $page
            ->component('pelapor/laporan/Create')
            ->has('jurusanList', 1)
            ->has('kriteriaList', 1)
            ->where('kriteriaList.0.id', $aktif->id)
            ->where('kriteriaList.0.kode', 'KDP-01'));
});

test('AC-03 & AC-06: pelapor publik dapat mengirim laporan dengan bukti privat, notifikasi komdis, dan konfirmasi aman BR-04', function () use ($createKriteriaAktif) {
    Storage::fake('local');

    $jurusan = Jurusan::query()->create(['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika']);
    $kriteria = $createKriteriaAktif();
    $komdis = User::factory()->komdisPusat()->create();
    $direktur = User::factory()->direktur()->create();

    $file = UploadedFile::fake()->create('surat-bukti.pdf', 500, 'application/pdf');

    $response = $this->withSession(['pelapor_captcha_answer' => 9])
        ->post(route('pelapor.laporan.store'), [
            'nama_pelapor' => 'Pelapor Rahasia',
            'no_hp_pelapor' => '081234567890',
            'email_pelapor' => 'pelapor@polban.ac.id',
            'status_pelapor' => StatusPelapor::MAHASISWA->value,
            'terlapor_nama' => 'Terlapor Rahasia',
            'terlapor_nim' => '251511099',
            'jurusan_id' => $jurusan->id,
            'kriteria_dugaan_id' => $kriteria->id,
            'tanggal_kejadian' => now()->subDay()->toDateString(),
            'uraian' => 'Terlapor diduga memalsukan tanda tangan dosen wali pada formulir resmi.',
            'penerbit_dokumen' => 'Klinik Contoh',
            'bukti' => [
                [
                    'jenis_bukti' => JenisBukti::SURAT->value,
                    'file' => $file,
                ],
            ],
            'persetujuan_itikad_baik' => true,
            'captcha_jawaban' => 9,
        ]);

    $response->assertRedirect(route('pelapor.laporan.submitted'));

    $laporan = Laporan::query()->firstOrFail();

    expect($laporan->nomor_laporan)->toMatch('/^KMD-\d{4}-0001$/')
        ->and($laporan->status)->toBe(StatusKasus::DIAJUKAN)
        ->and($laporan->nama_pelapor)->toBe('Pelapor Rahasia')
        ->and($laporan->no_hp_pelapor)->toBe('081234567890');

    $riwayat = RiwayatStatus::query()->where('laporan_id', $laporan->id)->firstOrFail();
    expect($riwayat->pelaku_id)->toBeNull()
        ->and($riwayat->status_baru)->toBe(StatusKasus::DIAJUKAN);

    $bukti = Bukti::query()->where('laporan_id', $laporan->id)->firstOrFail();
    Storage::disk('local')->assertExists($bukti->file_path);

    expect(Notifikasi::query()->where('user_id', $komdis->id)->count())->toBe(1)
        ->and(Notifikasi::query()->where('user_id', $direktur->id)->count())->toBe(0);

    $this->followRedirects($response)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('pelapor/laporan/Submitted')
            ->where('submittedLaporan.nomor_laporan', $laporan->nomor_laporan)
            ->missing('submittedLaporan.nama_pelapor')
            ->missing('submittedLaporan.no_hp_pelapor')
            ->missing('submittedLaporan.email_pelapor')
            ->missing('submittedLaporan.terlapor_nama')
            ->missing('submittedLaporan.terlapor_nim'));

    // AC-06: publik tanpa login tidak bisa mengakses URL bukti privat secara langsung.
    $this->get(route('files.bukti.show', $bukti))
        ->assertRedirect(route('login'));
});

test('AC-04: pengiriman ditolak jika nomor HP kosong, tanpa bukti, captcha salah, atau kriteria arsip', function () {
    $jurusan = Jurusan::query()->create(['kode' => 'JTE', 'nama' => 'Teknik Elektro']);

    $arsip = KriteriaPelanggaran::query()->create([
        'kode' => 'AKD-90',
        'versi' => 1,
        'kategori_aturan' => KategoriAturan::AKADEMIK->value,
        'nama_pelanggaran' => 'Aturan Arsip',
        'tingkat' => TingkatPelanggaran::SEDANG->value,
        'dokumen_sumber' => 'Peraturan Lama',
        'pasal' => 'Pasal 9',
        'deskripsi' => 'Sudah tidak berlaku.',
        'sanksi_minimal' => 'Skorsing',
        'sanksi_maksimal' => 'DO',
        'status' => StatusKriteria::ARSIP->value,
    ]);

    $this->withSession(['pelapor_captcha_answer' => 7])
        ->post(route('pelapor.laporan.store'), [
            'nama_pelapor' => 'Pelapor Uji',
            'no_hp_pelapor' => '',
            'status_pelapor' => StatusPelapor::DOSEN->value,
            'terlapor_nama' => 'Terlapor Uji',
            'jurusan_id' => $jurusan->id,
            'kriteria_dugaan_id' => $arsip->id,
            'tanggal_kejadian' => now()->toDateString(),
            'uraian' => 'Kronologi singkat yang lebih dari dua puluh karakter.',
            'persetujuan_itikad_baik' => false,
            'captcha_jawaban' => 99,
        ])
        ->assertSessionHasErrors([
            'no_hp_pelapor',
            'kriteria_dugaan_id',
            'bukti',
            'persetujuan_itikad_baik',
            'captcha_jawaban',
        ])
        ->assertSessionMissing('pelapor_captcha_answer');

    expect(Laporan::query()->count())->toBe(0);
});

test('AC-04: bukti dengan format tidak diizinkan atau melebihi 10 MB ditolak', function () use ($createKriteriaAktif) {
    Storage::fake('local');

    $jurusan = Jurusan::query()->create(['kode' => 'JTM', 'nama' => 'Teknik Mesin']);
    $kriteria = $createKriteriaAktif();

    $docx = UploadedFile::fake()->create(
        'bukti-word.docx',
        200,
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    );
    $oversizedPdf = UploadedFile::fake()->create('bukti-besar.pdf', 10241, 'application/pdf');

    $this->withSession(['pelapor_captcha_answer' => 5])
        ->post(route('pelapor.laporan.store'), [
            'nama_pelapor' => 'Pelapor Uji',
            'no_hp_pelapor' => '081234567891',
            'status_pelapor' => StatusPelapor::STAF->value,
            'terlapor_nama' => 'Terlapor Uji',
            'jurusan_id' => $jurusan->id,
            'kriteria_dugaan_id' => $kriteria->id,
            'tanggal_kejadian' => now()->toDateString(),
            'uraian' => 'Kronologi lengkap untuk pengujian validasi berkas bukti.',
            'bukti' => [
                ['jenis_bukti' => JenisBukti::DOKUMEN->value, 'file' => $docx],
                ['jenis_bukti' => JenisBukti::SURAT->value, 'file' => $oversizedPdf],
            ],
            'persetujuan_itikad_baik' => true,
            'captcha_jawaban' => 5,
        ])
        ->assertSessionHasErrors([
            'bukti.0.file',
            'bukti.1.file',
        ]);

    expect(Laporan::query()->count())->toBe(0)
        ->and(Bukti::query()->count())->toBe(0);
});

test('anti-spam: endpoint kirim laporan publik dibatasi rate limit throttle', function () {
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        $response = $this->post(route('pelapor.laporan.store'), []);
        expect($response->status())->not->toBe(429);
    }

    $this->post(route('pelapor.laporan.store'), [])
        ->assertTooManyRequests();
});
