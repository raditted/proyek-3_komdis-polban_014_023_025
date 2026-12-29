<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    Calendar,
    ExternalLink,
    FileText,
    History,
    Lock,
    Mail,
    Phone,
    ShieldCheck,
    User,
    UserCheck,
} from '@lucide/vue';
import { computed } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index as kasusIndex } from '@/routes/kasus';
import { pdf as detailKasusPdf } from '@/routes/report/kasus';
import type {
    BreadcrumbItem,
    Jurusan,
    KriteriaPelanggaran,
    StatusKasus,
    StatusPelapor,
    Terlapor,
} from '@/types';
import InvestigationLogPanel from './partials/InvestigationLogPanel.vue';
import PostDecisionSkPanel from './partials/PostDecisionSkPanel.vue';
import RecommendationPanel from './partials/RecommendationPanel.vue';
import StartInvestigationPanel, {
    type AnggotaKomdisOption,
} from './partials/StartInvestigationPanel.vue';

interface LaporanDetail {
    id: number;
    nomor_laporan: string;
    tahun_akademik: string;
    terlapor_id: number;
    jurusan_id: number;
    kriteria_dugaan_id: number;
    pj_komdis_id: number | null;
    uraian: string;
    tanggal_kejadian: string;
    penerbit_dokumen: string | null;
    persetujuan_itikad_baik: boolean;
    status: StatusKasus;
    status_label: string;
    checklist_verifikasi: Record<string, boolean> | null;
    catatan_verifikasi: string | null;
    alasan_penolakan: string | null;
    terlapor?: Terlapor | null;
    jurusan?: Jurusan | null;
    kriteria_dugaan?: KriteriaPelanggaran | null;
    pj_komdis?: AnggotaKomdisOption | null;
    created_at?: string | null;
    // Khusus role komdis_pusat (BR-04)
    nama_pelapor?: string;
    no_hp_pelapor?: string;
    email_pelapor?: string | null;
    status_pelapor?: StatusPelapor;
    status_pelapor_label?: string;
}

interface BuktiItem {
    id: number;
    jenis_bukti: string;
    jenis_bukti_label: string;
    nama_file: string;
    ukuran_byte: number;
    preview_url: string;
}

interface CatatanItem extends Record<string, unknown> {
    id: number;
    jenis_catatan: string;
    jenis_catatan_label: string;
    isi_catatan: string;
    dihadiri: boolean | null;
    has_lampiran: boolean;
    dicatat_pada: string;
    pencatat_name: string;
}

interface RekomendasiItem extends Record<string, unknown> {
    id: number;
    kriteria_ditetapkan_id: number;
    kriteria_ditetapkan?: KriteriaPelanggaran | null;
    tingkat_ditetapkan: string;
    tingkat_ditetapkan_label: string;
    luas_dampak: string;
    luas_dampak_label: string;
    dasar_penetapan: string | null;
    rekomendasi_sanksi: string;
    direktur_name: string | null;
    status_keputusan: string | null;
    status_keputusan_label: string | null;
    keputusan_sanksi: string | null;
    catatan_direktur: string | null;
    diputuskan_pada: string | null;
    nomor_sk: string | null;
    tanggal_sk: string | null;
    has_file_sk: boolean;
    sk_url: string | null;
    pelaksanaan_sanksi: string | null;
    sanksi_terlaksana_pada: string | null;
}

interface RiwayatItem {
    id: number;
    status_lama: StatusKasus | null;
    status_lama_label: string | null;
    status_baru: StatusKasus;
    status_baru_label: string;
    catatan: string | null;
    pelaku_name: string;
    diubah_pada: string;
}

interface RiwayatPutusanItem extends Record<string, unknown> {
    id: number;
    nomor_laporan: string;
    tahun_akademik: string;
    status: StatusKasus;
}

interface CanPermissions {
    reject: boolean;
    startInvestigation: boolean;
    recordInvestigation: boolean;
    submitRecommendation: boolean;
    decide: boolean;
    close: boolean;
}

const props = defineProps<{
    laporan: LaporanDetail;
    bukti: BuktiItem[];
    catatanInvestigasi: CatatanItem[];
    rekomendasi: RekomendasiItem | null;
    riwayatStatus: RiwayatItem[];
    kriteriaAktif: Array<
        Pick<
            KriteriaPelanggaran,
            | 'id'
            | 'kode'
            | 'nama_pelanggaran'
            | 'tingkat'
            | 'pasal'
            | 'sanksi_minimal'
            | 'sanksi_maksimal'
        >
    >;
    anggotaKomdis: AnggotaKomdisOption[];
    riwayatPutusanTerlapor: RiwayatPutusanItem[];
    can: CanPermissions;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Detail Kasus', href: '#' },
        ] satisfies BreadcrumbItem[],
    },
});

