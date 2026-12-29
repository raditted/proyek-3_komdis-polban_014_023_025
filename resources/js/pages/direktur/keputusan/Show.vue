<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowLeft,
    CheckCircle2,
    ExternalLink,
    FileText,
    History,
    Scale,
    XCircle,
} from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { decide, index } from '@/routes/direktur/keputusan';
import { pdf as detailKasusPdf } from '@/routes/report/kasus';
import type {
    BreadcrumbItem,
    Jurusan,
    KriteriaPelanggaran,
    StatusKasus,
    StatusKeputusanDirektur,
    Terlapor,
} from '@/types';

interface BuktiItem {
    id: number;
    jenis_bukti_label: string;
    nama_file: string;
    ukuran_byte: number;
    preview_url: string;
}

interface CatatanItem {
    id: number;
    jenis_catatan_label: string;
    isi_catatan: string;
    dihadiri: boolean | null;
    dicatat_pada: string;
    pencatat_name: string;
}

interface RekomendasiItem {
    id: number;
    kriteria_ditetapkan?: KriteriaPelanggaran | null;
    tingkat_ditetapkan_label: string;
    luas_dampak_label: string;
    dasar_penetapan: string | null;
    rekomendasi_sanksi: string;
    status_keputusan: StatusKeputusanDirektur | null;
    status_keputusan_label: string | null;
    keputusan_sanksi: string | null;
    catatan_direktur: string | null;
    diputuskan_pada: string | null;
    direktur_name: string | null;
    nomor_sk: string | null;
    tanggal_sk: string | null;
    sk_url: string | null;
}

interface RiwayatItem {
    id: number;
    status_baru_label: string;
    catatan: string | null;
    pelaku_name: string;
    diubah_pada: string;
}

interface RiwayatPutusanItem {
    id: number;
    nomor_laporan: string;
    tahun_akademik: string;
    status: StatusKasus;
}

const props = defineProps<{
    laporan: {
        id: number;
        nomor_laporan: string;
        tahun_akademik: string;
        status: StatusKasus;
        status_label: string;
        tanggal_kejadian: string;
        penerbit_dokumen: string | null;
        uraian: string;
        terlapor?: Terlapor | null;
        jurusan?: Jurusan | null;
        kriteria_dugaan?: KriteriaPelanggaran | null;
        pj_komdis_name: string | null;
    };
    bukti: BuktiItem[];
    catatanInvestigasi: CatatanItem[];
    rekomendasi: RekomendasiItem | null;
    riwayatStatus: RiwayatItem[];
    riwayatPutusanTerlapor: RiwayatPutusanItem[];
    canDecide: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Tinjau Rekomendasi', href: index() },
            { title: 'Keputusan Kasus', href: '#' },
        ] satisfies BreadcrumbItem[],
    },
});

const todayIso = (() => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
})();

const form = useForm<{
    status_keputusan: StatusKeputusanDirektur;
    keputusan_sanksi: string;
    nomor_sk: string;
    tanggal_sk: string;
    file_sk: File | null;
    catatan_direktur: string;
}>({
    status_keputusan: 'disetujui',
    keputusan_sanksi: props.rekomendasi?.rekomendasi_sanksi ?? '',
    nomor_sk: props.rekomendasi?.nomor_sk ?? '',
    tanggal_sk: props.rekomendasi?.tanggal_sk ?? todayIso,
    file_sk: null,
    catatan_direktur: '',
});

const isRejected = computed(() => form.status_keputusan === 'ditolak');

function setMode(mode: StatusKeputusanDirektur): void {
    form.status_keputusan = mode;
    form.clearErrors();

    if (mode === 'disetujui' && props.rekomendasi?.rekomendasi_sanksi) {
        form.keputusan_sanksi = props.rekomendasi.rekomendasi_sanksi;
    }
}

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement | null;
    form.file_sk = target?.files?.[0] ?? null;
}

function submitDecision(): void {
    form.post(decide.url(props.laporan.id), {
        forceFormData: true,
        preserveScroll: true,
    });
}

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
</script>

