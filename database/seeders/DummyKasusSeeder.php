<?php

namespace Database\Seeders;

use App\Enums\JenisAnggotaKomdis;
use App\Enums\JenisBukti;
use App\Enums\JenisCatatanInvestigasi;
use App\Enums\LuasDampak;
use App\Enums\StatusKasus;
use App\Enums\StatusKeputusanDirektur;
use App\Enums\StatusKriteria;
use App\Enums\StatusPelapor;
use App\Enums\TingkatPelanggaran;
use App\Models\AnggotaKomdis;
use App\Models\Bukti;
use App\Models\CatatanInvestigasi;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\RekomendasiKeputusan;
use App\Models\Terlapor;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DummyKasusSeeder extends Seeder
{
    public function run(): void
    {
        if (Laporan::query()->exists()) {
            return;
        }

        Storage::disk('local')->put(
            'bukti/dummy-surat-sakit.pdf',
            "%PDF-1.4\n% Dummy file bukti Komdis Polban untuk pengujian lokal\n",
        );
        Storage::disk('local')->put(
            'sk/dummy-sk-direktur.pdf',
            "%PDF-1.4\n% Dummy file SK Direktur Polban untuk pengujian lokal\n",
        );

        $komdisPusatUser = User::query()->where('email', 'komdis.pusat@polban.ac.id')->firstOrFail();
        $direkturUser = User::query()->where('email', 'direktur@polban.ac.id')->firstOrFail();

        $jtk = Jurusan::query()->where('kode', 'JTK')->firstOrFail();
        $jte = Jurusan::query()->where('kode', 'JTE')->firstOrFail();

        $pjPusat = AnggotaKomdis::query()
            ->where('jenis', JenisAnggotaKomdis::PUSAT->value)
            ->firstOrFail();

        $kdpAktif = KriteriaPelanggaran::query()
            ->where('kode', 'KDP-01')
            ->where('status', StatusKriteria::AKTIF->value)
            ->firstOrFail();
        $akdAktif = KriteriaPelanggaran::query()
            ->where('kode', 'AKD-01')
            ->where('status', StatusKriteria::AKTIF->value)
            ->firstOrFail();
        $ormAktif = KriteriaPelanggaran::query()
            ->where('kode', 'ORM-01')
            ->where('status', StatusKriteria::AKTIF->value)
            ->firstOrFail();

        $terlaporJtk1 = Terlapor::query()->firstOrCreate(
            ['nim' => '251511091'],
            ['jurusan_id' => $jtk->id, 'nama' => 'Mahasiswa Terlapor Satu'],
        );
        $terlaporJtk2 = Terlapor::query()->firstOrCreate(
            ['nim' => '251511092'],
            ['jurusan_id' => $jtk->id, 'nama' => 'Mahasiswa Terlapor Dua'],
        );
        $terlaporJte1 = Terlapor::query()->firstOrCreate(
            ['nim' => '251311088'],
            ['jurusan_id' => $jte->id, 'nama' => 'Mahasiswa Terlapor Tiga'],
        );

        // 1. DIAJUKAN (JTK — siap diuji penapisan/tolak atau mulai investigasi di DEV-06)
        $l1 = $this->createBaseLaporan(
            nomor: 'KMD-2026-0001',
            namaPelapor: 'Andi Pratama',
            noHpPelapor: '081234567801',
            emailPelapor: 'andi.pratama@polban.ac.id',
            statusPelapor: StatusPelapor::MAHASISWA,
            terlapor: $terlaporJtk1,
            jurusan: $jtk,
            kriteria: $kdpAktif,
            uraian: 'Surat izin sakit tidak memiliki nomor registrasi klinik penerbit dan tanda tangan meragukan.',
        );

        // 2. DITOLAK (JTE — contoh kasus sanksi a-d dialihkan ke Kajur oleh Komdis Pusat)
        $l2 = $this->createBaseLaporan(
            nomor: 'KMD-2026-0002',
            namaPelapor: 'Budi Santoso, M.T.',
            noHpPelapor: '081234567802',
            emailPelapor: null,
            statusPelapor: StatusPelapor::DOSEN,
            terlapor: $terlaporJte1,
            jurusan: $jte,
            kriteria: $ormAktif,
            uraian: 'Dugaan keterlambatan pengumpulan tugas besar dan miskomunikasi jadwal kegiatan.',
        );
        $l2->alasan_penolakan = 'Masuk kategori sanksi ringan (a-d); dialihkan ke Ketua Jurusan JTE untuk diselesaikan di luar sistem.';
        $l2->save();
        $l2->transitionTo(StatusKasus::DITOLAK, $komdisPusatUser, $l2->alasan_penolakan);

        // 3. DALAM INVESTIGASI (JTK — siap uji DEV-07 & DEV-08)
        $l3 = $this->createBaseLaporan(
            nomor: 'KMD-2026-0003',
            namaPelapor: 'Dr. Siti Aminah',
            noHpPelapor: '081234567803',
            emailPelapor: 'siti.aminah@polban.ac.id',
            statusPelapor: StatusPelapor::KAJUR,
            terlapor: $terlaporJtk2,
            jurusan: $jtk,
            kriteria: $akdAktif,
            uraian: 'Dugaan kecurangan terstruktur saat ujian tengah semester berbasis komputer.',
        );
        $l3->pj_komdis_id = $pjPusat->id;
        $l3->save();
        $l3->transitionTo(StatusKasus::DALAM_INVESTIGASI, $komdisPusatUser, 'Investigasi dimulai oleh Ketua Komdis Pusat.');
        CatatanInvestigasi::create([
            'laporan_id' => $l3->id,
            'pencatat_id' => $komdisPusatUser->id,
            'jenis_catatan' => JenisCatatanInvestigasi::WAWANCARA_TERLAPOR,
            'isi_catatan' => 'Terlapor mengakui membuka catatan digital di perangkat lain saat ujian.',
            'dihadiri' => true,
            'dicatat_pada' => now()->subDays(2),
        ]);
        CatatanInvestigasi::create([
            'laporan_id' => $l3->id,
            'pencatat_id' => $komdisPusatUser->id,
            'jenis_catatan' => JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR,
            'isi_catatan' => 'Terlapor menyampaikan permohonan keringanan dan berjanji tidak mengulangi.',
            'dihadiri' => true,
            'dicatat_pada' => now()->subDay(),
        ]);

        // 4. MENUNGGU KEPUTUSAN (JTK — siap uji DEV-09 Direktur)
        $l4 = $this->createBaseLaporan(
            nomor: 'KMD-2026-0004',
            namaPelapor: 'Rina Kartika',
            noHpPelapor: '081234567804',
            emailPelapor: 'rina.kartika@polban.ac.id',
            statusPelapor: StatusPelapor::STAF,
            terlapor: $terlaporJtk1,
            jurusan: $jtk,
            kriteria: $kdpAktif,
            uraian: 'Pemalsuan surat izin sakit dan tanda tangan dokter klinik dengan mengubah tanggal berlaku surat.',
        );
        $l4->pj_komdis_id = $pjPusat->id;
        $l4->save();
        $l4->transitionTo(StatusKasus::DALAM_INVESTIGASI, $komdisPusatUser, 'Investigasi dimulai.');
        CatatanInvestigasi::create([
            'laporan_id' => $l4->id,
            'pencatat_id' => $komdisPusatUser->id,
            'jenis_catatan' => JenisCatatanInvestigasi::WAWANCARA_TERLAPOR,
            'isi_catatan' => 'Hasil klarifikasi menunjukkan tanggal dan tanda tangan pada surat diubah manual.',
            'dicatat_pada' => now()->subDays(4),
        ]);
        CatatanInvestigasi::create([
            'laporan_id' => $l4->id,
            'pencatat_id' => $komdisPusatUser->id,
            'jenis_catatan' => JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR,
            'isi_catatan' => 'Terlapor menyampaikan pembelaan tertulis kepada tim pemeriksa Komdis Pusat.',
            'dicatat_pada' => now()->subDays(3),
        ]);
        RekomendasiKeputusan::create([
            'laporan_id' => $l4->id,
            'kriteria_ditetapkan_id' => $kdpAktif->id,
            'tingkat_ditetapkan' => TingkatPelanggaran::BERAT,
            'luas_dampak' => LuasDampak::POLBAN_DAN_NEGARA,
            'dasar_penetapan' => 'Melanggar Peraturan Kedisiplinan Pasal 5, 10, & 12 dengan bukti terverifikasi.',
            'rekomendasi_sanksi' => 'Skorsing 1 semester (6 bulan) dan penundaan pengajuan wisuda.',
        ]);
        $l4->transitionTo(StatusKasus::MENUNGGU_KEPUTUSAN, $komdisPusatUser, 'Rekomendasi dikirim ke Direktur.');

        // 5. DIPUTUSKAN (JTE — siap uji DEV-10 & AC-20 tanpa file SK terunggah)
        $l5 = $this->createBaseLaporan(
            nomor: 'KMD-2026-0005',
            namaPelapor: 'Dedi Kurniawan',
            noHpPelapor: '081234567805',
            emailPelapor: null,
            statusPelapor: StatusPelapor::DOSEN,
            terlapor: $terlaporJte1,
            jurusan: $jte,
            kriteria: $akdAktif,
            uraian: 'Plagiarisme berat pada laporan tugas akhir dan manipulasi data hasil uji.',
        );
        $l5->pj_komdis_id = $pjPusat->id;
        $l5->save();
        $l5->transitionTo(StatusKasus::DALAM_INVESTIGASI, $komdisPusatUser, 'Investigasi dimulai.');
        CatatanInvestigasi::create([
            'laporan_id' => $l5->id,
            'pencatat_id' => $komdisPusatUser->id,
            'jenis_catatan' => JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR,
            'isi_catatan' => 'Terlapor mengakui menyalin laporan tanpa sitasi.',
            'dicatat_pada' => now()->subDays(5),
        ]);
        RekomendasiKeputusan::create([
            'laporan_id' => $l5->id,
            'kriteria_ditetapkan_id' => $akdAktif->id,
            'tingkat_ditetapkan' => TingkatPelanggaran::SEDANG,
            'luas_dampak' => LuasDampak::KELUARGA_BESAR_POLBAN,
            'dasar_penetapan' => 'Sesuai Peraturan Akademik 2025 Pasal 32.',
            'rekomendasi_sanksi' => 'Skorsing 1 semester (sanksi e).',
            'direktur_id' => $direkturUser->id,
            'status_keputusan' => StatusKeputusanDirektur::DISETUJUI,
            'keputusan_sanksi' => 'Skorsing 1 semester dan pembatalan mata kuliah terkait.',
            'diputuskan_pada' => now()->subDay(),
            'nomor_sk' => 'SK/DIR/KMD/2026/001',
            'tanggal_sk' => now()->subDay()->toDateString(),
            'file_sk_path' => null,
            'pelaksanaan_sanksi' => null,
        ]);
        $l5->transitionTo(StatusKasus::MENUNGGU_KEPUTUSAN, $komdisPusatUser, 'Rekomendasi dikirim ke Direktur.');
        $l5->transitionTo(StatusKasus::DIPUTUSKAN, $direkturUser, 'Direktur menyetujui sanksi.');

        // 6. SELESAI (JTK — sudah terhitung penuh di rekap BR-01 untuk DEV-12 & DEV-13)
        $l6 = $this->createBaseLaporan(
            nomor: 'KMD-2026-0006',
            namaPelapor: 'Nadia Putri',
            noHpPelapor: '081234567806',
            emailPelapor: 'nadia.putri@polban.ac.id',
            statusPelapor: StatusPelapor::MAHASISWA,
            terlapor: $terlaporJtk2,
            jurusan: $jtk,
            kriteria: $kdpAktif,
            uraian: 'Pemalsuan tanda tangan dosen pembimbing pada berkas persetujuan seminar.',
        );
        $l6->pj_komdis_id = $pjPusat->id;
        $l6->save();
        $l6->transitionTo(StatusKasus::DALAM_INVESTIGASI, $komdisPusatUser, 'Investigasi dimulai.');
        CatatanInvestigasi::create([
            'laporan_id' => $l6->id,
            'pencatat_id' => $komdisPusatUser->id,
            'jenis_catatan' => JenisCatatanInvestigasi::PEMBELAAN_TERLAPOR,
            'isi_catatan' => 'Terlapor mengakui memalsukan tanda tangan dan meminta maaf.',
            'dicatat_pada' => now()->subDays(8),
        ]);
        RekomendasiKeputusan::create([
            'laporan_id' => $l6->id,
            'kriteria_ditetapkan_id' => $kdpAktif->id,
            'tingkat_ditetapkan' => TingkatPelanggaran::BERAT,
            'luas_dampak' => LuasDampak::KELUARGA_BESAR_POLBAN,
            'dasar_penetapan' => 'Sesuai Peraturan Kedisiplinan 2012 Pasal 5 & 12.',
            'rekomendasi_sanksi' => 'Skorsing minimal 6 bulan (1 semester).',
            'direktur_id' => $direkturUser->id,
            'status_keputusan' => StatusKeputusanDirektur::DISETUJUI,
            'keputusan_sanksi' => 'Skorsing 1 semester terhitung semester genap.',
            'diputuskan_pada' => now()->subDays(4),
            'nomor_sk' => 'SK/DIR/KMD/2026/000',
            'tanggal_sk' => now()->subDays(4)->toDateString(),
            'file_sk_path' => 'sk/dummy-sk-direktur.pdf',
            'pelaksanaan_sanksi' => 'SK Direktur telah diserahkan ke terlapor, orang tua, dan jurusan JTK.',
            'sanksi_terlaksana_pada' => now()->subDays(2),
        ]);
        $l6->transitionTo(StatusKasus::MENUNGGU_KEPUTUSAN, $komdisPusatUser, 'Rekomendasi dikirim ke Direktur.');
        $l6->transitionTo(StatusKasus::DIPUTUSKAN, $direkturUser, 'Direktur menetapkan sanksi skorsing 1 semester.');
        $l6->transitionTo(StatusKasus::SELESAI, $komdisPusatUser, 'SK terunggah, sanksi terlaksana, kasus ditutup.');

        Notifikasi::create([
            'user_id' => $komdisPusatUser->id,
            'laporan_id' => $l1->id,
            'judul' => 'Laporan Masuk KMD-2026-0001',
            'pesan' => 'Laporan dugaan baru telah diterima dari pelapor publik dan menunggu penapisan Komdis Pusat.',
        ]);

        Notifikasi::create([
            'user_id' => $direkturUser->id,
            'laporan_id' => $l4->id,
            'judul' => 'Rekomendasi Kasus KMD-2026-0004',
            'pesan' => 'Komdis Pusat telah mengirim rekomendasi sanksi dan menunggu keputusan Direktur.',
        ]);
    }

    private function createBaseLaporan(
        string $nomor,
        string $namaPelapor,
        string $noHpPelapor,
        ?string $emailPelapor,
        StatusPelapor $statusPelapor,
        Terlapor $terlapor,
        Jurusan $jurusan,
        KriteriaPelanggaran $kriteria,
        string $uraian,
    ): Laporan {
        $laporan = Laporan::create([
            'nomor_laporan' => $nomor,
            'tahun_akademik' => '2025/2026',
            'nama_pelapor' => $namaPelapor,
            'no_hp_pelapor' => $noHpPelapor,
            'email_pelapor' => $emailPelapor,
            'status_pelapor' => $statusPelapor,
            'terlapor_id' => $terlapor->id,
            'jurusan_id' => $jurusan->id,
            'kriteria_dugaan_id' => $kriteria->id,
            'uraian' => $uraian,
            'tanggal_kejadian' => now()->subDays(10)->toDateString(),
            'penerbit_dokumen' => 'Klinik Pratama Polban',
            'persetujuan_itikad_baik' => true,
            'status' => StatusKasus::DIAJUKAN,
        ]);

        Bukti::create([
            'laporan_id' => $laporan->id,
            'jenis_bukti' => JenisBukti::SURAT,
            'file_path' => 'bukti/dummy-surat-sakit.pdf',
            'nama_file' => 'dummy-surat-sakit.pdf',
            'ukuran_byte' => 1024,
        ]);

        return $laporan;
    }
}