const page = usePage();
const isKomdisPusat = computed(
    () => page.props.auth?.user?.role === 'komdis_pusat',
);
const hasPelaporContact = computed(() =>
    Boolean(props.laporan.nama_pelapor || props.laporan.no_hp_pelapor),
);

function formatDate(dateString: string | null | undefined): string {
    if (!dateString) {
        return '-';
    }

    const parsed = new Date(dateString);

    if (Number.isNaN(parsed.getTime())) {
        return dateString;
    }

    return parsed.toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    });
}

function formatDateTime(dateString: string | null | undefined): string {
    if (!dateString) {
        return '-';
    }

    const parsed = new Date(dateString);

    if (Number.isNaN(parsed.getTime())) {
        return dateString;
    }

    return parsed.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(1)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}
</script>

<template>
    <Head :title="`${laporan.nomor_laporan} — Detail Kasus`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <!-- Header Kasus -->
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start"
        >
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-2xl font-bold tracking-tight">
                        {{ laporan.nomor_laporan }}
                    </h1>
                    <StatusBadge :status="laporan.status" />
                    <Badge v-if="laporan.jurusan" variant="outline">
                        {{ laporan.jurusan.kode }}
                    </Badge>
                    <span class="text-xs text-muted-foreground">
                        TA {{ laporan.tahun_akademik }}
                    </span>
                </div>
                <p class="text-sm text-muted-foreground">
                    {{
                        laporan.kriteria_dugaan?.nama_pelanggaran ??
                        'Dugaan Pelanggaran'
                    }}
                    <span v-if="laporan.kriteria_dugaan?.pasal">
                        • {{ laporan.kriteria_dugaan.pasal }}
                    </span>
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <a :href="detailKasusPdf.url(laporan.id)">
                        <FileText class="mr-1.5 size-4" />
                        Unduh PDF Detail
                    </a>
                </Button>
                <Button
                    v-if="isKomdisPusat"
                    as-child
                    variant="outline"
                    size="sm"
                >
                    <Link :href="kasusIndex()">
                        <ArrowLeft class="mr-1.5 size-4" />
                        Kembali ke Daftar Kasus
                    </Link>
                </Button>
            </div>
        </div>

        <!-- Banner Penolakan (jika Ditolak) -->
        <Alert
            v-if="laporan.status === 'ditolak' && laporan.alasan_penolakan"
            variant="destructive"
        >
            <AlertTriangle class="size-4" />
            <AlertTitle>Kasus Ditolak / Dialihkan</AlertTitle>
            <AlertDescription>
                {{ laporan.alasan_penolakan }}
            </AlertDescription>
        </Alert>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Kolom Kiri (Utama) -->
            <div class="space-y-6 lg:col-span-2">
                <!-- Panel Aksi Modular (Kontrak D07) -->
                <StartInvestigationPanel
                    v-if="can.startInvestigation || can.reject"
                    :laporan="laporan"
                    :anggota-komdis="anggotaKomdis"
                />

                <InvestigationLogPanel
                    v-if="can.recordInvestigation"
                    :laporan="laporan"
                    :catatan-investigasi="catatanInvestigasi"
                />

                <RecommendationPanel
                    v-if="can.submitRecommendation"
                    :laporan="laporan"
                    :catatan-investigasi="catatanInvestigasi"
                    :kriteria-aktif="kriteriaAktif"
                    :rekomendasi="rekomendasi"
                    :riwayat-putusan-terlapor="riwayatPutusanTerlapor"
                />

                <PostDecisionSkPanel
                    v-if="
                        laporan.status === 'diputuskan' ||
                        laporan.status === 'selesai'
                    "
                    :laporan="laporan"
                    :rekomendasi="rekomendasi"
                    :can-close="can.close"
                />

                <!-- Kronologi & Informasi Kasus -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">
                            Informasi Laporan &amp; Kronologi
                        </CardTitle>
                        <CardDescription
                            v-if="laporan.kriteria_dugaan?.dokumen_sumber"
                        >
                            Dasar: {{ laporan.kriteria_dugaan.dokumen_sumber }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4 text-sm">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-lg border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">
                                    Terlapor
                                </p>
                                <p class="mt-0.5 font-semibold">
                                    {{ laporan.terlapor?.nama ?? '-' }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    NIM: {{ laporan.terlapor?.nim ?? '-' }} •
                                    {{ laporan.jurusan?.nama ?? '-' }}
                                </p>
                            </div>
                            <div class="rounded-lg border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">
                                    Tanggal Kejadian
                                </p>
                                <p
                                    class="mt-0.5 flex items-center gap-1.5 font-semibold"
                                >
                                    <Calendar class="size-3.5" />
                                    {{ formatDate(laporan.tanggal_kejadian) }}
                                </p>
                                <p class="text-xs text-muted-foreground">
                                    Penerbit dokumen:
                                    {{ laporan.penerbit_dokumen ?? '-' }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                            >
                                Uraian / Kronologi
                            </p>
                            <p
                                class="mt-1.5 leading-relaxed whitespace-pre-line"
                            >
                                {{ laporan.uraian }}
                            </p>
                        </div>

                        <div
                            v-if="laporan.catatan_verifikasi"
                            class="rounded-lg border bg-muted/20 p-3 text-xs"
                        >
                            <p class="font-semibold text-foreground">
                                Catatan Penapisan Awal
                            </p>
                            <p class="mt-1 text-muted-foreground">
                                {{ laporan.catatan_verifikasi }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Daftar Berkas Bukti (Private Storage) -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <FileText class="size-4" />
                            Berkas Bukti ({{ bukti.length }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <p
                            v-if="bukti.length === 0"
                            class="text-sm text-muted-foreground"
                        >
                            Belum ada berkas bukti yang terlampir.
                        </p>
                        <ul v-else class="divide-y rounded-lg border">
                            <li
                                v-for="item in bukti"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 p-3 text-sm"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ item.nama_file }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.jenis_bukti_label }} •
                                        {{ formatFileSize(item.ukuran_byte) }}
                                    </p>
                                </div>
                                <Button
                                    as-child
                                    size="sm"
                                    variant="outline"
                                    class="shrink-0"
                                >
                                    <a
                                        :href="item.preview_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Buka
                                        <ExternalLink class="ml-1.5 size-3.5" />
                                    </a>
                                </Button>
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- Ringkasan Catatan Investigasi (Read-Only) -->
                <Card v-if="catatanInvestigasi.length > 0">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">
                            Riwayat Catatan Investigasi ({{
                                catatanInvestigasi.length
                            }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div
                            v-for="catatan in catatanInvestigasi"
                            :key="catatan.id"
                            class="rounded-lg border p-3 text-sm"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <Badge variant="secondary">
                                    {{ catatan.jenis_catatan_label }}
                                </Badge>
                                <span class="text-xs text-muted-foreground">
                                    {{ formatDateTime(catatan.dicatat_pada) }}
                                </span>
                            </div>
                            <p class="mt-2 leading-relaxed whitespace-pre-line">
                                {{ catatan.isi_catatan }}
                            </p>
                            <p class="mt-1.5 text-xs text-muted-foreground">
                                Dicatat oleh: {{ catatan.pencatat_name }}
                                <span v-if="catatan.dihadiri !== null">
                                    • Kehadiran:
                                    {{
                                        catatan.dihadiri
                                            ? 'Hadir'
                                            : 'Tidak Hadir'
                                    }}
                                </span>
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Ringkasan Rekomendasi & Keputusan Direktur -->
                <Card v-if="rekomendasi">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">
                            Rekomendasi &amp; Keputusan Sanksi
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-3 text-sm">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-lg border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">
                                    Tingkat Ditetapkan
                                </p>
                                <p class="font-semibold">
                                    {{ rekomendasi.tingkat_ditetapkan_label }}
                                </p>
                            </div>
                            <div class="rounded-lg border bg-muted/30 p-3">
                                <p class="text-xs text-muted-foreground">
                                    Luas Dampak
                                </p>
                                <p class="font-semibold">
                                    {{ rekomendasi.luas_dampak_label }}
                                </p>
                            </div>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Rekomendasi Sanksi Komdis Pusat
                            </p>
                            <p class="mt-0.5">
                                {{ rekomendasi.rekomendasi_sanksi }}
                            </p>
                        </div>

                        <div
                            v-if="rekomendasi.status_keputusan"
                            class="space-y-1.5 rounded-lg border border-primary/20 bg-primary/5 p-3"
                        >
                            <p class="font-semibold">
                                Keputusan Direktur:
                                {{ rekomendasi.status_keputusan_label }}
                            </p>
                            <p v-if="rekomendasi.keputusan_sanksi">
                                {{ rekomendasi.keputusan_sanksi }}
                            </p>
                            <p
                                v-if="rekomendasi.nomor_sk"
                                class="text-xs text-muted-foreground"
                            >
                                No. SK: {{ rekomendasi.nomor_sk }} ({{
                                    formatDate(rekomendasi.tanggal_sk)
                                }})
                            </p>
                            <div v-if="rekomendasi.sk_url" class="pt-1">
                                <Button as-child size="sm" variant="outline">
                                    <a
                                        :href="rekomendasi.sk_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Buka Berkas SK
                                        <ExternalLink class="ml-1.5 size-3.5" />
                                    </a>
                                </Button>
                            </div>
                        </div>

                        <p
                            v-if="rekomendasi.catatan_direktur"
                            class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                        >
                            <strong>Catatan Direktur:</strong>
                            {{ rekomendasi.catatan_direktur }}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <!-- Kolom Kanan (Sidebar Info) -->
            <div class="space-y-6">
                <!-- Identitas Pelapor Rahasia (Hanya Komdis Pusat — BR-04) -->
                <Card
                    v-if="hasPelaporContact"
                    class="border-blue-200 bg-blue-50/40 dark:border-blue-900 dark:bg-blue-950/20"
                >
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-sm">
                            <Lock class="size-4 text-[#0B4EA2]" />
                            Identitas Pelapor (Rahasia)
                        </CardTitle>
                        <CardDescription class="text-xs">
                            Hanya terlihat oleh Komdis Pusat untuk konfirmasi
                            dan tindak lanjut.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div class="flex items-center gap-2">
                            <User class="size-4 text-muted-foreground" />
                            <span class="font-medium">
                                {{ laporan.nama_pelapor }}
                            </span>
                            <Badge variant="outline" class="text-xs">
                                {{ laporan.status_pelapor_label }}
                            </Badge>
                        </div>
                        <div class="flex items-center gap-2">
                            <Phone class="size-4 text-muted-foreground" />
                            <span class="font-mono text-xs">
                                {{ laporan.no_hp_pelapor }}
                            </span>
                        </div>
                        <div
                            v-if="laporan.email_pelapor"
                            class="flex items-center gap-2"
                        >
                            <Mail class="size-4 text-muted-foreground" />
                            <span class="text-xs">
                                {{ laporan.email_pelapor }}
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <!-- PJ Komdis -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-sm">
                            <UserCheck class="size-4" />
                            Penanggung Jawab
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm">
                        <template v-if="laporan.pj_komdis">
                            <p class="font-medium">
                                {{
                                    laporan.pj_komdis.user?.name ??
                                    'Anggota Komdis'
                                }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ laporan.pj_komdis.jabatan }}
                                {{
                                    laporan.pj_komdis.jurusan
                                        ? `(${laporan.pj_komdis.jurusan.kode})`
                                        : '(Pusat)'
                                }}
                            </p>
                        </template>
                        <p v-else class="text-muted-foreground">
                            Belum ditunjuk.
                        </p>
                    </CardContent>
                </Card>

                <!-- Riwayat Status (Timeline) -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-sm">
                            <History class="size-4" />
                            Riwayat Status
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <ol class="relative space-y-4 border-l pl-4 text-xs">
                            <li
                                v-for="item in riwayatStatus"
                                :key="item.id"
                                class="space-y-1"
                            >
                                <span
                                    class="absolute -left-[5px] mt-1 size-2.5 rounded-full bg-primary"
                                />
                                <p class="font-semibold text-foreground">
                                    {{ item.status_baru_label }}
                                </p>
                                <p class="text-muted-foreground">
                                    {{ item.pelaku_name }} •
                                    {{ formatDateTime(item.diubah_pada) }}
                                </p>
                                <p
                                    v-if="item.catatan"
                                    class="text-muted-foreground"
                                >
                                    {{ item.catatan }}
                                </p>
                            </li>
                        </ol>
                    </CardContent>
                </Card>

                <div
                    class="flex items-start gap-2 rounded-lg border bg-muted/20 p-3 text-xs text-muted-foreground"
                >
                    <ShieldCheck class="mt-0.5 size-4 shrink-0" />
                    <p>
                        Berkas bukti dan SK disimpan di penyimpanan privat dan
                        hanya dapat diakses melalui otorisasi peran.
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
