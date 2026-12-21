<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, PlayCircle, XCircle } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { reject, startInvestigation } from '@/routes/kasus';
import type { AnggotaKomdis, Laporan } from '@/types';

export interface AnggotaKomdisOption extends AnggotaKomdis {
    user?: {
        id: number;
        name: string;
    } | null;
}

const props = defineProps<{
    laporan: Pick<
        Laporan,
        | 'id'
        | 'nomor_laporan'
        | 'status'
        | 'checklist_verifikasi'
        | 'catatan_verifikasi'
        | 'alasan_penolakan'
    >;
    anggotaKomdis: AnggotaKomdisOption[];
}>();

const activeMode = ref<'investigate' | 'reject'>('investigate');
const canProcess = computed(() => props.laporan.status === 'diajukan');

const initialChecklist = {
    identitas_pelapor_valid: Boolean(
        props.laporan.checklist_verifikasi?.identitas_pelapor_valid ?? false,
    ),
    bukti_awal_memadai: Boolean(
        props.laporan.checklist_verifikasi?.bukti_awal_memadai ?? false,
    ),
    ranah_komdis_pusat: Boolean(
        props.laporan.checklist_verifikasi?.ranah_komdis_pusat ?? false,
    ),
};

const startForm = useForm<{
    pj_komdis_id: string;
    catatan_verifikasi: string;
    checklist_verifikasi: Record<string, boolean>;
}>({
    pj_komdis_id: props.anggotaKomdis[0]
        ? String(props.anggotaKomdis[0].id)
        : '',
    catatan_verifikasi: props.laporan.catatan_verifikasi ?? '',
    checklist_verifikasi: { ...initialChecklist },
});

const rejectForm = useForm<{
    alasan_penolakan: string;
    catatan_verifikasi: string;
    checklist_verifikasi: Record<string, boolean>;
}>({
    alasan_penolakan: props.laporan.alasan_penolakan ?? '',
    catatan_verifikasi: props.laporan.catatan_verifikasi ?? '',
    checklist_verifikasi: { ...initialChecklist },
});

function updateChecklist(key: string, value: boolean): void {
    startForm.checklist_verifikasi[key] = value;
    rejectForm.checklist_verifikasi[key] = value;
}

function submitStart(): void {
    startForm.post(startInvestigation.url(props.laporan.id), {
        preserveScroll: true,
    });
}

