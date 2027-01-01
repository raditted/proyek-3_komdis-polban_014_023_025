<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    ArrowRight,
    BookOpen,
    FileText,
    Lock,
    Scale,
    Send,
    ShieldCheck,
} from '@lucide/vue';
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { dashboard, login } from '@/routes';
import { create as createLaporan } from '@/routes/pelapor/laporan';
import { index as aturanIndex } from '@/routes/public/aturan';
import { index as statistikIndex } from '@/routes/public/statistik';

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

interface RegulationItem {
    kategori: string;
    judul: string;
    tahun: string;
    ringkasan: string;
    highlight_pasal: string;
}

defineProps<{
    topHighlights: HighlightItem[];
    fallbackRegulasi: FallbackRegulasiItem[];
    hasCountedCases: boolean;
    officialRegulations: RegulationItem[];
}>();

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));

function tingkatBadgeClass(tingkat: string): string {
    if (tingkat === 'berat') {
        return 'bg-red-100 text-red-800';
    }

    if (tingkat === 'sedang') {
        return 'bg-amber-100 text-amber-800';
    }

    return 'bg-emerald-100 text-emerald-800';
}
</script>

<template>
    <PublicLayout>
        <Head
            title="Informasi & Pelaporan Komisi Disiplin — Politeknik Negeri Bandung"
        />

        <div class="space-y-10">
            <!-- Hero Informasi Utama -->
            <section
                class="rounded-2xl border border-blue-200 bg-gradient-to-br from-[#0B4EA2] to-[#083B7A] p-6 text-white shadow-sm sm:p-10"
            >
                <div class="max-w-3xl space-y-4">
                    <Badge
                        class="border-white/20 bg-white/15 text-white hover:bg-white/20"
                    >
                        <ShieldCheck class="mr-1.5 size-3.5" />
                        Komisi Disiplin Politeknik Negeri Bandung
                    </Badge>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-4xl">
                        Pusat Informasi Peraturan &amp; Pelaporan Kedisiplinan
                        Mahasiswa
                    </h1>
                    <p
                        class="text-sm leading-relaxed text-blue-100 sm:text-base"
                    >
                        Kenali 4 peraturan resmi Polban, pahami konsekuensi
                        sanksi pelanggaran, dan laporkan dugaan pelanggaran
                        secara aman tanpa perlu login. Identitas serta nomor HP
                        pelapor dijaga kerahasiaannya oleh Komdis Pusat.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <Button
                            as-child
                            size="lg"
                            class="bg-white font-semibold text-[#0B4EA2] hover:bg-blue-50"
                        >
                            <Link :href="createLaporan()">
                                <Send class="mr-2 size-4" />
                                Buat Laporan (Tanpa Login)
                            </Link>
                        </Button>
                        <Button
                            as-child
                            size="lg"
                            variant="outline"
                            class="border-white/40 bg-white/10 text-white hover:bg-white/20 hover:text-white"
                        >
                            <Link :href="aturanIndex()">
                                <BookOpen class="mr-2 size-4" />
                                4 Peraturan &amp; Sanksi
                            </Link>
                        </Button>
                        <Button
                            as-child
                            size="lg"
                            variant="ghost"
                            class="text-blue-100 hover:bg-white/10 hover:text-white"
                        >
                            <Link
                                :href="isAuthenticated ? dashboard() : login()"
                            >
                                <Lock class="mr-2 size-4" />
                                {{
                                    isAuthenticated
                                        ? 'Portal Internal'
                                        : 'Login Komdis / Direktur'
                                }}
                            </Link>
                        </Button>
                    </div>
                </div>
            </section>

            <!-- Highlight Pelanggaran Tersering (Anonim — BR-01 & BR-04) -->
            <section class="space-y-4">
                <div
                    class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end"
                >
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">
                            Highlight Pelanggaran yang Sering Terjadi (Anonim)
                        </h2>
                        <p class="text-sm text-slate-600">
                            {{
                                hasCountedCases
                                    ? 'Peringkat jenis pelanggaran dari putusan resmi Komdis Pusat & Direktur beserta dasar pasal dan sanksinya sebagai pengingat bersama.'
                                    : 'Belum ada putusan resmi tercatat; berikut contoh kriteria pelanggaran berisiko tinggi dari peraturan aktif.'
                            }}
                        </p>
                    </div>
                    <Button as-child variant="outline" size="sm">
                        <Link :href="statistikIndex()">
                            Lihat Detail &amp; Unduh PDF
                            <ArrowRight class="ml-1.5 size-4" />
                        </Link>
                    </Button>
                </div>

                <div
                    v-if="topHighlights.length > 0"
                    class="grid gap-4 md:grid-cols-2 lg:grid-cols-3"
                >
                    <Card
                        v-for="item in topHighlights"
                        :key="item.kode"
                        class="border-slate-200 bg-white"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <Badge
                                    class="bg-[#0B4EA2] font-mono text-white"
                                >
                                    Peringkat #{{ item.peringkat }}
                                </Badge>
                                <Badge :class="tingkatBadgeClass(item.tingkat)">
                                    {{ item.tingkat_label }}
                                </Badge>
                            </div>
                            <CardTitle class="pt-2 text-base text-slate-900">
                                {{ item.nama_pelanggaran }}
                            </CardTitle>
                            <CardDescription class="text-xs">
                                {{ item.dokumen_sumber }} • {{ item.pasal }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-1.5 text-xs text-slate-600">
                            <p>
                                <span class="font-semibold text-slate-800"
                                    >Sanksi Minimal:</span
                                >
                                {{ item.sanksi_minimal }}
                            </p>
                            <p>
                                <span class="font-semibold text-slate-800"
                                    >Sanksi Maksimal:</span
                                >
                                {{ item.sanksi_maksimal }}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div v-else class="grid gap-4 md:grid-cols-2">
                    <Card
                        v-for="item in fallbackRegulasi"
                        :key="item.kode"
                        class="border-slate-200 bg-white"
                    >
                        <CardHeader class="pb-2">
                            <div
                                class="flex items-center justify-between gap-2"
                            >
                                <Badge variant="secondary">
                                    {{ item.kategori_label }}
                                </Badge>
                                <Badge :class="tingkatBadgeClass(item.tingkat)">
                                    {{ item.tingkat_label }}
                                </Badge>
                            </div>
                            <CardTitle class="pt-1 text-base text-slate-900">
                                [{{ item.kode }}] {{ item.nama_pelanggaran }}
                            </CardTitle>
                            <CardDescription class="text-xs">
                                {{ item.dokumen_sumber }} • {{ item.pasal }}
                            </CardDescription>
                        </CardHeader>
                        <CardContent class="space-y-1 text-xs text-slate-600">
                            <p>
                                <strong>Sanksi Min–Maks:</strong>
                                {{ item.sanksi_minimal }} —
                                {{ item.sanksi_maksimal }}
                            </p>
                        </CardContent>
                    </Card>
                </div>
            </section>

            <!-- 4 Peraturan Resmi & Pemisahan Kewenangan -->
            <section class="grid gap-6 lg:grid-cols-3">
                <div class="space-y-4 lg:col-span-2">
                    <div class="flex items-center justify-between">
                        <h2 class="text-xl font-bold text-slate-900">
                            4 Peraturan Resmi Polban
                        </h2>
                        <Link
                            :href="aturanIndex()"
                            class="text-sm font-medium text-[#0B4EA2] hover:underline"
                        >
                            Jelajahi semua pasal →
                        </Link>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <Card
                            v-for="reg in officialRegulations"
                            :key="reg.kategori"
                            class="border-slate-200 bg-white"
                        >
                            <CardHeader class="pb-2">
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <Badge
                                        variant="outline"
                                        class="border-blue-200 text-[#0B4EA2]"
                                    >
                                        {{ reg.tahun }}
                                    </Badge>
                                </div>
                                <CardTitle class="pt-1 text-base">
                                    {{ reg.judul }}
                                </CardTitle>
                            </CardHeader>
                            <CardContent
                                class="space-y-2 text-xs text-slate-600"
                            >
                                <p>{{ reg.ringkasan }}</p>
                                <p class="font-medium text-slate-800">
                                    {{ reg.highlight_pasal }}
                                </p>
                            </CardContent>
                        </Card>
                    </div>
                </div>

                <!-- Pemisahan Kewenangan Sanksi -->
                <Card class="border-amber-200 bg-amber-50/50">
                    <CardHeader>
                        <CardTitle
                            class="flex items-center gap-2 text-base text-slate-900"
                        >
                            <Scale class="size-4 text-amber-700" />
                            Pembagian Kewenangan Sanksi
                        </CardTitle>
                        <CardDescription class="text-xs">
                            Berdasarkan Peraturan Akademik Polban 2025
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4 text-xs text-slate-700">
                        <div
                            class="rounded-lg border border-amber-200 bg-white p-3"
                        >
                            <p class="font-semibold text-slate-900">
                                Sanksi a, b, c, d — Ketua Jurusan (Kajur)
                            </p>
                            <p class="mt-1 text-slate-600">
                                Peringatan lisan/tertulis, pengurangan nilai
                                ujian, pencabutan predikat cum laude, atau nilai
                                0/tidak lulus MK ditangani langsung oleh Kajur.
                            </p>
                        </div>
                        <div
                            class="rounded-lg border border-blue-200 bg-white p-3"
                        >
                            <p class="font-semibold text-[#0B4EA2]">
                                Sanksi e, f, g, h — Komdis Pusat &amp; Direktur
                            </p>
                            <p class="mt-1 text-slate-600">
                                Skorsing, dikeluarkan permanen (DO), pembatalan
                                ijazah, dan pencabutan beasiswa diproses oleh
                                Komdis Pusat hingga keputusan Direktur.
                            </p>
                        </div>
                        <div class="flex items-start gap-2 text-slate-600">
                            <AlertTriangle
                                class="mt-0.5 size-4 shrink-0 text-amber-700"
                            />
                            <p>
                                Seluruh laporan publik ditindaklanjuti secara
                                rahasia melalui nomor HP pelapor yang
                                dicantumkan (BR-04).
                            </p>
                        </div>
                        <Button
                            as-child
                            class="w-full bg-[#0B4EA2] text-white hover:bg-[#094187]"
                        >
                            <Link :href="createLaporan()">
                                <FileText class="mr-2 size-4" />
                                Laporkan Dugaan Pelanggaran
                            </Link>
                        </Button>
                    </CardContent>
                </Card>
            </section>
        </div>
    </PublicLayout>
</template>
