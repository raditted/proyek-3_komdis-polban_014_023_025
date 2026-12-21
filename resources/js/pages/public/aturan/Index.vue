<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    AlertCircle,
    BookOpen,
    Download,
    ExternalLink,
    FilePlus,
    Scale,
    Search,
    ShieldCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type {
    KategoriAturan,
    KriteriaPelanggaran,
    TingkatPelanggaran,
} from '@/types';

interface SelectOption<T extends string = string> {
    value: T;
    label: string;
}

interface OfficialRegulation {
    kategori: KategoriAturan;
    judul: string;
    tahun: string;
    status: string;
    ringkasan: string;
    highlight_pasal: string;
    tautan_resmi: string;
}

const props = defineProps<{
    kriteria: KriteriaPelanggaran[];
    totalAktif: number;
    peraturanList: OfficialRegulation[];
    filters: {
        kategori: string;
        tingkat: string;
        search: string;
    };
    kategoriOptions: SelectOption<KategoriAturan>[];
    tingkatOptions: SelectOption<TingkatPelanggaran>[];
}>();

const search = ref(props.filters.search);
const kategori = ref(props.filters.kategori);
const tingkat = ref(props.filters.tingkat);

const kategoriLabelMap = computed<Record<string, string>>(() =>
    Object.fromEntries(
        props.kategoriOptions.map((opt) => [opt.value, opt.label]),
    ),
);

const tingkatLabelMap = computed<Record<string, string>>(() =>
    Object.fromEntries(
        props.tingkatOptions.map((opt) => [opt.value, opt.label]),
    ),
);

const pdfDownloadUrl = computed(() => {
    const params = new URLSearchParams();

    if (kategori.value) {
        params.set('kategori', kategori.value);
    }

    if (tingkat.value) {
        params.set('tingkat', tingkat.value);
    }

    const query = params.toString();

    return query ? `/aturan/unduh-pdf?${query}` : '/aturan/unduh-pdf';
});

