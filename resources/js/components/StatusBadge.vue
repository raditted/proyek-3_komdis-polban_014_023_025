<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';
import type { StatusKasus } from '@/types';

const props = defineProps<{
    status: StatusKasus;
}>();

const configMap: Record<StatusKasus, { label: string; classes: string }> = {
    diajukan: {
        label: 'Diajukan',
        classes:
            'border-slate-200 bg-slate-100 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200',
    },
    ditolak: {
        label: 'Ditolak',
        classes:
            'border-rose-200 bg-rose-100 text-rose-800 dark:border-rose-800 dark:bg-rose-950/60 dark:text-rose-300',
    },
    dalam_investigasi: {
        label: 'Dalam Investigasi',
        classes:
            'border-amber-200 bg-amber-100 text-amber-800 dark:border-amber-800 dark:bg-amber-950/60 dark:text-amber-300',
    },
    menunggu_keputusan: {
        label: 'Menunggu Keputusan',
        classes:
            'border-indigo-200 bg-indigo-100 text-indigo-800 dark:border-indigo-800 dark:bg-indigo-950/60 dark:text-indigo-300',
    },
    diputuskan: {
        label: 'Diputuskan',
        classes:
            'border-teal-200 bg-teal-100 text-teal-800 dark:border-teal-800 dark:bg-teal-950/60 dark:text-teal-300',
    },
    selesai: {
        label: 'Selesai',
        classes:
            'border-emerald-200 bg-emerald-100 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300',
    },
};

const current = computed(() => configMap[props.status]);
</script>

<template>
    <Badge variant="outline" :class="current.classes">
        {{ current.label }}
    </Badge>
</template>
