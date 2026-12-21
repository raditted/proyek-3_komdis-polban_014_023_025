<script setup lang="ts">
import { ClipboardList } from '@lucide/vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Laporan } from '@/types';

defineProps<{
    laporan: Pick<Laporan, 'id' | 'nomor_laporan' | 'status'>;
    catatanInvestigasi: Array<Record<string, unknown>>;
}>();
</script>

<template>
    <Card class="border-dashed border-amber-300 dark:border-amber-800">
        <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
                <ClipboardList class="size-4 text-amber-600" />
                Catatan Investigasi ({{ laporan.nomor_laporan }})
            </CardTitle>
            <CardDescription>
                Panel ini disiapkan untuk modul <code>DEV-07</code> (PIC:
                Rif'q). Saat ini menampilkan {{ catatanInvestigasi.length }}
                catatan investigasi tersimpan.
            </CardDescription>
        </CardHeader>
        <CardContent class="text-xs text-muted-foreground">
            Formulir pencatatan wawancara terlapor/saksi, pembelaan terlapor,
            pemanggilan tertulis, dan data pendukung akan diisi di komponen ini.
        </CardContent>
    </Card>
</template>
