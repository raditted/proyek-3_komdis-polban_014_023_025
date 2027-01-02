<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    BarElement,
    CategoryScale,
    Chart as ChartJS,
    Legend,
    LinearScale,
    Title,
    Tooltip,
} from 'chart.js';
import { BarChart3, Download, FileSpreadsheet, FileText } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { Bar } from 'vue-chartjs';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import { pdf as detailPdf } from '@/routes/report/kasus';
import { excel, index, pdf } from '@/routes/report/rekap';
import type { BreadcrumbItem, StatusKasus } from '@/types';

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
);

interface RekapRow {
    id: number;
    nomor_laporan: string;
    tahun_akademik: string;
    status: StatusKasus;
    status_label: string;
    tanggal_kejadian: string;
    jurusan_kode: string;
    jurusan_nama: string;
    terlapor_nama: string;
    terlapor_nim: string;
    kriteria_kode: string;
    nama_pelanggaran: string;
    kategori_label: string;
    pasal: string;
    tingkat: string;
    tingkat_label: string;
    luas_dampak_label: string;
    keputusan_sanksi: string;
    nomor_sk: string;
    tanggal_sk: string;
    pelaksanaan_sanksi: string;
}

interface ChartPoint {
    label: string;
    count: number;
}

interface SelectOption {
    value: string;
    label: string;
}

const props = defineProps<{
    rows: RekapRow[];
    totals: {
        total: number;
        ringan: number;
        sedang: number;
        berat: number;
        diputuskan: number;
        selesai: number;
    };
    chartByJurusan: ChartPoint[];
    chartByKategori: ChartPoint[];
    filters: {
        tahun_akademik: string;
        jurusan_id: number | null;
        tingkat: string;
        status: string;
        tanggal_mulai: string;
        tanggal_selesai: string;
    };
    tahunOptions: string[];
    jurusanOptions: Array<{ id: number; kode: string; nama: string }>;
    tingkatOptions: SelectOption[];
    statusOptions: SelectOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Report Rekap', href: index() },
        ] satisfies BreadcrumbItem[],
    },
});

const tahunAkademik = ref(props.filters.tahun_akademik);
const jurusanId = ref(
    props.filters.jurusan_id ? String(props.filters.jurusan_id) : '',
);
const tingkat = ref(props.filters.tingkat);
const status = ref(props.filters.status);
const tanggalMulai = ref(props.filters.tanggal_mulai);
const tanggalSelesai = ref(props.filters.tanggal_selesai);

watch(
    () => props.filters,
    (next) => {
        tahunAkademik.value = next.tahun_akademik;
        jurusanId.value = next.jurusan_id ? String(next.jurusan_id) : '';
        tingkat.value = next.tingkat;
        status.value = next.status;
        tanggalMulai.value = next.tanggal_mulai;
        tanggalSelesai.value = next.tanggal_selesai;
    },
    { deep: true },
);

const draftQuery = computed(() => ({
    tahun_akademik: tahunAkademik.value || undefined,
    jurusan_id: jurusanId.value || undefined,
    tingkat: tingkat.value || undefined,
    status: status.value || undefined,
    tanggal_mulai: tanggalMulai.value || undefined,
    tanggal_selesai: tanggalSelesai.value || undefined,
}));

const appliedQuery = computed(() => ({
    tahun_akademik: props.filters.tahun_akademik || undefined,
    jurusan_id: props.filters.jurusan_id
        ? String(props.filters.jurusan_id)
        : undefined,
    tingkat: props.filters.tingkat || undefined,
    status: props.filters.status || undefined,
    tanggal_mulai: props.filters.tanggal_mulai || undefined,
    tanggal_selesai: props.filters.tanggal_selesai || undefined,
}));

const hasPendingFilterChanges = computed(
    () =>
        tahunAkademik.value !== props.filters.tahun_akademik ||
        jurusanId.value !==
            (props.filters.jurusan_id
                ? String(props.filters.jurusan_id)
                : '') ||
        tingkat.value !== props.filters.tingkat ||
        status.value !== props.filters.status ||
        tanggalMulai.value !== props.filters.tanggal_mulai ||
        tanggalSelesai.value !== props.filters.tanggal_selesai,
);

const pdfExportUrl = computed(() => pdf.url({ query: appliedQuery.value }));
const excelExportUrl = computed(() => excel.url({ query: appliedQuery.value }));

