<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    ClipboardCheck,
    FileText,
    Search,
    UserCheck,
} from '@lucide/vue';
import { ref } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { index } from '@/routes/kasus';
import type {
    BreadcrumbItem,
    Jurusan,
    Laporan,
    StatusKasus,
    TingkatPelanggaran,
} from '@/types';
import type { AnggotaKomdisOption } from './partials/StartInvestigationPanel.vue';

interface SelectOption<T extends string = string> {
    value: T;
    label: string;
}

interface StatusSummaryItem {
    status: StatusKasus;
    label: string;
    count: number;
}

interface LaporanListItem extends Omit<Laporan, 'pj_komdis'> {
    pj_komdis?: AnggotaKomdisOption | null;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Daftar Kasus', href: index() },
        ] satisfies BreadcrumbItem[],
    },
});

const props = defineProps<{
    laporan: LaporanListItem[];
    statusSummary: StatusSummaryItem[];
    jurusanList: Jurusan[];
    anggotaKomdis: AnggotaKomdisOption[];
    filters: {
        status: string;
        jurusan_id: number | null;
        tingkat: string;
        search: string;
    };
    statusOptions: SelectOption<StatusKasus>[];
    tingkatOptions: SelectOption<TingkatPelanggaran>[];
}>();

const search = ref(props.filters.search);
const status = ref(props.filters.status);
const jurusanId = ref(
    props.filters.jurusan_id ? String(props.filters.jurusan_id) : '',
);
const tingkat = ref(props.filters.tingkat);

function applyFilters(): void {
    router.get(
        index.url({
            query: {
                search: search.value || undefined,
                status: status.value || undefined,
                jurusan_id: jurusanId.value || undefined,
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

function toggleStatusFilter(nextStatus: StatusKasus): void {
    status.value = status.value === nextStatus ? '' : nextStatus;
    applyFilters();
}

function resetFilters(): void {
    search.value = '';
    status.value = '';
    jurusanId.value = '';
    tingkat.value = '';
    applyFilters();
}

function formatDate(dateString: string): string {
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

function tingkatLabel(value: TingkatPelanggaran): string {
    return (
        props.tingkatOptions.find((opt) => opt.value === value)?.label ?? value
    );
}

function tingkatBadgeVariant(
    value: TingkatPelanggaran,
): 'secondary' | 'outline' | 'destructive' {
    switch (value) {
        case 'berat':
            return 'destructive';
        case 'sedang':
            return 'outline';
        default:
            return 'secondary';
    }
}
</script>

<template>
    <Head title="Daftar Kasus — Komdis POLBAN" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Daftar Kasus</h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Pantau seluruh laporan masuk dari semua jurusan, lakukan
                penapisan awal laporan berstatus <strong>Diajukan</strong>, dan
                tindak lanjuti kasus sampai penutupan.
            </p>
        </div>

        <!-- Ringkasan 6 Status Kasus (Wireframe D06) -->
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <button
                v-for="summary in statusSummary"
                :key="summary.status"
                type="button"
                :class="[
                    'rounded-xl border bg-card p-3.5 text-left transition hover:bg-accent/50',
                    status === summary.status
                        ? 'border-primary ring-1 ring-primary'
                        : 'border-border',
                ]"
                @click="toggleStatusFilter(summary.status)"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    {{ summary.label }}
                </p>
                <p class="mt-1.5 text-2xl font-bold tabular-nums">
                    {{ summary.count }}
                </p>
            </button>
        </div>

        <!-- Filter Bar -->
        <Card>
            <CardContent class="pt-6">
                <form
                    class="grid gap-3 md:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative md:col-span-4">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari nomor kasus, terlapor, NIM, atau dugaan..."
                            class="pl-9"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <select
                            v-model="jurusanId"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            @change="applyFilters"
                        >
                            <option value="">Semua Jurusan</option>
                            <option
                                v-for="jur in jurusanList"
                                :key="jur.id"
                                :value="String(jur.id)"
                            >
                                {{ jur.kode }} — {{ jur.nama }}
                            </option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <select
                            v-model="status"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            @change="applyFilters"
                        >
                            <option value="">Semua Status</option>
                            <option
                                v-for="opt in statusOptions"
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
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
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
                            variant="secondary"
                            class="flex-1"
                        >
                            Filter
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            @click="resetFilters"
                        >
                            Reset
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <!-- Empty State -->
        <Card v-if="laporan.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Tidak ada kasus yang cocok dengan filter saat ini.
            </CardContent>
        </Card>

        <!-- Daftar Kasus -->
        <div v-else class="grid gap-3">
            <Card v-for="item in laporan" :key="item.id">
                <CardContent
                    class="flex flex-col justify-between gap-4 pt-6 lg:flex-row lg:items-center"
                >
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold">
                                {{ item.nomor_laporan }}
                            </span>
                            <StatusBadge :status="item.status" />
                            <Badge
                                v-if="item.kriteria_dugaan"
                                :variant="
                                    tingkatBadgeVariant(
                                        item.kriteria_dugaan.tingkat,
                                    )
                                "
                            >
                                {{ tingkatLabel(item.kriteria_dugaan.tingkat) }}
                            </Badge>
                            <Badge variant="outline">
                                {{ item.jurusan?.kode ?? '-' }}
                            </Badge>
                            <span class="text-xs text-muted-foreground">
                                TA {{ item.tahun_akademik }}
                            </span>
                        </div>

                        <div>
                            <p class="text-sm font-semibold">
                                {{
                                    item.kriteria_dugaan?.nama_pelanggaran ??
                                    'Dugaan Pelanggaran'
                                }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                Terlapor:
                                <strong class="text-foreground">{{
                                    item.terlapor?.nama ?? '-'
                                }}</strong>
                                <span v-if="item.terlapor?.nim">
                                    ({{ item.terlapor.nim }})
                                </span>
                                • Kejadian:
                                {{ formatDate(item.tanggal_kejadian) }}
                            </p>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
                        >
                            <span class="inline-flex items-center gap-1">
                                <UserCheck class="size-3.5" />
                                PJ:
                                <strong class="text-foreground">
                                    {{
                                        item.pj_komdis?.user?.name ??
                                        'Belum ditunjuk'
                                    }}
                                </strong>
                            </span>
                            <span
                                v-if="
                                    item.status === 'ditolak' &&
                                    item.alasan_penolakan
                                "
                                class="text-rose-700 dark:text-rose-300"
                            >
                                Alasan: {{ item.alasan_penolakan }}
                            </span>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <Button
                            v-if="item.status === 'diajukan'"
                            as-child
                            size="sm"
                        >
                            <Link :href="`/kasus/${item.id}`">
                                <ClipboardCheck class="mr-1.5 size-4" />
                                Tapis / Mulai Investigasi
                            </Link>
                        </Button>
                        <Button
                            v-else-if="item.status === 'diputuskan'"
                            as-child
                            size="sm"
                        >
                            <Link :href="`/kasus/${item.id}`">
                                <FileText class="mr-1.5 size-4" />
                                Catat Sanksi
                            </Link>
                        </Button>
                        <Button v-else as-child size="sm" variant="outline">
                            <Link :href="`/kasus/${item.id}`">
                                Detail Kasus
                                <ArrowRight class="ml-1.5 size-3.5" />
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
