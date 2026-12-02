export type RoleUser = 'komdis_pusat' | 'direktur';

export type StatusPelapor =
    | 'mahasiswa'
    | 'dosen'
    | 'kajur'
    | 'staf'
    | 'lainnya';

export type StatusKasus =
    | 'diajukan'
    | 'ditolak'
    | 'dalam_investigasi'
    | 'menunggu_keputusan'
    | 'diputuskan'
    | 'selesai';

export type TingkatPelanggaran = 'ringan' | 'sedang' | 'berat';

export type LuasDampak =
    | 'organisasi_mahasiswa'
    | 'keluarga_besar_polban'
    | 'polban_dan_negara';

export type KategoriAturan =
    | 'kedisiplinan'
    | 'akademik'
    | 'kode_etik'
    | 'ormawa';

export type StatusKriteria = 'aktif' | 'arsip';

export type JenisAnggotaKomdis = 'pusat' | 'jurusan';

export type JenisBukti = 'surat' | 'foto' | 'dokumen';

export type JenisCatatanInvestigasi =
    | 'wawancara_terlapor'
    | 'wawancara_saksi'
    | 'pembelaan_terlapor'
    | 'pemanggilan_tertulis'
    | 'data_pendukung';

export type StatusKeputusanDirektur = 'disetujui' | 'diubah' | 'ditolak';

export interface Jurusan {
    id: number;
    kode: string;
    nama: string;
    created_at?: string;
    updated_at?: string;
}

export interface AnggotaKomdis {
    id: number;
    user_id: number;
    jurusan_id: number | null;
    jenis: JenisAnggotaKomdis;
    jabatan: string;
    is_penanggung_jawab: boolean;
    jurusan?: Jurusan | null;
    created_at?: string;
    updated_at?: string;
}

export interface Terlapor {
    id: number;
    jurusan_id: number;
    nim: string | null;
    nama: string;
    jurusan?: Jurusan;
    created_at?: string;
    updated_at?: string;
}

export interface KriteriaPelanggaran {
    id: number;
    kode: string;
    versi: number;
    parent_id: number | null;
    kategori_aturan: KategoriAturan;
    nama_pelanggaran: string;
    tingkat: TingkatPelanggaran;
    dokumen_sumber: string;
    pasal: string;
    tautan_resmi: string | null;
    deskripsi: string;
    sanksi_minimal: string;
    sanksi_maksimal: string;
    sanksi_acuan: string | null;
    status: StatusKriteria;
    created_at?: string;
    updated_at?: string;
}

export interface Bukti {
    id: number;
    laporan_id: number;
    jenis_bukti: JenisBukti;
    file_path: string;
    nama_file: string;
    ukuran_byte: number;
    created_at?: string;
    updated_at?: string;
}

export interface CatatanInvestigasi {
    id: number;
    laporan_id: number;
    pencatat_id: number;
    jenis_catatan: JenisCatatanInvestigasi;
    isi_catatan: string;
    dihadiri: boolean | null;
    lampiran_path: string | null;
    dicatat_pada: string;
    created_at?: string;
    updated_at?: string;
}

export interface RekomendasiKeputusan {
    id: number;
    laporan_id: number;
    kriteria_ditetapkan_id: number;
    tingkat_ditetapkan: TingkatPelanggaran;
    luas_dampak: LuasDampak;
    dasar_penetapan: string | null;
    rekomendasi_sanksi: string;
    direktur_id: number | null;
    status_keputusan: StatusKeputusanDirektur | null;
    keputusan_sanksi: string | null;
    catatan_direktur: string | null;
    diputuskan_pada: string | null;
    nomor_sk: string | null;
    tanggal_sk: string | null;
    file_sk_path: string | null;
    pelaksanaan_sanksi: string | null;
    sanksi_terlaksana_pada: string | null;
    created_at?: string;
    updated_at?: string;
}

export interface RiwayatStatus {
    id: number;
    laporan_id: number;
    pelaku_id: number | null;
    status_lama: StatusKasus | null;
    status_baru: StatusKasus;
    catatan: string | null;
    diubah_pada: string;
}

export interface Notifikasi {
    id: number;
    user_id: number;
    laporan_id: number | null;
    judul: string;
    pesan: string;
    dibaca_pada: string | null;
    created_at?: string;
}

export interface Laporan {
    id: number;
    nomor_laporan: string;
    tahun_akademik: string;
    nama_pelapor: string;
    no_hp_pelapor: string;
    email_pelapor: string | null;
    status_pelapor: StatusPelapor;
    terlapor_id: number;
    jurusan_id: number;
    kriteria_dugaan_id: number;
    pj_komdis_id: number | null;
    uraian: string;
    tanggal_kejadian: string;
    penerbit_dokumen: string | null;
    persetujuan_itikad_baik: boolean;
    status: StatusKasus;
    checklist_verifikasi: Record<string, boolean> | null;
    catatan_verifikasi: string | null;
    alasan_penolakan: string | null;
    terlapor?: Terlapor;
    jurusan?: Jurusan;
    kriteria_dugaan?: KriteriaPelanggaran;
    pj_komdis?: AnggotaKomdis | null;
    bukti?: Bukti[];
    catatan_investigasi?: CatatanInvestigasi[];
    rekomendasi_keputusan?: RekomendasiKeputusan | null;
    riwayat_status?: RiwayatStatus[];
    created_at?: string;
    updated_at?: string;
}

export interface SharedNotifications {
    unread_count: number;
}

export interface FlashMessage {
    success?: string | null;
    error?: string | null;
}
