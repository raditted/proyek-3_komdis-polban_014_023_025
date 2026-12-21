<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowRight, Scale } from '@lucide/vue';
import { ref } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { dashboard } from '@/routes';
import { index, show } from '@/routes/direktur/keputusan';
import type { BreadcrumbItem, Jurusan, StatusKasus, Terlapor } from '@/types';

interface RekomendasiRingkas {
    tingkat_ditetapkan_label: string;
    luas_dampak_label: string;
    rekomendasi_sanksi: string;
    status_keputusan_label: string | null;
    nomor_sk: string | null;
    kriteria_ditetapkan?: {
        id: number;
        kode: string;
        nama_pelanggaran: string;
        pasal: string;
    } | null;
}

interface LaporanDirekturItem {
    id: number;
    nomor_laporan: string;
    tahun_akademik: string;
    status: StatusKasus;
    status_label: string;
    tanggal_kejadian: string;
    terlapor?: Terlapor | null;
    jurusan?: Jurusan | null;
    rekomendasi: RekomendasiRingkas | null;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Beranda', href: dashboard() },
            { title: 'Tinjau Rekomendasi', href: index() },
        ] satisfies BreadcrumbItem[],
    },
});

const props = defineProps<{
    laporan: LaporanDirekturItem[];
    summary: {
        menunggu_keputusan: number;
        diputuskan: number;
        selesai: number;
    };
    filters: {
        status: string;
    };
}>();

const activeStatus = ref(props.filters.status);

function filterByStatus(status: string): void {
    activeStatus.value = activeStatus.value === status ? '' : status;

    router.get(
        index.url({
            query: {
                status: activeStatus.value || undefined,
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
</script>

<template>
    <Head title="Keputusan Direktur — Komdis POLBAN" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">
                Tinjau Rekomendasi &amp; Keputusan Sanksi
            </h1>
            <p class="mt-1 text-sm text-muted-foreground">
                Daftar kasus dengan rekomendasi dari Komdis Pusat yang menunggu
                atau telah menerima keputusan akhir Direktur.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <button
                type="button"
                :class="[
                    'rounded-xl border bg-card p-4 text-left transition hover:bg-accent/50',
                    activeStatus === 'menunggu_keputusan'
                        ? 'border-primary ring-1 ring-primary'
                        : 'border-border',
                ]"
                @click="filterByStatus('menunggu_keputusan')"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Menunggu Keputusan
                </p>
                <p class="mt-1.5 text-2xl font-bold tabular-nums">
                    {{ summary.menunggu_keputusan }}
                </p>
            </button>

            <button
                type="button"
                :class="[
                    'rounded-xl border bg-card p-4 text-left transition hover:bg-accent/50',
                    activeStatus === 'diputuskan'
                        ? 'border-primary ring-1 ring-primary'
                        : 'border-border',
                ]"
                @click="filterByStatus('diputuskan')"
            >
                <p class="text-xs font-medium text-muted-foreground">
                    Diputuskan
                </p>
                <p class="mt-1.5 text-2xl font-bold tabular-nums">
                    {{ summary.diputuskan }}
                </p>
            </button>

            <button
                type="button"
                :class="[
                    'rounded-xl border bg-card p-4 text-left transition hover:bg-accent/50',
                    activeStatus === 'selesai'
                        ? 'border-primary ring-1 ring-primary'
                        : 'border-border',
                ]"
                @click="filterByStatus('selesai')"
            >
                <p class="text-xs font-medium text-muted-foreground">Selesai</p>
                <p class="mt-1.5 text-2xl font-bold tabular-nums">
                    {{ summary.selesai }}
                </p>
            </button>
        </div>

        <Card v-if="laporan.length === 0">
            <CardContent
                class="py-12 text-center text-sm text-muted-foreground"
            >
                Tidak ada kasus pada filter saat ini.
            </CardContent>
        </Card>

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
                            <Badge v-if="item.jurusan" variant="outline">
                                {{ item.jurusan.kode }}
                            </Badge>
                            <span class="text-xs text-muted-foreground">
                                TA {{ item.tahun_akademik }}
                            </span>
                        </div>

                        <p class="text-sm font-semibold">
                            {{
                                item.rekomendasi?.kriteria_ditetapkan
                                    ?.nama_pelanggaran ?? 'Rekomendasi Sanksi'
                            }}
                        </p>

                        <p class="text-xs text-muted-foreground">
                            Terlapor:
                            <strong class="text-foreground">{{
                                item.terlapor?.nama ?? '-'
                            }}</strong>
                            <span v-if="item.terlapor?.nim">
                                ({{ item.terlapor.nim }})
                            </span>
                            <template v-if="item.rekomendasi">
                                • Tingkat:
                                {{ item.rekomendasi.tingkat_ditetapkan_label }}
                                • Dampak:
                                {{ item.rekomendasi.luas_dampak_label }}
                            </template>
                        </p>

                        <p
                            v-if="item.rekomendasi"
                            class="text-xs text-muted-foreground"
                        >
                            Rekomendasi sanksi:
                            <span class="text-foreground">{{
                                item.rekomendasi.rekomendasi_sanksi
                            }}</span>
                        </p>
                    </div>

                    <div class="flex shrink-0">
                        <Button
                            as-child
                            size="sm"
                            :variant="
                                item.status === 'menunggu_keputusan'
                                    ? 'default'
                                    : 'outline'
                            "
                        >
                            <Link :href="show(item.id)">
                                <Scale
                                    v-if="item.status === 'menunggu_keputusan'"
                                    class="mr-1.5 size-4"
                                />
                                {{
                                    item.status === 'menunggu_keputusan'
                                        ? 'Tinjau & Putuskan'
                                        : 'Lihat Detail'
                                }}
                                <ArrowRight
                                    v-if="item.status !== 'menunggu_keputusan'"
                                    class="ml-1.5 size-3.5"
                                />
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>
</template>
