<script setup lang="ts">
import { Scale } from '@lucide/vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { KriteriaPelanggaran, Laporan } from '@/types';

defineProps<{
    laporan: Pick<Laporan, 'id' | 'nomor_laporan' | 'status'>;
    catatanInvestigasi: Array<Record<string, unknown>>;
    kriteriaAktif: Array<
        Pick<
            KriteriaPelanggaran,
            | 'id'
            | 'kode'
            | 'nama_pelanggaran'
            | 'tingkat'
            | 'pasal'
            | 'sanksi_minimal'
            | 'sanksi_maksimal'
        >
    >;
    rekomendasi: Record<string, unknown> | null;
    riwayatPutusanTerlapor: Array<Record<string, unknown>>;
}>();
</script>

<template>
    <Card class="border-dashed border-indigo-300 dark:border-indigo-800">
        <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
                <Scale class="size-4 text-indigo-600" />
                Penetapan Tingkat &amp; Rekomendasi Sanksi ({{
                    laporan.nomor_laporan
                }})
            </CardTitle>
            <CardDescription>
                Panel ini disiapkan untuk modul <code>DEV-08</code> (PIC:
                Rif'q). Tersedia {{ kriteriaAktif.length }} kriteria aktif dan
                {{ riwayatPutusanTerlapor.length }} riwayat putusan terdahulu
                terlapor.
            </CardDescription>
        </CardHeader>
        <CardContent class="text-xs text-muted-foreground">
            Formulir penetapan tingkat pelanggaran, luas dampak, pengecekan
            syarat pembelaan/pemanggilan, dan pengiriman 1 rekomendasi sanksi
            terberat ke Direktur akan diisi di komponen ini.
        </CardContent>
    </Card>
</template>