function applyFilters(): void {
    router.get(
        '/aturan',
        {
            search: search.value || undefined,
            kategori: kategori.value || undefined,
            tingkat: tingkat.value || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

function selectKategori(nextKategori: KategoriAturan): void {
    kategori.value = kategori.value === nextKategori ? '' : nextKategori;
    applyFilters();
}

function resetFilters(): void {
    search.value = '';
    kategori.value = '';
    tingkat.value = '';
    applyFilters();
}

function tingkatBadgeClasses(value: TingkatPelanggaran): string {
    switch (value) {
        case 'berat':
            return 'border-rose-200 bg-rose-50 text-rose-700';
        case 'sedang':
            return 'border-amber-200 bg-amber-50 text-amber-800';
        default:
            return 'border-sky-200 bg-sky-50 text-sky-800';
    }
}
</script>

<template>
    <Head title="Pusat Informasi 4 Peraturan & Sanksi — Komdis POLBAN" />

    <div class="space-y-8">
        <!-- Hero -->
        <section
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8"
        >
            <div
                class="flex flex-col justify-between gap-6 lg:flex-row lg:items-center"
            >
                <div class="max-w-2xl space-y-3">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-[#0B4EA2]"
                    >
                        <BookOpen class="size-3.5" />
                        Akses Publik Tanpa Login &bull;
                        {{ totalAktif }} Kriteria Aktif
                    </span>
                    <h1
                        class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                    >
                        Pusat Informasi 4 Peraturan Resmi &amp; Highlight Pasal
                        Bersanksi
                    </h1>
                    <p class="text-sm leading-relaxed text-slate-600">
                        Ringkasan peraturan resmi Politeknik Negeri Bandung yang
                        berlaku saat ini (hanya versi <strong>aktif</strong>
                        sesuai BR-07), lengkap dengan dasar pasal, rentang
                        sanksi minimal hingga maksimal, serta tautan dokumen
                        resmi.
                    </p>
                </div>

                <div class="flex shrink-0 flex-wrap gap-3">
                    <Button
                        as-child
                        variant="outline"
                        class="border-[#0B4EA2] bg-white text-[#0B4EA2] hover:bg-blue-50"
                    >
                        <a :href="pdfDownloadUrl">
                            <Download class="mr-2 size-4" />
                            Unduh Ringkasan (PDF)
                        </a>
                    </Button>
                    <Button
                        as-child
                        class="bg-[#0B4EA2] text-white hover:bg-[#094187]"
                    >
                        <Link href="/lapor">
                            <FilePlus class="mr-2 size-4" />
                            Buat Laporan
                        </Link>
                    </Button>
                </div>
            </div>
        </section>

        <!-- Pemisahan Kewenangan Sanksi (Peraturan Akademik 2025) -->
        <section class="grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-5">
                <div class="flex items-center gap-2 text-amber-900">
                    <Scale class="size-5 shrink-0" />
                    <h2 class="text-sm font-bold">
                        Sanksi Huruf a, b, c, d — Ranah Ketua Jurusan (Kajur)
                    </h2>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-amber-900/90">
                    Peringatan lisan atau tertulis, pengurangan nilai ujian,
                    pencabutan predikat <em>cum laude</em>, serta nilai 0/tidak
                    lulus ujian atau mata kuliah diputuskan langsung oleh
                    <strong>Ketua Jurusan</strong> di luar sistem Komdis Pusat.
                </p>
            </div>

            <div class="rounded-xl border border-blue-200 bg-blue-50/70 p-5">
                <div class="flex items-center gap-2 text-[#0B4EA2]">
                    <ShieldCheck class="size-5 shrink-0" />
                    <h2 class="text-sm font-bold">
                        Sanksi Huruf e, f, g, h — Komdis Pusat &amp; Direktur
                    </h2>
                </div>
                <p class="mt-2 text-xs leading-relaxed text-slate-700">
                    Skorsing, dikeluarkan (DO) permanen, pembatalan ijazah, dan
                    pencabutan beasiswa diproses melalui investigasi &amp;
                    rekomendasi <strong>Komdis Pusat</strong>, lalu ditetapkan
                    melalui SK <strong>Direktur Polban</strong>.
                </p>
            </div>
        </section>

        <!-- 4 Peraturan Resmi Polban -->
        <section class="space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">
                    4 Peraturan Resmi Terbaru Polban
                </h2>
                <p class="mt-0.5 text-xs text-slate-600">
                    Klik salah satu kartu peraturan untuk memfilter daftar
                    kriteria &amp; pasal bersanksi di bawah.
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="reg in peraturanList"
                    :key="reg.kategori"
                    :class="[
                        'flex flex-col justify-between rounded-xl border bg-white p-5 shadow-xs transition',
                        kategori === reg.kategori
                            ? 'border-[#0B4EA2] ring-1 ring-[#0B4EA2]'
                            : 'border-slate-200 hover:border-slate-300',
                    ]"
                >
                    <div class="space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <Badge
                                variant="outline"
                                class="border-blue-200 bg-blue-50 text-[#0B4EA2]"
                            >
                                {{ reg.tahun }}
                            </Badge>
                            <Badge
                                variant="outline"
                                class="border-slate-200 bg-slate-50 text-slate-700"
                            >
                                {{ reg.status }}
                            </Badge>
                        </div>
                        <h3 class="text-base font-semibold text-slate-900">
                            {{ reg.judul }}
                        </h3>
                        <p class="text-xs leading-relaxed text-slate-600">
                            {{ reg.ringkasan }}
                        </p>
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-700"
                        >
                            <strong class="text-slate-900"
                                >Highlight Pasal Bersanksi:</strong
                            >
                            {{ reg.highlight_pasal }}
                        </div>
                    </div>

                    <div
                        class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3"
                    >
                        <a
                            :href="reg.tautan_resmi"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-1 text-xs font-medium text-[#0B4EA2] hover:underline"
                        >
                            Dokumen Resmi Polban
                            <ExternalLink class="size-3.5" />
                        </a>
                        <button
                            type="button"
                            class="text-xs font-semibold text-slate-700 hover:text-[#0B4EA2]"
                            @click="selectKategori(reg.kategori)"
                        >
                            {{
                                kategori === reg.kategori
                                    ? 'Tampilkan Semua'
                                    : 'Lihat Kriteria →'
                            }}
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <!-- Daftar Highlight Kriteria & Pasal Bersanksi (Aktif) -->
        <section class="space-y-4">
            <div
                class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs"
            >
                <form
                    class="grid gap-3 md:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative md:col-span-5">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-slate-400"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari jenis pelanggaran, pasal, atau dokumen sumber..."
                            class="border-slate-200 bg-white pl-9 text-slate-900"
                        />
                    </div>

                    <div class="md:col-span-3">
                        <select
                            v-model="kategori"
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm text-slate-900 focus-visible:ring-1 focus-visible:ring-[#0B4EA2] focus-visible:outline-none"
                            @change="applyFilters"
                        >
                            <option value="">Semua Kategori Peraturan</option>
                            <option
                                v-for="opt in kategoriOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <select
                            v-model="tingkat"
                            class="flex h-9 w-full rounded-md border border-slate-200 bg-white px-3 py-1 text-sm text-slate-900 focus-visible:ring-1 focus-visible:ring-[#0B4EA2] focus-visible:outline-none"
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

                    <div class="flex gap-2 md:col-span-2">
                        <Button
                            type="submit"
                            class="flex-1 bg-[#0B4EA2] text-white hover:bg-[#094187]"
                        >
                            Filter
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            class="border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                            @click="resetFilters"
                        >
                            Reset
                        </Button>
                    </div>
                </form>
            </div>

            <div
                v-if="kriteria.length === 0"
                class="rounded-xl border border-dashed border-slate-300 bg-white py-12 text-center text-sm text-slate-500"
            >
                Tidak ada kriteria aktif yang cocok dengan filter yang dipilih.
            </div>

            <div v-else class="grid gap-4">
                <article
                    v-for="item in kriteria"
                    :key="item.id"
                    class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Badge
                            variant="outline"
                            class="border-slate-200 bg-slate-50 font-mono text-slate-700"
                        >
                            {{ item.kode }} &bull; v{{ item.versi }}
                        </Badge>
                        <Badge
                            variant="outline"
                            :class="tingkatBadgeClasses(item.tingkat)"
                        >
                            {{ tingkatLabelMap[item.tingkat] ?? item.tingkat }}
                        </Badge>
                        <Badge
                            variant="outline"
                            class="border-blue-200 bg-blue-50 text-[#0B4EA2]"
                        >
                            {{
                                kategoriLabelMap[item.kategori_aturan] ??
                                item.kategori_aturan
                            }}
                        </Badge>
                    </div>

                    <h3 class="mt-2.5 text-base font-semibold text-slate-900">
                        {{ item.nama_pelanggaran }}
                    </h3>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ item.deskripsi }}
                    </p>

                    <div
                        class="mt-4 grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-xs md:grid-cols-3"
                    >
                        <div>
                            <p class="font-semibold text-slate-500">
                                Dasar Dokumen &amp; Pasal
                            </p>
                            <p class="mt-0.5 font-medium text-slate-900">
                                {{ item.dokumen_sumber }}
                            </p>
                            <p class="mt-0.5 text-slate-700">
                                {{ item.pasal }}
                            </p>
                            <a
                                v-if="item.tautan_resmi"
                                :href="item.tautan_resmi"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-1.5 inline-flex items-center gap-1 font-medium text-[#0B4EA2] hover:underline"
                            >
                                Buka Dokumen Resmi
                                <ExternalLink class="size-3" />
                            </a>
                        </div>

                        <div>
                            <p class="font-semibold text-slate-500">
                                Sanksi Minimal
                            </p>
                            <p class="mt-0.5 text-slate-900">
                                {{ item.sanksi_minimal }}
                            </p>
                        </div>

                        <div>
                            <p class="font-semibold text-slate-500">
                                Sanksi Maksimal
                            </p>
                            <p class="mt-0.5 text-slate-900">
                                {{ item.sanksi_maksimal }}
                            </p>
                            <p
                                v-if="item.sanksi_acuan"
                                class="mt-1.5 text-slate-600"
                            >
                                Catatan: {{ item.sanksi_acuan }}
                            </p>
                        </div>
                    </div>
                </article>
            </div>
        </section>

        <!-- Catatan Batasan Regulasi & Hak Mahasiswa Terlapor -->
        <section
            class="rounded-xl border border-slate-200 bg-white p-5 shadow-xs"
        >
            <div class="flex items-start gap-3">
                <AlertCircle class="mt-0.5 size-5 shrink-0 text-[#0B4EA2]" />
                <div class="space-y-1.5 text-xs leading-relaxed text-slate-700">
                    <h2 class="text-sm font-bold text-slate-900">
                        Hak Mahasiswa Terlapor &amp; Batasan Ruang Lingkup
                        Regulasi
                    </h2>
                    <ul class="list-disc space-y-1 pl-4">
                        <li>
                            <strong>Hak Pembelaan (BR-09):</strong> Mahasiswa
                            terlapor berhak mengetahui dugaan pelanggaran dan
                            menyampaikan pembelaan diri sebelum rekomendasi
                            sanksi dikirimkan kepada Direktur.
                        </li>
                        <li>
                            <strong>Kekerasan Seksual:</strong> Penanganan kasus
                            kekerasan seksual diarahkan langsung kepada
                            <strong>Satgas PPKS Polban</strong>.
                        </li>
                        <li>
                            <strong>Ketidakhadiran Perkuliahan:</strong> Sanksi
                            terkait batas ketidakhadiran/presensi dikelola oleh
                            program studi masing-masing.
                        </li>
                    </ul>
                </div>
            </div>
        </section>
    </div>
</template>
