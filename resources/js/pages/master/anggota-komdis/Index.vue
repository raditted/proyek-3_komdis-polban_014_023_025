<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    Pencil,
    Plus,
    Search,
    ShieldCheck,
    UserCheck,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { assignPj, index } from '@/routes/master/anggota-komdis';
import type { BreadcrumbItem, JenisAnggotaKomdis, Jurusan } from '@/types';
import AnggotaKomdisFormDialog, {
    type AnggotaKomdisItem,
    type AnggotaUserItem,
    type SelectOption,
} from './AnggotaKomdisFormDialog.vue';

interface JurusanSummaryItem extends Jurusan {
    perwakilan_count: number;
    pj_count: number;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Anggota Komdis', href: index() },
        ] satisfies BreadcrumbItem[],
    },
});

const props = defineProps<{
    anggotaKomdis: AnggotaKomdisItem[];
    jurusanSummary: JurusanSummaryItem[];
    availableUsers: AnggotaUserItem[];
    filters: {
        jurusan_id: number | null;
        search: string;
    };
    jenisOptions: SelectOption<JenisAnggotaKomdis>[];
}>();

const search = ref(props.filters.search);
const jurusanId = ref<string>(
    props.filters.jurusan_id ? String(props.filters.jurusan_id) : '',
);

const dialogOpen = ref(false);
const editingItem = ref<AnggotaKomdisItem | null>(null);

const jenisLabelMap = computed<Record<string, string>>(() =>
    Object.fromEntries(props.jenisOptions.map((opt) => [opt.value, opt.label])),
);

const jurusanBelumSiap = computed(() =>
    props.jurusanSummary.filter(
        (jur) => jur.perwakilan_count === 0 || jur.pj_count === 0,
    ),
);

