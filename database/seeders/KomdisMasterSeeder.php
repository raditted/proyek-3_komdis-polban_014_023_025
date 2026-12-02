<?php

namespace Database\Seeders;

use App\Enums\JenisAnggotaKomdis;
use App\Enums\KategoriAturan;
use App\Enums\RoleUser;
use App\Enums\StatusKriteria;
use App\Enums\TingkatPelanggaran;
use App\Models\AnggotaKomdis;
use App\Models\Jurusan;
use App\Models\KriteriaPelanggaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class KomdisMasterSeeder extends Seeder
{
    public function run(): void
    {
        $jurusanList = [
            ['kode' => 'JTS', 'nama' => 'Teknik Sipil'],
            ['kode' => 'JTM', 'nama' => 'Teknik Mesin'],
            ['kode' => 'JTKE', 'nama' => 'Teknik Konversi Energi'],
            ['kode' => 'JTRTU', 'nama' => 'Teknik Refrigerasi dan Tata Udara'],
            ['kode' => 'JTE', 'nama' => 'Teknik Elektro'],
            ['kode' => 'JTKI', 'nama' => 'Teknik Kimia'],
            ['kode' => 'JTK', 'nama' => 'Teknik Komputer dan Informatika'],
            ['kode' => 'JAN', 'nama' => 'Administrasi Niaga'],
            ['kode' => 'JAK', 'nama' => 'Akuntansi'],
            ['kode' => 'JBI', 'nama' => 'Bahasa Inggris'],
        ];

        foreach ($jurusanList as $item) {
            Jurusan::query()->updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama']],
            );
        }

        $jtk = Jurusan::query()->where('kode', 'JTK')->firstOrFail();

        $password = Hash::make('rahasia123');

        $komdisPusatUser = User::query()->updateOrCreate(
            ['email' => 'komdis.pusat@polban.ac.id'],
            [
                'nim_nip' => '198001012010011001',
                'name' => 'Ketua Komdis Pusat',
                'password' => $password,
                'role' => RoleUser::KOMDIS_PUSAT,
                'email_verified_at' => now(),
            ],
        );

        $perwakilanJtkUser = User::query()->updateOrCreate(
            ['email' => 'komdis.jtk@polban.ac.id'],
            [
                'nim_nip' => '198704122015041001',
                'name' => 'Perwakilan Komdis JTK',
                'password' => $password,
                'role' => RoleUser::KOMDIS_PUSAT,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'direktur@polban.ac.id'],
            [
                'nim_nip' => '197503152005011001',
                'name' => 'Direktur Polban',
                'password' => $password,
                'role' => RoleUser::DIREKTUR,
                'email_verified_at' => now(),
            ],
        );

        AnggotaKomdis::query()->updateOrCreate(
            ['user_id' => $komdisPusatUser->id],
            [
                'jurusan_id' => null,
                'jenis' => JenisAnggotaKomdis::PUSAT,
                'jabatan' => 'Ketua Komisi Disiplin',
                'is_penanggung_jawab' => true,
            ],
        );

        AnggotaKomdis::query()->updateOrCreate(
            ['user_id' => $perwakilanJtkUser->id],
            [
                'jurusan_id' => $jtk->id,
                'jenis' => JenisAnggotaKomdis::JURUSAN,
                'jabatan' => 'Perwakilan Jurusan JTK',
                'is_penanggung_jawab' => false,
            ],
        );

        // Contoh soft-versioning BR-07: versi 1 diarsipkan, versi 2 aktif (4 peraturan resmi Polban)
        $kdpV1 = KriteriaPelanggaran::query()->updateOrCreate(
            ['kode' => 'KDP-01', 'versi' => 1],
            [
                'parent_id' => null,
                'kategori_aturan' => KategoriAturan::KEDISIPLINAN,
                'nama_pelanggaran' => 'Pemalsuan Surat Sakit atau Surat Izin',
                'tingkat' => TingkatPelanggaran::BERAT,
                'dokumen_sumber' => 'Peraturan Polban No. 2273/PL1.R/KM/2012 tentang Kedisiplinan Mahasiswa',
                'pasal' => 'Pasal 5 dan Pasal 10',
                'tautan_resmi' => 'https://www.polban.ac.id/peraturan-kedisiplinan',
                'deskripsi' => 'Memalsukan atau mengubah keterangan surat sakit/izin dokter atau instansi.',
                'sanksi_minimal' => 'Skorsing 1 semester',
                'sanksi_maksimal' => 'Penundaan wisuda 6 bulan hingga pemberhentian sebagai mahasiswa',
                'sanksi_acuan' => 'Penahanan SKL/ijazah sementara sesuai keputusan Direktur',
                'status' => StatusKriteria::ARSIP,
            ],
        );

        KriteriaPelanggaran::query()->updateOrCreate(
            ['kode' => 'KDP-01', 'versi' => 2],
            [
                'parent_id' => $kdpV1->id,
                'kategori_aturan' => KategoriAturan::KEDISIPLINAN,
                'nama_pelanggaran' => 'Pemalsuan Surat Sakit, Izin, atau Tanda Tangan',
                'tingkat' => TingkatPelanggaran::BERAT,
                'dokumen_sumber' => 'Peraturan Polban No. 2273/PL1.R/KM/2012 tentang Kedisiplinan Mahasiswa',
                'pasal' => 'Pasal 5, Pasal 10, dan Pasal 12',
                'tautan_resmi' => 'https://www.polban.ac.id/peraturan-kedisiplinan',
                'deskripsi' => 'Memalsukan surat keterangan sakit/izin berobat atau tanda tangan pejabat/dosen/dokter.',
                'sanksi_minimal' => 'Skorsing minimal 6 bulan (1 semester)',
                'sanksi_maksimal' => 'Pemberhentian (DO) permanen atau penundaan wisuda',
                'sanksi_acuan' => 'Ranah Komdis Pusat & Direktur (sanksi e-h); berpotensi sanksi pidana untuk pemalsuan dokumen resmi',
                'status' => StatusKriteria::AKTIF,
            ],
        );

        KriteriaPelanggaran::query()->updateOrCreate(
            ['kode' => 'AKD-01', 'versi' => 1],
            [
                'parent_id' => null,
                'kategori_aturan' => KategoriAturan::AKADEMIK,
                'nama_pelanggaran' => 'Kecurangan Ujian dan Plagiarisme Tugas Akhir',
                'tingkat' => TingkatPelanggaran::SEDANG,
                'dokumen_sumber' => 'Peraturan Direktur Polban Tahun 2025 tentang Peraturan Akademik Polban',
                'pasal' => 'Pasal 14 dan Pasal 32-35',
                'tautan_resmi' => 'https://www.polban.ac.id/peraturan-akademik',
                'deskripsi' => 'Menyontek, bekerja sama tidak sah saat evaluasi, atau menjiplak karya ilmiah.',
                'sanksi_minimal' => 'Skorsing 1 semester (sanksi e) untuk pelanggaran berulang/berat',
                'sanksi_maksimal' => 'Dikeluarkan (DO) atau pembatalan ijazah (sanksi f-g)',
                'sanksi_acuan' => 'Sanksi ringan a-d (peringatan, pengurangan/pembatalan nilai, cabut cum laude) diputuskan Kajur; sanksi e-h oleh Komdis Pusat & Direktur',
                'status' => StatusKriteria::AKTIF,
            ],
        );

        KriteriaPelanggaran::query()->updateOrCreate(
            ['kode' => 'ETK-01', 'versi' => 1],
            [
                'parent_id' => null,
                'kategori_aturan' => KategoriAturan::KODE_ETIK,
                'nama_pelanggaran' => 'Perusakan Fasilitas dan Pelanggaran Etika Kampus',
                'tingkat' => TingkatPelanggaran::SEDANG,
                'dokumen_sumber' => 'Peraturan Direktur Polban Tahun 2023 tentang Kode Etik Mahasiswa & Pedoman Perilaku Mahasiswa',
                'pasal' => 'Pasal 10 ayat 5',
                'tautan_resmi' => 'https://www.polban.ac.id/kode-etik-mahasiswa',
                'deskripsi' => 'Tindakan merusak sarana prasarana kampus atau mengganggu ketertiban sivitas akademika.',
                'sanksi_minimal' => 'Teguran tertulis dan ganti rugi kerusakan',
                'sanksi_maksimal' => 'Skorsing 1 semester hingga pemberhentian',
                'sanksi_acuan' => 'Wajib membuat surat pernyataan tidak mengulangi dan pemulihan fasilitas',
                'status' => StatusKriteria::AKTIF,
            ],
        );

        KriteriaPelanggaran::query()->updateOrCreate(
            ['kode' => 'ORM-01', 'versi' => 1],
            [
                'parent_id' => null,
                'kategori_aturan' => KategoriAturan::ORMAWA,
                'nama_pelanggaran' => 'Pelanggaran Tata Kelola Kegiatan Organisasi Kemahasiswaan',
                'tingkat' => TingkatPelanggaran::RINGAN,
                'dokumen_sumber' => 'Pedoman Perilaku Mahasiswa & Tata Kelola Organisasi Kemahasiswaan Polban',
                'pasal' => 'Pasal 23-26',
                'tautan_resmi' => 'https://www.polban.ac.id/pedoman-perilaku-ormawa',
                'deskripsi' => 'Pelaksanaan kegiatan ormawa tanpa izin resmi atau pelanggaran administrasi kepengurusan.',
                'sanksi_minimal' => 'Teguran tertulis atau pembinaan oleh pembina ormawa',
                'sanksi_maksimal' => 'Pembekuan kegiatan ormawa atau pencabutan beasiswa/jabatan (sanksi h)',
                'sanksi_acuan' => 'Dampak dapat dimulai dari lingkup organisasi mahasiswa hingga sanksi administratif Direktur',
                'status' => StatusKriteria::AKTIF,
            ],
        );
    }
}
