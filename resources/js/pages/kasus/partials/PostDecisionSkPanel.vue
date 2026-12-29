<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    AlertTriangle,
    CheckCircle2,
    ExternalLink,
    FileCheck2,
    Lock,
    Upload,
} from '@lucide/vue';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { close, uploadSk } from '@/routes/kasus';
import type { Laporan } from '@/types';

const props = defineProps<{
    laporan: Pick<Laporan, 'id' | 'nomor_laporan' | 'status'>;
    rekomendasi: Record<string, unknown> | null;
    canClose: boolean;
}>();

const hasFileSk = computed(() => Boolean(props.rekomendasi?.has_file_sk));
const skUrl = computed(() =>
    typeof props.rekomendasi?.sk_url === 'string'
        ? props.rekomendasi.sk_url
        : null,
);
const nomorSk = computed(() =>
    typeof props.rekomendasi?.nomor_sk === 'string'
        ? props.rekomendasi.nomor_sk
        : '',
);
const tanggalSk = computed(() =>
    typeof props.rekomendasi?.tanggal_sk === 'string'
        ? props.rekomendasi.tanggal_sk
        : '',
);
const pelaksanaanSanksi = computed(() =>
    typeof props.rekomendasi?.pelaksanaan_sanksi === 'string'
        ? props.rekomendasi.pelaksanaan_sanksi
        : '',
);
const sanksiTerlaksanaPada = computed(() =>
    typeof props.rekomendasi?.sanksi_terlaksana_pada === 'string'
        ? props.rekomendasi.sanksi_terlaksana_pada
        : null,
);

const todayIso = (() => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
})();

const skForm = useForm<{
    file_sk: File | null;
    nomor_sk: string;
    tanggal_sk: string;
}>({
    file_sk: null,
    nomor_sk: nomorSk.value,
    tanggal_sk: tanggalSk.value,
});

const closeForm = useForm<{
    pelaksanaan_sanksi: string;
    sanksi_terlaksana_pada: string;
    file_sk: File | null;
}>({
    pelaksanaan_sanksi: pelaksanaanSanksi.value,
    sanksi_terlaksana_pada: todayIso,
    file_sk: null,
});

const canSubmitClose = computed(
    () => hasFileSk.value && closeForm.pelaksanaan_sanksi.trim().length >= 5,
);

const closeStatusError = computed(
    () => (closeForm.errors as Record<string, string | undefined>).status,
);

function onSkFileChange(event: Event): void {
    const target = event.target as HTMLInputElement | null;
    skForm.file_sk = target?.files?.[0] ?? null;
}

function submitUploadSk(): void {
    skForm.post(uploadSk.url(props.laporan.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            skForm.file_sk = null;
        },
    });
}

function submitCloseCase(): void {
    closeForm.post(close.url(props.laporan.id), {
        forceFormData: true,
        preserveScroll: true,
    });
}

