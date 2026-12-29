<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    CheckCircle2,
    ClipboardList,
    Paperclip,
    PlusCircle,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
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
import { store as storeInvestigasi } from '@/routes/kasus/investigasi';
import type { JenisCatatanInvestigasi, Laporan } from '@/types';

const props = defineProps<{
    laporan: Pick<Laporan, 'id' | 'nomor_laporan' | 'status'>;
    catatanInvestigasi: Array<Record<string, unknown>>;
}>();

const fileInputRef = ref<HTMLInputElement | null>(null);

const jenisOptions: Array<{ value: JenisCatatanInvestigasi; label: string }> = [
    { value: 'wawancara_terlapor', label: 'Wawancara Terlapor' },
    { value: 'wawancara_saksi', label: 'Wawancara Saksi (Tanpa Akun)' },
    { value: 'pembelaan_terlapor', label: 'Pembelaan Terlapor' },
    { value: 'pemanggilan_tertulis', label: 'Pemanggilan Tertulis' },
    { value: 'data_pendukung', label: 'Data Pendukung' },
];

const form = useForm<{
    jenis_catatan: JenisCatatanInvestigasi;
    isi_catatan: string;
    dihadiri: boolean | null;
    dicatat_pada: string;
    lampiran: File | null;
}>({
    jenis_catatan: 'wawancara_terlapor',
    isi_catatan: '',
    dihadiri: null,
    dicatat_pada: '',
    lampiran: null,
});

const isPemanggilan = computed(
    () => form.jenis_catatan === 'pemanggilan_tertulis',
);

const canRecord = computed(() => props.laporan.status === 'dalam_investigasi');

const hasPembelaan = computed(() =>
    props.catatanInvestigasi.some(
        (item) => item.jenis_catatan === 'pembelaan_terlapor',
    ),
);

const unattendedSummonsCount = computed(
    () =>
        props.catatanInvestigasi.filter(
            (item) =>
                item.jenis_catatan === 'pemanggilan_tertulis' &&
                item.dihadiri === false,
        ).length,
);

function onJenisChange(): void {
    if (form.jenis_catatan === 'pemanggilan_tertulis') {
        if (form.dihadiri === null) {
            form.dihadiri = true;
        }
    } else {
        form.dihadiri = null;
    }
}

function onFileChange(event: Event): void {
    const target = event.target as HTMLInputElement | null;
    form.lampiran = target?.files?.[0] ?? null;
}

function submitCatatan(): void {
    form.post(storeInvestigasi.url(props.laporan.id), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset('isi_catatan', 'dicatat_pada', 'lampiran');
            form.dihadiri = isPemanggilan.value ? true : null;

            if (fileInputRef.value) {
                fileInputRef.value.value = '';
            }
        },
    });
}
</script>

<template>
    <Card class="border-amber-200 dark:border-amber-800">
        <CardHeader class="pb-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <CardTitle class="flex items-center gap-2 text-base">
                    <ClipboardList class="size-4 text-amber-600" />
                    Catatan Hasil Investigasi ({{ laporan.nomor_laporan }})
                </CardTitle>
                <div class="flex flex-wrap items-center gap-1.5">
                    <Badge variant="secondary" class="text-xs">
                        {{ catatanInvestigasi.length }} Catatan
                    </Badge>
                    <Badge
                        v-if="hasPembelaan || unattendedSummonsCount >= 2"
                        class="bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"
                    >
                        <CheckCircle2 class="mr-1 size-3" />
                        BR-09 Terpenuhi
                    </Badge>
                    <Badge
                        v-else
                        variant="outline"
                        class="border-amber-300 text-amber-700 dark:text-amber-300"
                    >
                        Pemanggilan Tak Hadir: {{ unattendedSummonsCount }}/2
                    </Badge>
                </div>
            </div>
            <CardDescription>
                Catat hasil wawancara terlapor, wawancara saksi (tanpa akun),
                pembelaan terlapor, pemanggilan tertulis, atau data pendukung.
            </CardDescription>
        </CardHeader>

        <CardContent>
            <form class="space-y-4" @submit.prevent="submitCatatan">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="jenis_catatan">
                            Jenis Catatan <span class="text-red-600">*</span>
                        </Label>
                        <select
                            id="jenis_catatan"
                            v-model="form.jenis_catatan"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            :disabled="!canRecord"
                            @change="onJenisChange"
                        >
                            <option
                                v-for="option in jenisOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.jenis_catatan" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="dicatat_pada">
                            Waktu Kejadian / Pencatatan (Opsional)
                        </Label>
                        <Input
                            id="dicatat_pada"
                            v-model="form.dicatat_pada"
                            type="datetime-local"
                            :disabled="!canRecord"
                        />
                        <InputError :message="form.errors.dicatat_pada" />
                    </div>
                </div>

                <div
                    v-if="isPemanggilan"
                    class="rounded-lg border border-amber-200 bg-amber-50/60 p-3 dark:border-amber-900 dark:bg-amber-950/30"
                >
                    <Label class="text-xs font-semibold">
                        Status Kehadiran Terlapor pada Pemanggilan Tertulis
                        <span class="text-red-600">*</span>
                    </Label>
                    <div class="mt-2 flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2">
                            <input
                                v-model="form.dihadiri"
                                type="radio"
                                :value="true"
                                class="size-4 accent-[#0B4EA2]"
                            />
                            <span>Hadir memenuhi panggilan</span>
                        </label>
                        <label class="flex items-center gap-2">
                            <input
                                v-model="form.dihadiri"
                                type="radio"
                                :value="false"
                                class="size-4 accent-[#0B4EA2]"
                            />
                            <span
                                >Tidak Hadir (terhitung untuk syarat
                                BR-09)</span
                            >
                        </label>
                    </div>
                    <InputError :message="form.errors.dihadiri" class="mt-1" />
                </div>

                <div class="space-y-1.5">
                    <Label for="isi_catatan">
                        Ringkasan Hasil Investigasi
                        <span class="text-red-600">*</span>
                    </Label>
                    <textarea
                        id="isi_catatan"
                        v-model="form.isi_catatan"
                        rows="4"
                        placeholder="Tuliskan ringkasan wawancara, pembelaan, pemanggilan, atau temuan data pendukung (minimal 10 karakter)..."
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        :disabled="!canRecord"
                        required
                    />
                    <InputError :message="form.errors.isi_catatan" />
                </div>

                <div class="space-y-1.5">
                    <Label for="lampiran_investigasi">
                        Lampiran Pendukung / Berkas BAP (Opsional, Maks 10 MB)
                    </Label>
                    <div class="flex items-center gap-2">
                        <Paperclip
                            class="size-4 shrink-0 text-muted-foreground"
                        />
                        <input
                            id="lampiran_investigasi"
                            ref="fileInputRef"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            class="block w-full text-xs text-muted-foreground file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-foreground hover:file:bg-muted/80"
                            :disabled="!canRecord"
                            @change="onFileChange"
                        />
                    </div>
                    <InputError :message="form.errors.lampiran" />
                </div>

                <InputError
                    :message="(form.errors as Record<string, string>).status"
                />

                <div class="flex justify-end">
                    <Button
                        type="submit"
                        class="bg-[#0B4EA2] text-white hover:bg-[#094187]"
                        :disabled="!canRecord || form.processing"
                    >
                        <PlusCircle class="mr-2 size-4" />
                        {{
                            form.processing
                                ? 'Menyimpan...'
                                : 'Simpan Catatan Investigasi'
                        }}
                    </Button>
                </div>
            </form>
        </CardContent>
    </Card>
</template>
