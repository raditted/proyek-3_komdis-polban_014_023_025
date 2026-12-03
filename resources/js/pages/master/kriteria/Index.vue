<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Archive,
    ExternalLink,
    GitBranch,
    Plus,
    RefreshCw,
    Search,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import { archive, index } from '@/routes/master/kriteria';
import type {
    BreadcrumbItem,
    KategoriAturan,
    KriteriaPelanggaran,
    StatusKriteria,
    TingkatPelanggaran,
} from '@/types';
import KriteriaFormDialog, {
    type SelectOption,
} from './KriteriaFormDialog.vue';

interface KriteriaWithParent extends KriteriaPelanggaran {
    parent?: {
        id: number;
        kode: string;
        versi: number;
    } | null;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Kriteria Pelanggaran', href: index() },
        ] satisfies BreadcrumbItem[],
    },
});

const props = defineProps<{
    kriteria: KriteriaWithParent[];
    filters: {
        kategori: string;
        status: string;
        search: string;
    };
    kategoriOptions: SelectOption<KategoriAturan>[];
    tingkatOptions: SelectOption<TingkatPelanggaran>[];
    statusOptions: SelectOption<StatusKriteria>[];
}>();

const search = ref(props.filters.search);
const kategori = ref(props.filters.kategori);
const status = ref(props.filters.status);

const dialogOpen = ref(false);
const editingItem = ref<KriteriaWithParent | null>(null);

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

function applyFilters(): void {
    router.get(
        index.url({
            query: {
                search: search.value || undefined,
                kategori: kategori.value || undefined,
                status: status.value || undefined,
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
    search.value = '';
    kategori.value = '';
    status.value = 'aktif';
    applyFilters();
}

function openCreateDialog(): void {
    editingItem.value = null;
    dialogOpen.value = true;
}

function openEditDialog(item: KriteriaWithParent): void {
    editingItem.value = item;
    dialogOpen.value = true;
}

function handleArchive(item: KriteriaWithParent): void {
    if (
        !window.confirm(
            `Arsipkan kriteria ${item.kode} (v${item.versi})? Kasus lama tetap aman merujuk versi ini.`,
        )
    ) {
        return;
    }

    router.patch(archive.url(item.id), {}, { preserveScroll: true });
}

function tingkatBadgeVariant(
    tingkat: TingkatPelanggaran,
): 'secondary' | 'outline' | 'destructive' {
    switch (tingkat) {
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
    <Head title="Katalog Kriteria Pelanggaran" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center"
        >
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Katalog Kriteria Pelanggaran
                </h1>
                <p class="mt-1 text-sm text-muted-foreground">
                    Acuan 4 peraturan resmi Polban. Pembaruan kriteria aktif
                    otomatis mengarsipkan versi lama (BR-07).
                </p>
            </div>
            <Button class="shrink-0" @click="openCreateDialog">
                <Plus class="mr-2 size-4" />
                Tambah Kriteria
            </Button>
        </div>

        <!-- Filter Bar -->
        <Card>
            <CardContent class="pt-6">
                <form
                    class="grid gap-3 md:grid-cols-12"
                    @submit.prevent="applyFilters"
                >
                    <div class="relative md:col-span-5">
                        <Search
                            class="pointer-events-none absolute top-2.5 left-3 size-4 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari kode, nama pelanggaran, pasal, atau dokumen..."
                            class="pl-9"
                        />
                    </div>

                    <div class="md:col-span-3">
                        <select
                            v-model="kategori"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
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
                            v-model="status"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            @change="applyFilters"
                        >
                            <option
                                v-for="opt in statusOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                Status: {{ opt.label }}
                            </option>
                            <option value="semua">Status: Semua</option>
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
        <Card v-if="kriteria.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Tidak ada kriteria pelanggaran yang cocok dengan filter saat
                ini.
            </CardContent>
        </Card>

        <!-- Kriteria List -->
        <div v-else class="grid gap-4">
            <Card v-for="item in kriteria" :key="item.id">
                <CardHeader class="pb-3">
                    <div
                        class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start"
                    >
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <Badge variant="outline" class="font-mono">
                                    {{ item.kode }} • v{{ item.versi }}
                                </Badge>
                                <Badge
                                    :variant="
                                        item.status === 'aktif'
                                            ? 'default'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        item.status === 'aktif'
                                            ? 'Aktif'
                                            : 'Arsip'
                                    }}
                                </Badge>
                                <Badge
                                    :variant="tingkatBadgeVariant(item.tingkat)"
                                >
                                    {{
                                        tingkatLabelMap[item.tingkat] ??
                                        item.tingkat
                                    }}
                                </Badge>
                                <Badge variant="outline">
                                    {{
                                        kategoriLabelMap[
                                            item.kategori_aturan
                                        ] ?? item.kategori_aturan
                                    }}
                                </Badge>
                                <span
                                    v-if="item.parent"
                                    class="inline-flex items-center gap-1 text-xs text-muted-foreground"
                                >
                                    <GitBranch class="size-3.5" />
                                    Revisi dari v{{ item.parent.versi }}
                                </span>
                            </div>
                            <CardTitle class="text-base">
                                {{ item.nama_pelanggaran }}
                            </CardTitle>
                        </div>

                        <div
                            v-if="item.status === 'aktif'"
                            class="flex shrink-0 flex-wrap gap-2"
                        >
                            <Button
                                size="sm"
                                variant="outline"
                                @click="openEditDialog(item)"
                            >
                                <RefreshCw class="mr-1.5 size-3.5" />
                                Perbarui Versi
                            </Button>
                            <Button
                                size="sm"
                                variant="outline"
                                class="text-destructive hover:text-destructive"
                                @click="handleArchive(item)"
                            >
                                <Archive class="mr-1.5 size-3.5" />
                                Arsipkan
                            </Button>
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-3 text-sm">
                    <p class="text-muted-foreground">
                        {{ item.deskripsi }}
                    </p>

                    <div
                        class="grid gap-3 rounded-lg border bg-muted/30 p-3 md:grid-cols-3"
                    >
                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Dasar Peraturan &amp; Pasal
                            </p>
                            <p class="mt-0.5 font-medium">
                                {{ item.dokumen_sumber }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ item.pasal }}
                            </p>
                            <a
                                v-if="item.tautan_resmi"
                                :href="item.tautan_resmi"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-1 inline-flex items-center gap-1 text-xs text-primary hover:underline"
                            >
                                Dokumen Resmi
                                <ExternalLink class="size-3" />
                            </a>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Sanksi Minimal
                            </p>
                            <p class="mt-0.5">{{ item.sanksi_minimal }}</p>
                        </div>

                        <div>
                            <p
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Sanksi Maksimal
                            </p>
                            <p class="mt-0.5">{{ item.sanksi_maksimal }}</p>
                            <p
                                v-if="item.sanksi_acuan"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                Catatan: {{ item.sanksi_acuan }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>
        </div>

        <KriteriaFormDialog
            v-model:open="dialogOpen"
            :editing="editingItem"
            :kategori-options="kategoriOptions"
            :tingkat-options="tingkatOptions"
        />
    </div>
</template>
