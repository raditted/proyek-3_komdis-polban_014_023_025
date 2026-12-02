<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Beranda',
                href: dashboard(),
            },
        ] satisfies BreadcrumbItem[],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>

<template>
    <Head title="Beranda — Komdis POLBAN" />

    <div class="flex flex-1 flex-col gap-6 p-4 md:p-6">
        <div
            class="rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-xs"
        >
            <p
                class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
            >
                Portal Internal Komdis POLBAN
            </p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">
                Selamat datang, {{ user.name }}
            </h1>
            <div
                class="mt-3 flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
            >
                <span>
                    NIP:
                    <strong class="text-foreground">{{
                        user.nim_nip ?? '-'
                    }}</strong>
                </span>
                <span>•</span>
                <span>
                    Peran:
                    <strong class="text-foreground">{{
                        user.role_label
                    }}</strong>
                </span>
            </div>
        </div>

        <div
            class="rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-xs"
        >
            <h2 class="text-base font-semibold">
                Referensi Alur 6 Status Kasus
            </h2>
            <p class="mt-1 text-sm text-muted-foreground">
                Setiap kasus bergerak berurutan sesuai state machine Kontrak v2
                Komdis POLBAN.
            </p>
            <div class="mt-4 flex flex-wrap gap-2">
                <StatusBadge status="diajukan" />
                <StatusBadge status="ditolak" />
                <StatusBadge status="dalam_investigasi" />
                <StatusBadge status="menunggu_keputusan" />
                <StatusBadge status="diputuskan" />
                <StatusBadge status="selesai" />
            </div>
        </div>
    </div>
</template>
