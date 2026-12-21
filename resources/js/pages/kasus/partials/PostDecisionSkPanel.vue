<script setup lang="ts">
import { FileCheck2 } from '@lucide/vue';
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
    rekomendasi: Record<string, unknown> | null;
    canClose: boolean;
}>();
</script>

<template>
    <Card class="border-dashed border-emerald-300 dark:border-emerald-800">
        <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
                <FileCheck2 class="size-4 text-emerald-600" />
                SK Direktur &amp; Pelaksanaan Sanksi ({{
                    laporan.nomor_laporan
                }})
            </CardTitle>
            <CardDescription>
                Panel ini disiapkan untuk modul <code>DEV-10</code> (PIC:
                Radit). Status kasus saat ini:
                <strong>{{ laporan.status }}</strong
                >.
            </CardDescription>
        </CardHeader>
        <CardContent class="text-xs text-muted-foreground">
            Unggah berkas SK Direktur, catatan pelaksanaan sanksi, dan tombol
            penutupan kasus ke status <strong>Selesai</strong> akan diisi di
            komponen ini.
        </CardContent>
    </Card>
</template>