function applyFilters(): void {
    router.get(
        index.url({
            query: {
                search: search.value || undefined,
                jurusan_id: jurusanId.value || undefined,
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

function filterByJurusan(id: number | null): void {
    jurusanId.value = id ? String(id) : '';
    applyFilters();
}

function resetFilters(): void {
    search.value = '';
    jurusanId.value = '';
    applyFilters();
}

function openCreateDialog(): void {
    editingItem.value = null;
    dialogOpen.value = true;
}

function openEditDialog(item: AnggotaKomdisItem): void {
    editingItem.value = item;
    dialogOpen.value = true;
}

function togglePj(item: AnggotaKomdisItem): void {
    router.patch(
        assignPj.url(item.id),
        { is_penanggung_jawab: !item.is_penanggung_jawab },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Kelola Anggota Komdis" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Anggota Komdis &amp; Perwakilan Jurusan
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Kelola pengurus Komdis Pusat, pemetaan dosen perwakilan tiap
                    jurusan (koordinasi ke Kajur), dan penunjukan Penanggung
                    Jawab kasus.
                </p>
            </div>
            <Button class="shrink-0" @click="openCreateDialog">
                <Plus class="mr-2 size-4" />
                Tambah Anggota
            </Button>
        </div>

        <!-- Peringatan Jurusan Belum Memiliki Perwakilan / PJ (Wireframe D08) -->
        <Alert
            v-if="jurusanBelumSiap.length > 0"
            class="border-amber-500/40 bg-amber-500/10"
        >
            <AlertTriangle class="size-4 text-amber-600 dark:text-amber-400" />
            <AlertTitle class="text-sm font-semibold">
                {{ jurusanBelumSiap.length }} Jurusan Belum Memiliki Perwakilan
                atau PJ Lengkap
            </AlertTitle>
            <AlertDescription class="mt-1 text-xs">
                Jurusan yang belum memiliki perwakilan/PJ ditandai kuning pada
                ringkasan di bawah agar segera ditunjuk perwakilan dosennya.
            </AlertDescription>
        </Alert>

        <!-- Ringkasan Kesiapan Per Jurusan -->
        <Card>
            <CardHeader class="pb-3">
                <div class="flex items-center justify-between gap-2">
                    <CardTitle class="text-base">
                        Pemetaan Perwakilan per Jurusan
                    </CardTitle>
                    <Button
                        v-if="jurusanId"
                        size="sm"
                        variant="ghost"
                        @click="filterByJurusan(null)"
                    >
                        Tampilkan Semua Jurusan
                    </Button>
                </div>
            </CardHeader>
            <CardContent>
                <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-5">
                    <button
                        v-for="jur in jurusanSummary"
                        :key="jur.id"
                        type="button"
                        :class="[
                            'rounded-lg border p-3 text-left transition hover:bg-accent/50',
                            jurusanId === String(jur.id)
                                ? 'border-primary ring-1 ring-primary'
                                : jur.perwakilan_count === 0 ||
                                    jur.pj_count === 0
                                  ? 'border-amber-500/40 bg-amber-500/5'
                                  : 'border-border',
                        ]"
                        @click="
                            filterByJurusan(
                                jurusanId === String(jur.id) ? null : jur.id,
                            )
                        "
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-mono text-xs font-bold">
                                {{ jur.kode }}
                            </span>
                            <CheckCircle2
                                v-if="
                                    jur.perwakilan_count > 0 && jur.pj_count > 0
                                "
                                class="size-4 text-emerald-600 dark:text-emerald-400"
                            />
                            <AlertTriangle
                                v-else
                                class="size-4 text-amber-600 dark:text-amber-400"
                            />
                        </div>
                        <p class="mt-1 line-clamp-1 text-xs font-medium">
                            {{ jur.nama }}
                        </p>
                        <p class="mt-1 text-[11px] text-muted-foreground">
                            {{ jur.perwakilan_count }} anggota •
                            {{ jur.pj_count }} PJ
                        </p>
                    </button>
                </div>
            </CardContent>
        </Card>

        <!-- Filter Bar -->
        <Card>
            <CardContent class="pt-6">
                <form
                    class="grid gap-3 md:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative md:col-span-6">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari nama, NIP, email, atau jabatan..."
                            class="pl-9"
                        />
                    </div>

                    <div class="md:col-span-4">
                        <select
                            v-model="jurusanId"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            @change="applyFilters"
                        >
                            <option value="">Semua Jurusan</option>
                            <option
                                v-for="jur in jurusanSummary"
                                :key="jur.id"
                                :value="String(jur.id)"
                            >
                                {{ jur.kode }} — {{ jur.nama }}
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
        <Card v-if="anggotaKomdis.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Tidak ada data anggota Komdis untuk filter saat ini.
            </CardContent>
        </Card>

        <!-- Daftar Anggota Komdis -->
        <div v-else class="grid gap-3">
            <Card v-for="item in anggotaKomdis" :key="item.id">
                <CardContent
                    class="flex flex-col justify-between gap-4 pt-6 sm:flex-row sm:items-center"
                >
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-base font-semibold">
                                {{ item.user?.name ?? 'Pengguna Komdis' }}
                            </span>
                            <Badge
                                v-if="item.is_penanggung_jawab"
                                variant="default"
                                class="gap-1"
                            >
                                <ShieldCheck class="size-3" />
                                Penanggung Jawab
                            </Badge>
                            <Badge variant="outline">
                                {{ jenisLabelMap[item.jenis] ?? item.jenis }}
                            </Badge>
                            <Badge v-if="item.jurusan" variant="secondary">
                                {{ item.jurusan.kode }} —
                                {{ item.jurusan.nama }}
                            </Badge>
                        </div>

                        <p class="text-sm font-medium text-foreground/90">
                            {{ item.jabatan }}
                        </p>

                        <p class="text-xs text-muted-foreground">
                            NIP: {{ item.user?.nim_nip ?? '-' }} • Email:
                            {{ item.user?.email ?? '-' }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <Button
                            size="sm"
                            :variant="
                                item.is_penanggung_jawab ? 'outline' : 'default'
                            "
                            @click="togglePj(item)"
                        >
                            <UserCheck class="mr-1.5 size-3.5" />
                            {{
                                item.is_penanggung_jawab
                                    ? 'Cabut PJ'
                                    : 'Tunjuk Penanggung Jawab'
                            }}
                        </Button>
                        <Button
                            size="sm"
                            variant="outline"
                            @click="openEditDialog(item)"
                        >
                            <Pencil class="mr-1.5 size-3.5" />
                            Kelola
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>

        <AnggotaKomdisFormDialog
            v-model:open="dialogOpen"
            :editing="editingItem"
            :jurusan-list="jurusanSummary"
            :available-users="availableUsers"
            :jenis-options="jenisOptions"
        />
    </div>
</template>