function submitReject(): void {
    rejectForm.post(reject.url(props.laporan.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Card v-if="canProcess" class="border-primary/25">
        <CardHeader class="pb-3">
            <CardTitle class="text-base">
                Penapisan Awal Laporan ({{ laporan.nomor_laporan }})
            </CardTitle>
            <CardDescription>
                Pilih tindak lanjut untuk laporan berstatus
                <strong>Diajukan</strong>: teruskan ke investigasi Komdis Pusat
                (sanksi huruf e–h) atau tolak / alihkan ke Kajur (sanksi huruf
                a–d atau tidak berdasar).
            </CardDescription>
        </CardHeader>

        <CardContent class="space-y-5">
            <!-- Daftar Periksa Penapisan Awal -->
            <div class="space-y-2.5 rounded-lg border bg-muted/30 p-3.5">
                <p
                    class="text-xs font-semibold tracking-wide text-muted-foreground uppercase"
                >
                    Daftar Periksa Penapisan Awal (Opsional)
                </p>
                <div class="space-y-2">
                    <div class="flex items-start gap-2.5">
                        <Checkbox
                            id="check_identitas"
                            :model-value="
                                startForm.checklist_verifikasi
                                    .identitas_pelapor_valid
                            "
                            @update:model-value="
                                updateChecklist(
                                    'identitas_pelapor_valid',
                                    Boolean($event),
                                )
                            "
                        />
                        <Label
                            for="check_identitas"
                            class="cursor-pointer text-sm leading-snug font-normal"
                        >
                            Identitas dan nomor HP pelapor valid serta dapat
                            dihubungi untuk konfirmasi.
                        </Label>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <Checkbox
                            id="check_bukti"
                            :model-value="
                                startForm.checklist_verifikasi
                                    .bukti_awal_memadai
                            "
                            @update:model-value="
                                updateChecklist(
                                    'bukti_awal_memadai',
                                    Boolean($event),
                                )
                            "
                        />
                        <Label
                            for="check_bukti"
                            class="cursor-pointer text-sm leading-snug font-normal"
                        >
                            Berkas bukti awal relevan dan layak ditindaklanjuti
                            (mis. telah dikonfirmasi ke penerbit dokumen).
                        </Label>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <Checkbox
                            id="check_ranah"
                            :model-value="
                                startForm.checklist_verifikasi
                                    .ranah_komdis_pusat
                            "
                            @update:model-value="
                                updateChecklist(
                                    'ranah_komdis_pusat',
                                    Boolean($event),
                                )
                            "
                        />
                        <Label
                            for="check_ranah"
                            class="cursor-pointer text-sm leading-snug font-normal"
                        >
                            Dugaan termasuk ranah Komdis Pusat &amp; Direktur
                            (sanksi e–h, bukan a–d ranah Kajur).
                        </Label>
                    </div>
                </div>
            </div>

            <!-- Pilihan Aksi -->
            <div class="grid gap-2 sm:grid-cols-2">
                <Button
                    type="button"
                    :variant="
                        activeMode === 'investigate' ? 'default' : 'outline'
                    "
                    class="justify-start gap-2"
                    @click="activeMode = 'investigate'"
                >
                    <CheckCircle2 class="size-4" />
                    Tunjuk PJ &amp; Mulai Investigasi
                </Button>
                <Button
                    type="button"
                    :variant="
                        activeMode === 'reject' ? 'destructive' : 'outline'
                    "
                    class="justify-start gap-2"
                    @click="activeMode = 'reject'"
                >
                    <XCircle class="size-4" />
                    Tolak / Alihkan ke Kajur
                </Button>
            </div>

            <!-- Form 1: Mulai Investigasi -->
            <form
                v-if="activeMode === 'investigate'"
                class="space-y-4 rounded-lg border p-4"
                @submit.prevent="submitStart"
            >
                <div class="space-y-1.5">
                    <Label for="pj_komdis_id"
                        >Penanggung Jawab Investigasi</Label
                    >
                    <select
                        id="pj_komdis_id"
                        v-model="startForm.pj_komdis_id"
                        class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <option value="" disabled>
                            Pilih anggota Komdis sebagai PJ
                        </option>
                        <option
                            v-for="anggota in anggotaKomdis"
                            :key="anggota.id"
                            :value="String(anggota.id)"
                        >
                            {{ anggota.user?.name ?? 'Anggota Komdis' }} —
                            {{ anggota.jabatan }}
                            {{
                                anggota.jurusan
                                    ? `(${anggota.jurusan.kode})`
                                    : '(Pusat)'
                            }}
                        </option>
                    </select>
                    <InputError :message="startForm.errors.pj_komdis_id" />
                </div>

                <div class="space-y-1.5">
                    <Label for="start_catatan_verifikasi"
                        >Catatan Penapisan Awal (Opsional)</Label
                    >
                    <textarea
                        id="start_catatan_verifikasi"
                        v-model="startForm.catatan_verifikasi"
                        rows="3"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        placeholder="Ringkasan pemeriksaan awal atau arahan untuk PJ investigasi..."
                    />
                    <InputError
                        :message="startForm.errors.catatan_verifikasi"
                    />
                </div>

                <div class="flex justify-end">
                    <Button type="submit" :disabled="startForm.processing">
                        <PlayCircle class="mr-2 size-4" />
                        {{
                            startForm.processing
                                ? 'Memproses...'
                                : 'Mulai Investigasi'
                        }}
                    </Button>
                </div>
            </form>

            <!-- Form 2: Tolak / Alihkan ke Kajur -->
            <form
                v-else
                class="space-y-4 rounded-lg border border-destructive/30 p-4"
                @submit.prevent="submitReject"
            >
                <Alert variant="destructive">
                    <AlertTriangle class="size-4" />
                    <AlertTitle class="text-sm font-semibold">
                        Status Final (BR-05)
                    </AlertTitle>
                    <AlertDescription class="text-xs">
                        Laporan yang ditolak atau dialihkan ke Kajur akan
                        berubah menjadi status final <strong>Ditolak</strong>
                        dan tidak dihitung dalam rekap kasus. Alasan penolakan
                        wajib diisi.
                    </AlertDescription>
                </Alert>

                <div class="space-y-1.5">
                    <Label for="alasan_penolakan"
                        >Alasan Penolakan / Pengalihan ke Kajur</Label
                    >
                    <textarea
                        id="alasan_penolakan"
                        v-model="rejectForm.alasan_penolakan"
                        rows="3"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        placeholder="Contoh: Termasuk sanksi huruf a–d, ditangani langsung oleh Ketua Jurusan..."
                    />
                    <InputError :message="rejectForm.errors.alasan_penolakan" />
                </div>

                <div class="space-y-1.5">
                    <Label for="reject_catatan_verifikasi"
                        >Catatan Tambahan (Opsional)</Label
                    >
                    <textarea
                        id="reject_catatan_verifikasi"
                        v-model="rejectForm.catatan_verifikasi"
                        rows="2"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        placeholder="Catatan koordinasi dengan pelapor atau Kajur..."
                    />
                    <InputError
                        :message="rejectForm.errors.catatan_verifikasi"
                    />
                </div>

                <div class="flex justify-end">
                    <Button
                        type="submit"
                        variant="destructive"
                        :disabled="rejectForm.processing"
                    >
                        <XCircle class="mr-2 size-4" />
                        {{
                            rejectForm.processing
                                ? 'Memproses...'
                                : 'Konfirmasi Tolak / Alihkan'
                        }}
                    </Button>
                </div>
            </form>
        </CardContent>
    </Card>
</template>
