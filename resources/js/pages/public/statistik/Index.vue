<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Download,
    Filter,
    Lock,
    RotateCcw,
    Send,
    ShieldAlert,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { create as createLaporan } from '@/routes/pelapor/laporan';
import {
    index as statistikIndex,
    pdf as statistikPdf,
} from '@/routes/public/statistik';
import type { KategoriAturan, TingkatPelanggaran } from '@/types';

interface HighlightItem {
    peringkat: number;
    kode: string;
    kategori_aturan: string;
    kategori_label: string;
    tingkat: string;
    tingkat_label: string;
    nama_pelanggaran: string;
    dokumen_sumber: string;
    pasal: string;
    sanksi_minimal: string;
    sanksi_maksimal: string;
    tautan_resmi: string | null;
}

interface FallbackRegulasiItem {
    kode: string;
    kategori_label: string;
    tingkat: string;
    tingkat_label: string;
    nama_pelanggaran: string;
    dokumen_sumber: string;
    pasal: string;
    sanksi_minimal: string;
    sanksi_maksimal: string;
}

interface SelectOption<T extends string> {
    value: T;
    label: string;
}

const props = defineProps<{
    highlights: HighlightItem[];
    fallbackRegulasi: FallbackRegulasiItem[];
    hasCountedCases: boolean;
    tahunAkademikOptions: string[];
    filters: {
        tahun_akademik: string;
        kategori: string;
        tingkat: string;
    };
    kategoriOptions: SelectOption<KategoriAturan>[];
    tingkatOptions: SelectOption<TingkatPelanggaran>[];
}>();

const tahunAkademik = ref(props.filters.tahun_akademik);
const kategori = ref(props.filters.kategori);
const tingkat = ref(props.filters.tingkat);

const pdfDownloadUrl = computed(() =>
    statistikPdf.url({
        query: {
            tahun_akademik: tahunAkademik.value || undefined,
            kategori: kategori.value || undefined,
            tingkat: tingkat.value || undefined,
        },
    }),
);