const jurusanChartData = computed(() => ({
    labels: props.chartByJurusan.map((item) => item.label),
    datasets: [
        {
            label: 'Jumlah Kasus',
            backgroundColor: '#0B4EA2',
            borderRadius: 6,
            data: props.chartByJurusan.map((item) => item.count),
        },
    ],
}));

const kategoriChartData = computed(() => ({
    labels: props.chartByKategori.map((item) => item.label),
    datasets: [
        {
            label: 'Jumlah Kasus',
            backgroundColor: '#0F766E',
            borderRadius: 6,
            data: props.chartByKategori.map((item) => item.count),
        },
    ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                precision: 0,
            },
        },
    },
};

function applyFilters(): void {
    router.get(
        index.url({ query: draftQuery.value }),
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function resetFilters(): void {
    tahunAkademik.value = '';
    jurusanId.value = '';
    tingkat.value = '';
    status.value = '';
    tanggalMulai.value = '';
    tanggalSelesai.value = '';
    applyFilters();
}
</script>

<template>
    <Head title="Report Rekap Kasus — Komdis POLBAN" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Report Rekap Kasus
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Rekapitulasi kasus berstatus <strong>Diputuskan</strong> dan
                    <strong>Selesai</strong> beserta ekspor PDF &amp; Excel.
                </p>
            </div>

            <div class="flex flex-col items-start gap-1.5 sm:items-end">
                <div class="flex flex-wrap gap-2">
                    <Button
                        v-if="hasPendingFilterChanges"
                        variant="outline"
                        size="sm"
                        disabled
                    >
                        <Download class="mr-1.5 size-4" />
                        Ekspor PDF
                    </Button>
                    <Button v-else as-child variant="outline" size="sm">
                        <a :href="pdfExportUrl">
                            <Download class="mr-1.5 size-4" />
                            Ekspor PDF
                        </a>
                    </Button>
                    <Button v-if="hasPendingFilterChanges" size="sm" disabled>
                        <FileSpreadsheet class="mr-1.5 size-4" />
                        Ekspor Excel
                    </Button>
                    <Button v-else as-child size="sm">
                        <a :href="excelExportUrl">
                            <FileSpreadsheet class="mr-1.5 size-4" />
                            Ekspor Excel
                        </a>
                    </Button>
                </div>
                <p
                    v-if="hasPendingFilterChanges"
                    class="text-xs text-amber-600 dark:text-amber-400"
                >
                    Klik <strong>Terapkan Filter</strong> dulu agar hasil ekspor
                    sesuai tabel.
                </p>
            </div>
        </div>

        <!-- Ringkasan Angka -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-xl border bg-card p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Total</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ totals.total }}
                </p>
            </div>
            <div class="rounded-xl border bg-card p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Ringan</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ totals.ringan }}
                </p>
            </div>
            <div class="rounded-xl border bg-card p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Sedang</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ totals.sedang }}
                </p>
            </div>
            <div class="rounded-xl border bg-card p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Berat</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ totals.berat }}
                </p>
            </div>
            <div class="rounded-xl border bg-card p-3.5">
                <p class="text-xs font-medium text-muted-foreground">
                    Diputuskan
                </p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ totals.diputuskan }}
                </p>
            </div>
            <div class="rounded-xl border bg-card p-3.5">
                <p class="text-xs font-medium text-muted-foreground">Selesai</p>
                <p class="mt-1 text-2xl font-bold tabular-nums">
                    {{ totals.selesai }}
                </p>
            </div>
        </div>

        <!-- Filter Bar -->
        <Card>
            <CardContent class="pt-6">
                <form
                    class="grid gap-3 md:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="space-y-1 md:col-span-2">
                        <Label for="tahun_akademik" class="text-xs">
                            Tahun Akademik
                        </Label>
                        <select
                            id="tahun_akademik"
                            v-model="tahunAkademik"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                        >
                            <option value="">Semua TA</option>
                            <option
                                v-for="ta in tahunOptions"
                                :key="ta"
                                :value="ta"
                            >
                                {{ ta }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1 md:col-span-2">
                        <Label for="jurusan_id" class="text-xs">Jurusan</Label>
                        <select
                            id="jurusan_id"
                            v-model="jurusanId"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                        >
                            <option value="">Semua Jurusan</option>
                            <option
                                v-for="jur in jurusanOptions"
                                :key="jur.id"
                                :value="String(jur.id)"
                            >
                                {{ jur.kode }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1 md:col-span-2">
                        <Label for="tingkat" class="text-xs">Tingkat</Label>
                        <select
                            id="tingkat"
                            v-model="tingkat"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                        >
                            <option value="">Semua Tingkat</option>
                            <option
                                v-for="opt in tingkatOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1 md:col-span-2">
                        <Label for="status" class="text-xs">Status</Label>
                        <select
                            id="status"
                            v-model="status"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm"
                        >
                            <option value="">Diputuskan &amp; Selesai</option>
                            <option
                                v-for="opt in statusOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1 md:col-span-2">
                        <Label for="tanggal_mulai" class="text-xs">
                            Dari Tanggal
                        </Label>
                        <Input
                            id="tanggal_mulai"
                            v-model="tanggalMulai"
                            type="date"
                        />
                    </div>

                    <div class="space-y-1 md:col-span-2">
                        <Label for="tanggal_selesai" class="text-xs">
                            Sampai Tanggal
                        </Label>
                        <Input
                            id="tanggal_selesai"
                            v-model="tanggalSelesai"
                            type="date"
                        />
                    </div>

                    <div class="flex justify-end gap-2 md:col-span-12">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="resetFilters"
                        >
                            Reset
                        </Button>
                        <Button type="submit" size="sm">Terapkan Filter</Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Grafik Batang -->
        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <BarChart3 class="size-4" />
                        Sebaran Kasus per Jurusan
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="chartByJurusan.length === 0"
                        class="flex h-56 items-center justify-center text-sm text-muted-foreground"
                    >
                        Belum ada data untuk ditampilkan.
                    </div>
                    <div v-else class="h-56">
                        <Bar :data="jurusanChartData" :options="chartOptions" />
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <BarChart3 class="size-4" />
                        Sebaran Kasus per Kategori Aturan
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="chartByKategori.length === 0"
                        class="flex h-56 items-center justify-center text-sm text-muted-foreground"
                    >
                        Belum ada data untuk ditampilkan.
                    </div>
                    <div v-else class="h-56">
                        <Bar
                            :data="kategoriChartData"
                            :options="chartOptions"
                        />
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Tabel Rincian Kasus -->
        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">
                    Rincian Kasus ({{ rows.length }})
                </CardTitle>
            </CardHeader>
            <CardContent>
                <p
                    v-if="rows.length === 0"
                    class="py-8 text-center text-sm text-muted-foreground"
                >
                    Tidak ada kasus Diputuskan atau Selesai pada filter saat
                    ini.
                </p>
                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-left text-sm">
                        <thead class="border-b text-xs text-muted-foreground">
                            <tr>
                                <th class="py-2 pr-3 font-medium">
                                    No. Laporan
                                </th>
                                <th class="py-2 pr-3 font-medium">Status</th>
                                <th class="py-2 pr-3 font-medium">Jurusan</th>
                                <th class="py-2 pr-3 font-medium">Terlapor</th>
                                <th class="py-2 pr-3 font-medium">
                                    Pelanggaran &amp; Tingkat
                                </th>
                                <th class="py-2 pr-3 font-medium">
                                    Sanksi &amp; SK
                                </th>
                                <th class="py-2 text-right font-medium">PDF</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="row in rows" :key="row.id">
                                <td
                                    class="py-3 pr-3 font-mono text-xs font-bold"
                                >
                                    {{ row.nomor_laporan }}
                                    <div
                                        class="font-sans font-normal text-muted-foreground"
                                    >
                                        TA {{ row.tahun_akademik }}
                                    </div>
                                </td>
                                <td class="py-3 pr-3">
                                    <StatusBadge :status="row.status" />
                                </td>
                                <td class="py-3 pr-3">
                                    <Badge variant="outline">
                                        {{ row.jurusan_kode }}
                                    </Badge>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="font-medium">
                                        {{ row.terlapor_nama }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ row.terlapor_nim }}
                                    </div>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="font-medium">
                                        {{ row.kriteria_kode }} —
                                        {{ row.nama_pelanggaran }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ row.tingkat_label }} •
                                        {{ row.pasal }}
                                    </div>
                                </td>
                                <td class="py-3 pr-3">
                                    <div class="text-xs">
                                        {{ row.keputusan_sanksi }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        SK: {{ row.nomor_sk }}
                                    </div>
                                </td>
                                <td class="py-3 text-right">
                                    <Button
                                        as-child
                                        size="sm"
                                        variant="outline"
                                    >
                                        <a :href="detailPdf.url(row.id)">
                                            <FileText class="mr-1.5 size-3.5" />
                                            Detail
                                        </a>
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