function formatDateTime(dateString: string | null): string {
    if (!dateString) {
        return '-';
    }

    const parsed = new Date(dateString);

    if (Number.isNaN(parsed.getTime())) {
        return dateString;
    }

    return parsed.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <Card class="border-emerald-200 dark:border-emerald-900">
        <CardHeader class="pb-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <CardTitle class="flex items-center gap-2 text-base">
                    <FileCheck2 class="size-4 text-emerald-600" />
                    SK Direktur &amp; Pelaksanaan Sanksi
                </CardTitle>
                <Badge
                    :variant="hasFileSk ? 'default' : 'outline'"
                    :class="
                        hasFileSk
                            ? 'bg-emerald-600 text-white hover:bg-emerald-700'
                            : 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200'
                    "
                >
                    {{ hasFileSk ? 'SK Terunggah' : 'SK Belum Diunggah' }}
                </Badge>
            </div>
            <CardDescription>
                {{
                    laporan.status === 'selesai'
                        ? 'Kasus telah selesai dan diarsipkan dengan berkas SK serta catatan pelaksanaan sanksi lengkap.'
                        : 'Unggah berkas SK Direktur dan catat pelaksanaan sanksi sebelum menutup kasus ke status Selesai (BR-06).'
                }}
            </CardDescription>
        </CardHeader>

        <CardContent class="space-y-5 text-sm">
            <!-- Status SK Saat Ini -->
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-lg border bg-muted/30 p-3"
            >
                <div class="space-y-0.5">
                    <p class="font-medium">
                        No. SK: {{ nomorSk || 'Belum diisi' }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        Tanggal SK: {{ tanggalSk || '-' }}
                    </p>
                </div>
                <Button v-if="skUrl" as-child size="sm" variant="outline">
                    <a :href="skUrl" target="_blank" rel="noopener noreferrer">
                        Buka Berkas SK
                        <ExternalLink class="ml-1.5 size-3.5" />
                    </a>
                </Button>
            </div>

            <!-- Ringkasan Jika Sudah Selesai -->
            <div
                v-if="laporan.status === 'selesai'"
                class="space-y-2 rounded-lg border border-emerald-200 bg-emerald-50/50 p-3.5 dark:border-emerald-900 dark:bg-emerald-950/20"
            >
                <p
                    class="flex items-center gap-1.5 font-semibold text-emerald-800 dark:text-emerald-300"
                >
                    <CheckCircle2 class="size-4" />
                    Pelaksanaan Sanksi Tercatat
                </p>
                <p class="leading-relaxed whitespace-pre-line">
                    {{ pelaksanaanSanksi || '-' }}
                </p>
                <p
                    v-if="sanksiTerlaksanaPada"
                    class="text-xs text-muted-foreground"
                >
                    Dilaksanakan pada:
                    {{ formatDateTime(sanksiTerlaksanaPada) }}
                </p>
            </div>

            <!-- Form Khusus Komdis Pusat Saat Status Diputuskan -->
            <template v-else-if="canClose">
                <!-- Langkah 1: Unggah / Perbarui SK -->
                <form
                    class="space-y-3 rounded-lg border p-4"
                    @submit.prevent="submitUploadSk"
                >
                    <p class="font-semibold">
                        1. {{ hasFileSk ? 'Perbarui' : 'Unggah' }} Berkas SK
                        Direktur
                    </p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="sk_nomor">Nomor SK (Opsional)</Label>
                            <Input
                                id="sk_nomor"
                                v-model="skForm.nomor_sk"
                                placeholder="Contoh: SK/DIR/KMD/2026/001"
                            />
                            <InputError :message="skForm.errors.nomor_sk" />
                        </div>
                        <div class="space-y-1.5">
                            <Label for="sk_tanggal"
                                >Tanggal SK (Opsional)</Label
                            >
                            <Input
                                id="sk_tanggal"
                                v-model="skForm.tanggal_sk"
                                type="date"
                            />
                            <InputError :message="skForm.errors.tanggal_sk" />
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <Label for="sk_file">
                            Pilih Berkas SK (PDF, JPG, JPEG, PNG — maks. 10 MB)
                        </Label>
                        <input
                            id="sk_file"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png"
                            class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-xs file:font-medium"
                            required
                            @change="onSkFileChange"
                        />
                        <InputError :message="skForm.errors.file_sk" />
                    </div>

                    <div class="flex justify-end">
                        <Button
                            type="submit"
                            size="sm"
                            variant="outline"
                            :disabled="skForm.processing"
                        >
                            <Upload class="mr-1.5 size-4" />
                            {{
                                skForm.processing
                                    ? 'Mengunggah...'
                                    : 'Unggah Berkas SK'
                            }}
                        </Button>
                    </div>
                </form>

                <!-- Langkah 2: Catat Pelaksanaan & Tutup Kasus -->
                <form
                    class="space-y-3 rounded-lg border border-emerald-200 p-4 dark:border-emerald-900"
                    @submit.prevent="submitCloseCase"
                >
                    <p class="font-semibold">
                        2. Catat Pelaksanaan Sanksi &amp; Tutup Kasus
                    </p>

                    <Alert v-if="!hasFileSk" variant="destructive">
                        <AlertTriangle class="size-4" />
                        <AlertTitle class="text-xs font-semibold">
                            Berkas SK Belum Terunggah
                        </AlertTitle>
                        <AlertDescription class="text-xs">
                            Unggah berkas SK Direktur terlebih dahulu pada
                            langkah 1 agar kasus dapat ditutup ke status
                            <strong>Selesai</strong>.
                        </AlertDescription>
                    </Alert>

                    <div class="space-y-1.5">
                        <Label for="pelaksanaan_sanksi">
                            Catatan Pelaksanaan Sanksi
                        </Label>
                        <textarea
                            id="pelaksanaan_sanksi"
                            v-model="closeForm.pelaksanaan_sanksi"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            placeholder="Contoh: SK Direktur telah diserahkan kepada terlapor, orang tua, dan jurusan terkait..."
                            required
                        />
                        <InputError
                            :message="closeForm.errors.pelaksanaan_sanksi"
                        />
                    </div>

                    <div class="space-y-1.5 sm:max-w-xs">
                        <Label for="sanksi_terlaksana_pada">
                            Tanggal Pelaksanaan Sanksi
                        </Label>
                        <Input
                            id="sanksi_terlaksana_pada"
                            v-model="closeForm.sanksi_terlaksana_pada"
                            type="date"
                        />
                        <InputError
                            :message="closeForm.errors.sanksi_terlaksana_pada"
                        />
                    </div>

                    <InputError :message="closeForm.errors.file_sk" />
                    <InputError :message="closeStatusError" />

                    <div class="flex justify-end">
                        <Button
                            type="submit"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                            :disabled="closeForm.processing || !canSubmitClose"
                        >
                            <Lock class="mr-1.5 size-4" />
                            {{
                                closeForm.processing
                                    ? 'Menutup Kasus...'
                                    : 'Tutup Kasus (Selesai)'
                            }}
                        </Button>
                    </div>
                </form>
            </template>
        </CardContent>
    </Card>
</template>