function applyFilters(): void {
    router.get(
        statistikIndex.url({
            query: {
                tahun_akademik: tahunAkademik.value || undefined,
                kategori: kategori.value || undefined,
                tingkat: tingkat.value || undefined,
            },
        }),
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
    kategori.value = '';
    tingkat.value = '';
    applyFilters();
}

function tingkatBadgeClass(level: string): string {
    if (level === 'berat') {
        return 'bg-red-100 text-red-800';
    }

    if (level === 'sedang') {
        return 'bg-amber-100 text-amber-800';
    }

    return 'bg-emerald-100 text-emerald-800';
}
</script>

<template>
    <PublicLayout>
        <Head
            title="Highlight Pelanggaran Tersering (Anonim) — Komdis POLBAN"
        />

        <div class="space-y-6">
            <div
                class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end"
            >
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge class="bg-blue-50 text-[#0B4EA2]">
                            Informasi Publik Anonim (RPT-03)
                        </Badge>
                        <Badge
                            variant="outline"
                            class="border-emerald-200 bg-emerald-50 text-emerald-700"
                        >
                            <Lock class="mr-1 size-3" />
                            Tanpa Identitas &amp; Tanpa Jurusan
                        </Badge>
                    </div>
                    <h1
                        class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                    >
                        Highlight Pelanggaran Tersering
                    </h1>
                    <p class="max-w-2xl text-sm text-slate-600">
                        Daftar peringkat pelanggaran yang paling sering terjadi
                        dari kasus berstatus <em>Diputuskan</em> dan
                        <em>Selesai</em> (BR-01) beserta dasar pasal serta
                        rentang sanksinya sebagai efek jera dan edukasi sivitas
                        Polban.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Button as-child variant="outline">
                        <a :href="pdfDownloadUrl">
                            <Download class="mr-2 size-4" />
                            Unduh PDF (RPT-03)
                        </a>
                    </Button>
                    <Button
                        as-child
                        class="bg-[#0B4EA2] text-white hover:bg-[#094187]"
                    >
                        <Link :href="createLaporan()">
                            <Send class="mr-2 size-4" />
                            Buat Laporan
                        </Link>
                    </Button>
                </div>
            </div>

            <div
                class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-slate-700 sm:text-sm"
            >
                <ShieldAlert class="mt-0.5 size-5 shrink-0 text-[#0B4EA2]" />
                <p>
                    <strong>Prinsip Kerahasiaan (BR-04):</strong> Data publik
                    ini tidak menampilkan identitas pelapor, nomor HP, nama/NIM
                    terlapor, asal jurusan, maupun nomor kasus.
                </p>
            </div>

            <!-- Filter -->
            <Card class="border-slate-200 bg-white">
                <CardHeader class="pb-3">
                    <CardTitle class="flex items-center gap-2 text-base">
                        <Filter class="size-4 text-[#0B4EA2]" />
                        Filter Highlight Pelanggaran
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="grid gap-4 sm:grid-cols-4 sm:items-end">
                        <div class="space-y-1.5">
                            <Label for="filter_tahun">Tahun Akademik</Label>
                            <select
                                id="filter_tahun"
                                v-model="tahunAkademik"
                                class="flex h-9 w-full rounded-md border border-input bg-white px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                @change="applyFilters"
                            >
                                <option value="">Semua Tahun Akademik</option>
                                <option
                                    v-for="ta in tahunAkademikOptions"
                                    :key="ta"
                                    :value="ta"
                                >
                                    {{ ta }}
                                </option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="filter_kategori">Kategori Aturan</Label>
                            <select
                                id="filter_kategori"
                                v-model="kategori"
                                class="flex h-9 w-full rounded-md border border-input bg-white px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                @change="applyFilters"
                            >
                                <option value="">Semua Kategori</option>
                                <option
                                    v-for="opt in kategoriOptions"
                                    :key="opt.value"
                                    :value="opt.value"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="filter_tingkat">Tingkat</Label>
                            <select
                                id="filter_tingkat"
                                v-model="tingkat"
                                class="flex h-9 w-full rounded-md border border-input bg-white px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                @change="applyFilters"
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

                        <div class="flex gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                class="w-full"
                                @click="resetFilters"
                            >
                                <RotateCcw class="mr-1.5 size-4" />
                                Reset Filter
                            </Button>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <!-- Daftar Peringkat Highlight -->
            <div v-if="highlights.length > 0" class="space-y-3">
                <Card
                    v-for="item in highlights"
                    :key="item.kode"
                    class="border-slate-200 bg-white"
                >
                    <CardHeader class="pb-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge class="bg-[#0B4EA2] font-mono text-white">
                                Peringkat #{{ item.peringkat }}
                            </Badge>
                            <Badge variant="secondary">
                                {{ item.kategori_label }}
                            </Badge>
                            <Badge :class="tingkatBadgeClass(item.tingkat)">
                                {{ item.tingkat_label }}
                            </Badge>
                        </div>
                        <CardTitle class="pt-1 text-lg text-slate-900">
                            [{{ item.kode }}] {{ item.nama_pelanggaran }}
                        </CardTitle>
                        <CardDescription>
                            {{ item.dokumen_sumber }} — {{ item.pasal }}
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid gap-3 text-sm sm:grid-cols-2">
                        <div class="rounded-lg border bg-slate-50 p-3">
                            <p class="text-xs font-medium text-slate-500">
                                Sanksi Minimal
                            </p>
                            <p class="mt-0.5 font-medium text-slate-900">
                                {{ item.sanksi_minimal }}
                            </p>
                        </div>
                        <div class="rounded-lg border bg-slate-50 p-3">
                            <p class="text-xs font-medium text-slate-500">
                                Sanksi Maksimal
                            </p>
                            <p class="mt-0.5 font-medium text-slate-900">
                                {{ item.sanksi_maksimal }}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Empty state aman (AC-29) -->
            <Card v-else class="border-dashed border-slate-300 bg-white">
                <CardHeader>
                    <CardTitle class="text-base text-slate-900">
                        {{
                            hasCountedCases
                                ? 'Tidak ada data highlight untuk filter yang dipilih.'
                                : 'Belum ada kasus berstatus Diputuskan atau Selesai.'
                        }}
                    </CardTitle>
                    <CardDescription>
                        {{
                            hasCountedCases
                                ? 'Silakan ubah atau reset filter untuk melihat highlight pelanggaran lainnya.'
                                : 'Berikut contoh kriteria aktif dari 4 peraturan resmi Polban sebagai panduan pencegahan.'
                        }}
                    </CardDescription>
                </CardHeader>
                <CardContent
                    v-if="!hasCountedCases && fallbackRegulasi.length > 0"
                    class="grid gap-3 sm:grid-cols-2"
                >
                    <div
                        v-for="item in fallbackRegulasi"
                        :key="item.kode"
                        class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs"
                    >
                        <p class="font-semibold text-slate-900">
                            [{{ item.kode }}] {{ item.nama_pelanggaran }}
                        </p>
                        <p class="mt-0.5 text-slate-600">
                            {{ item.dokumen_sumber }} • {{ item.pasal }}
                        </p>
                        <p class="mt-1 text-slate-700">
                            <strong>Sanksi:</strong> {{ item.sanksi_minimal }} —
                            {{ item.sanksi_maksimal }}
                        </p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </PublicLayout>
</template>