<template>
    <Head :title="`${laporan.nomor_laporan} — Keputusan Direktur`" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start"
        >
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-2xl font-bold tracking-tight">
                        {{ laporan.nomor_laporan }}
                    </h1>
                    <StatusBadge :status="laporan.status" />
                    <Badge v-if="laporan.jurusan" variant="outline">
                        {{ laporan.jurusan.kode }}
                    </Badge>
                </div>
                <p class="text-sm text-muted-foreground">
                    Terlapor:
                    <strong class="text-foreground">{{
                        laporan.terlapor?.nama ?? '-'
                    }}</strong>
                    <span v-if="laporan.terlapor?.nim">
                        ({{ laporan.terlapor.nim }})
                    </span>
                    • PJ Komdis: {{ laporan.pj_komdis_name ?? '-' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <Button as-child variant="outline" size="sm">
                    <a :href="detailKasusPdf.url(laporan.id)">
                        <FileText class="mr-1.5 size-4" />
                        Unduh PDF Detail
                    </a>
                </Button>
                <Button as-child variant="outline" size="sm">
                    <Link :href="index()">
                        <ArrowLeft class="mr-1.5 size-4" />
                        Kembali
                    </Link>
                </Button>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <!-- Rekomendasi Komdis Pusat -->
                <Card v-if="rekomendasi" class="border-primary/25">
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <Scale class="size-4 text-primary" />
                            Rekomendasi Komdis Pusat
                        </CardTitle>
                        <CardDescription v-if="rekomendasi.kriteria_ditetapkan">
                            [{{ rekomendasi.kriteria_ditetapkan.kode }}]
                            {{
                                rekomendasi.kriteria_ditetapkan.nama_pelanggaran
                            }}
                            ({{ rekomendasi.kriteria_ditetapkan.pasal }})
                        </CardDescription>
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
                        <div v-if="rekomendasi.dasar_penetapan">
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Dasar Penetapan
                            </p>
                            <p class="mt-0.5 leading-relaxed">
                                {{ rekomendasi.dasar_penetapan }}
                            </p>
                        </div>
                        <div class="rounded-lg border bg-primary/5 p-3">
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Rekomendasi Sanksi Terberat
                            </p>
                            <p class="mt-0.5 font-semibold">
                                {{ rekomendasi.rekomendasi_sanksi }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <!-- Form Keputusan Direktur -->
                <Card v-if="canDecide && rekomendasi">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">
                            Tetapkan Keputusan Akhir Direktur
                        </CardTitle>
                        <CardDescription>
                            Setujui atau ubah rekomendasi untuk menerbitkan
                            putusan (masuk rekap), atau tolak untuk
                            mengembalikan kasus ke tahap investigasi.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-5">
                        <div class="grid gap-2 sm:grid-cols-3">
                            <Button
                                type="button"
                                :variant="
                                    form.status_keputusan === 'disetujui'
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="setMode('disetujui')"
                            >
                                <CheckCircle2 class="mr-1.5 size-4" />
                                Setujui
                            </Button>
                            <Button
                                type="button"
                                :variant="
                                    form.status_keputusan === 'diubah'
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="setMode('diubah')"
                            >
                                <Scale class="mr-1.5 size-4" />
                                Ubah Sanksi
                            </Button>
                            <Button
                                type="button"
                                :variant="
                                    form.status_keputusan === 'ditolak'
                                        ? 'destructive'
                                        : 'outline'
                                "
                                @click="setMode('ditolak')"
                            >
                                <XCircle class="mr-1.5 size-4" />
                                Tolak
                            </Button>
                        </div>

                        <form
                            class="space-y-4"
                            @submit.prevent="submitDecision"
                        >
                            <Alert v-if="isRejected" variant="destructive">
                                <AlertTriangle class="size-4" />
                                <AlertTitle
                                    >Kembalikan ke Investigasi</AlertTitle
                                >
                                <AlertDescription class="text-xs">
                                    Kasus akan dikembalikan ke status
                                    <strong>Dalam Investigasi</strong> dan belum
                                    masuk rekap. Catatan penolakan wajib diisi.
                                </AlertDescription>
                            </Alert>

                            <template v-else>
                                <div class="space-y-1.5">
                                    <Label for="keputusan_sanksi">
                                        Keputusan Sanksi Final
                                    </Label>
                                    <textarea
                                        id="keputusan_sanksi"
                                        v-model="form.keputusan_sanksi"
                                        rows="3"
                                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                        required
                                    />
                                    <InputError
                                        :message="form.errors.keputusan_sanksi"
                                    />
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <Label for="nomor_sk">
                                            Nomor SK Direktur
                                        </Label>
                                        <Input
                                            id="nomor_sk"
                                            v-model="form.nomor_sk"
                                            placeholder="Contoh: SK/DIR/KMD/2026/002"
                                            required
                                        />
                                        <InputError
                                            :message="form.errors.nomor_sk"
                                        />
                                    </div>
                                    <div class="space-y-1.5">
                                        <Label for="tanggal_sk">
                                            Tanggal SK Direktur
                                        </Label>
                                        <Input
                                            id="tanggal_sk"
                                            v-model="form.tanggal_sk"
                                            type="date"
                                            required
                                        />
                                        <InputError
                                            :message="form.errors.tanggal_sk"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-1.5">
                                    <Label for="file_sk">
                                        Unggah Berkas SK (Opsional saat memutus)
                                    </Label>
                                    <input
                                        id="file_sk"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-xs file:font-medium"
                                        @change="onFileChange"
                                    />
                                    <p class="text-xs text-muted-foreground">
                                        Format PDF, JPG, JPEG, atau PNG (maks.
                                        10 MB). Dapat juga diunggah Komdis Pusat
                                        sebelum menutup kasus.
                                    </p>
                                    <InputError
                                        :message="form.errors.file_sk"
                                    />
                                </div>
                            </template>

                            <div class="space-y-1.5">
                                <Label for="catatan_direktur">
                                    Catatan Direktur
                                    {{ isRejected ? '(Wajib)' : '(Opsional)' }}
                                </Label>
                                <textarea
                                    id="catatan_direktur"
                                    v-model="form.catatan_direktur"
                                    rows="3"
                                    class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                    :placeholder="
                                        isRejected
                                            ? 'Jelaskan alasan penolakan dan arahan revisi untuk Komdis Pusat...'
                                            : 'Catatan tambahan bila ada...'
                                    "
                                    :required="isRejected"
                                />
                                <InputError
                                    :message="form.errors.catatan_direktur"
                                />
                            </div>

                            <div class="flex justify-end">
                                <Button
                                    type="submit"
                                    :variant="
                                        isRejected ? 'destructive' : 'default'
                                    "
                                    :disabled="form.processing"
                                >
                                    {{
                                        form.processing
                                            ? 'Menyimpan...'
                                            : isRejected
                                              ? 'Tolak & Kembalikan ke Investigasi'
                                              : 'Simpan Keputusan Direktur'
                                    }}
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <!-- Keputusan yang Sudah Ditetapkan -->
                <Card
                    v-else-if="rekomendasi && rekomendasi.status_keputusan"
                    class="border-emerald-200 dark:border-emerald-900"
                >
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">
                            Keputusan Akhir:
                            {{ rekomendasi.status_keputusan_label }}
                        </CardTitle>
                        <CardDescription>
                            Ditetapkan pada
                            {{ formatDateTime(rekomendasi.diputuskan_pada) }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-2 text-sm">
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
                    </CardContent>
                </Card>

                <!-- Kronologi & Bukti -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <FileText class="size-4" />
                            Kronologi &amp; Berkas Bukti ({{ bukti.length }})
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4 text-sm">
                        <p class="leading-relaxed whitespace-pre-line">
                            {{ laporan.uraian }}
                        </p>
                        <ul
                            v-if="bukti.length > 0"
                            class="divide-y rounded-lg border"
                        >
                            <li
                                v-for="item in bukti"
                                :key="item.id"
                                class="flex items-center justify-between gap-3 p-3"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-medium">
                                        {{ item.nama_file }}
                                    </p>
                                    <p class="text-xs text-muted-foreground">
                                        {{ item.jenis_bukti_label }}
                                    </p>
                                </div>
                                <Button as-child size="sm" variant="outline">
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

                <!-- Catatan Investigasi -->
                <Card v-if="catatanInvestigasi.length > 0">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base">
                            Ringkasan Investigasi ({{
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
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="space-y-6">
                <!-- Riwayat Putusan Terdahulu Terlapor -->
                <Card>
                    <CardHeader class="pb-3">
                        <CardTitle class="text-sm">
                            Riwayat Putusan Terlapor
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="text-xs">
                        <p
                            v-if="riwayatPutusanTerlapor.length === 0"
                            class="text-muted-foreground"
                        >
                            Belum ada putusan terdahulu untuk terlapor ini.
                        </p>
                        <ul v-else class="space-y-2">
                            <li
                                v-for="hist in riwayatPutusanTerlapor"
                                :key="hist.id"
                                class="flex items-center justify-between rounded-md border p-2"
                            >
                                <span class="font-mono font-semibold">
                                    {{ hist.nomor_laporan }}
                                </span>
                                <StatusBadge :status="hist.status" />
                            </li>
                        </ul>
                    </CardContent>
                </Card>

                <!-- Riwayat Status -->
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
            </div>
        </div>
    </div>
</template>
