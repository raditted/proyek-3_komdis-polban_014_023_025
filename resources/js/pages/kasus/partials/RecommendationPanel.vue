<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    History,
    Scale,
    Send,
    XCircle,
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
import { Label } from '@/components/ui/label';
import { store as storeRekomendasi } from '@/routes/kasus/rekomendasi';
import type {
    KriteriaPelanggaran,
    Laporan,
    LuasDampak,
    TingkatPelanggaran,
} from '@/types';

const props = defineProps<{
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

const luasDampakOptions: Array<{
    value: LuasDampak;
    label: string;
    defaultTingkat: TingkatPelanggaran;
}> = [
    {
        value: 'organisasi_mahasiswa',
        label: 'Organisasi Mahasiswa (Ringan)',
        defaultTingkat: 'ringan',
    },
    {
        value: 'keluarga_besar_polban',
        label: 'Keluarga Besar Mahasiswa Polban (Sedang)',
        defaultTingkat: 'sedang',
    },
    {
        value: 'polban_dan_negara',
        label: 'Polban dan Negara (Berat)',
        defaultTingkat: 'berat',
    },
];

const tingkatOptions: Array<{ value: TingkatPelanggaran; label: string }> = [
    { value: 'ringan', label: 'Ringan' },
    { value: 'sedang', label: 'Sedang' },
    { value: 'berat', label: 'Berat' },
];

const initialKriteriaId = props.rekomendasi?.kriteria_ditetapkan_id
    ? String(props.rekomendasi.kriteria_ditetapkan_id)
    : props.kriteriaAktif[0]
      ? String(props.kriteriaAktif[0].id)
      : '';

const form = useForm<{
    kriteria_ditetapkan_id: string;
    luas_dampak: LuasDampak;
    tingkat_ditetapkan: TingkatPelanggaran;
    dasar_penetapan: string;
    rekomendasi_sanksi: string;
}>({
    kriteria_ditetapkan_id: initialKriteriaId,
    luas_dampak:
        (props.rekomendasi?.luas_dampak as LuasDampak | undefined) ??
        'keluarga_besar_polban',
    tingkat_ditetapkan:
        (props.rekomendasi?.tingkat_ditetapkan as
            | TingkatPelanggaran
            | undefined) ?? 'sedang',
    dasar_penetapan:
        typeof props.rekomendasi?.dasar_penetapan === 'string'
            ? props.rekomendasi.dasar_penetapan
            : '',
    rekomendasi_sanksi:
        typeof props.rekomendasi?.rekomendasi_sanksi === 'string'
            ? props.rekomendasi.rekomendasi_sanksi
            : '',
});

const hasInvestigasiLog = computed(() =>
    props.catatanInvestigasi.some((item) =>
        ['wawancara_terlapor', 'wawancara_saksi', 'data_pendukung'].includes(
            String(item.jenis_catatan ?? ''),
        ),
    ),
);

const hasPembelaanOrTwoSummons = computed(() => {
    const hasPembelaan = props.catatanInvestigasi.some(
        (item) => item.jenis_catatan === 'pembelaan_terlapor',
    );
    const unattendedCount = props.catatanInvestigasi.filter(
        (item) =>
            item.jenis_catatan === 'pemanggilan_tertulis' &&
            item.dihadiri === false,
    ).length;

    return hasPembelaan || unattendedCount >= 2;
});

const syaratTerpenuhi = computed(
    () =>
        props.laporan.status === 'dalam_investigasi' &&
        hasInvestigasiLog.value &&
        hasPembelaanOrTwoSummons.value,
);

const selectedKriteria = computed(() =>
    props.kriteriaAktif.find(
        (item) => String(item.id) === form.kriteria_ditetapkan_id,
    ),
);

const catatanDirektur = computed(() =>
    typeof props.rekomendasi?.catatan_direktur === 'string' &&
    props.rekomendasi.catatan_direktur.trim() !== ''
        ? props.rekomendasi.catatan_direktur
        : null,
);

function onLuasDampakChange(): void {
    const matched = luasDampakOptions.find(
        (item) => item.value === form.luas_dampak,
    );

    if (matched) {
        form.tingkat_ditetapkan = matched.defaultTingkat;
    }
}

function submitRekomendasi(): void {
    form.post(storeRekomendasi.url(props.laporan.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Card class="border-indigo-200 dark:border-indigo-800">
        <CardHeader class="pb-3">
            <CardTitle class="flex items-center gap-2 text-base">
                <Scale class="size-4 text-indigo-600" />
                Penetapan Tingkat &amp; Rekomendasi Sanksi ({{
                    laporan.nomor_laporan
                }})
            </CardTitle>
            <CardDescription>
                Tetapkan kriteria aktif, luas dampak (BR-08), serta 1
                rekomendasi sanksi terberat untuk diajukan kepada Direktur.
            </CardDescription>
        </CardHeader>

        <CardContent class="space-y-4">
            <!-- Catatan Revisi Direktur (jika sebelumnya ditolak — AC-27) -->
            <Alert
                v-if="catatanDirektur"
                class="border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100"
            >
                <AlertCircle class="size-4" />
                <AlertTitle>Catatan Revisi dari Direktur</AlertTitle>
                <AlertDescription>{{ catatanDirektur }}</AlertDescription>
            </Alert>

            <!-- Riwayat Putusan Terdahulu Terlapor (AC-32 & BR-01) -->
            <div class="rounded-lg border bg-muted/30 p-3 text-xs">
                <p
                    class="flex items-center gap-1.5 font-semibold text-foreground"
                >
                    <History class="size-3.5" />
                    Riwayat Putusan Terdahulu Terlapor ({{
                        riwayatPutusanTerlapor.length
                    }})
                </p>
                <p
                    v-if="riwayatPutusanTerlapor.length === 0"
                    class="mt-1 text-muted-foreground"
                >
                    Belum ada riwayat putusan pelanggaran terdahulu yang
                    tercatat untuk mahasiswa terlapor ini.
                </p>
                <ul v-else class="mt-2 space-y-1.5">
                    <li
                        v-for="item in riwayatPutusanTerlapor"
                        :key="String(item.id)"
                        class="flex flex-wrap items-center justify-between gap-2 rounded border bg-background px-2.5 py-1.5"
                    >
                        <span class="font-mono font-medium">
                            {{ item.nomor_laporan }}
                        </span>
                        <span class="text-muted-foreground">
                            TA {{ item.tahun_akademik }}
                        </span>
                        <Badge variant="outline" class="text-[11px]">
                            {{ item.status }}
                        </Badge>
                    </li>
                </ul>
            </div>

            <!-- Indikator Syarat BR-03 & BR-09 -->
            <div
                class="grid gap-2 rounded-lg border p-3 text-xs sm:grid-cols-2"
            >
                <div class="flex items-center gap-2">
                    <CheckCircle2
                        v-if="hasInvestigasiLog"
                        class="size-4 shrink-0 text-emerald-600"
                    />
                    <XCircle v-else class="size-4 shrink-0 text-red-500" />
                    <span>
                        <strong>BR-03:</strong> Minimal 1 catatan wawancara /
                        data pendukung
                    </span>
                </div>
                <div class="flex items-center gap-2">
                    <CheckCircle2
                        v-if="hasPembelaanOrTwoSummons"
                        class="size-4 shrink-0 text-emerald-600"
                    />
                    <XCircle v-else class="size-4 shrink-0 text-red-500" />
                    <span>
                        <strong>BR-09:</strong> Pembelaan terlapor atau 2x
                        pemanggilan tak dihadiri
                    </span>
                </div>
            </div>

            <form class="space-y-4" @submit.prevent="submitRekomendasi">
                <div class="space-y-1.5">
                    <Label for="kriteria_ditetapkan_id">
                        Kriteria Pelanggaran yang Ditetapkan (Aktif)
                        <span class="text-red-600">*</span>
                    </Label>
                    <select
                        id="kriteria_ditetapkan_id"
                        v-model="form.kriteria_ditetapkan_id"
                        class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        required
                    >
                        <option
                            v-for="kriteria in kriteriaAktif"
                            :key="kriteria.id"
                            :value="String(kriteria.id)"
                        >
                            [{{ kriteria.kode }}]
                            {{ kriteria.nama_pelanggaran }} ({{
                                kriteria.pasal
                            }})
                        </option>
                    </select>
                    <InputError :message="form.errors.kriteria_ditetapkan_id" />
                </div>

                <div
                    v-if="selectedKriteria"
                    class="rounded-lg border bg-muted/20 p-3 text-xs text-muted-foreground"
                >
                    <p class="font-medium text-foreground">
                        Acuan Rentang Sanksi ({{ selectedKriteria.pasal }}):
                    </p>
                    <p class="mt-1">
                        Minimal: {{ selectedKriteria.sanksi_minimal }}
                    </p>
                    <p>Maksimal: {{ selectedKriteria.sanksi_maksimal }}</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="luas_dampak">
                            Luas Dampak (BR-08)
                            <span class="text-red-600">*</span>
                        </Label>
                        <select
                            id="luas_dampak"
                            v-model="form.luas_dampak"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            @change="onLuasDampakChange"
                        >
                            <option
                                v-for="opt in luasDampakOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.luas_dampak" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="tingkat_ditetapkan">
                            Tingkat Pelanggaran
                            <span class="text-red-600">*</span>
                        </Label>
                        <select
                            id="tingkat_ditetapkan"
                            v-model="form.tingkat_ditetapkan"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option
                                v-for="opt in tingkatOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <InputError :message="form.errors.tingkat_ditetapkan" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="dasar_penetapan">
                        Dasar Penetapan &amp; Pertimbangan
                        <span class="text-red-600">*</span>
                    </Label>
                    <textarea
                        id="dasar_penetapan"
                        v-model="form.dasar_penetapan"
                        rows="3"
                        placeholder="Jelaskan fakta investigasi, pertimbangan pemberatan/peringanan, dan dasar pasal..."
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        required
                    />
                    <InputError :message="form.errors.dasar_penetapan" />
                </div>

                <div class="space-y-1.5">
                    <Label for="rekomendasi_sanksi">
                        1 Rekomendasi Sanksi Terberat untuk Direktur
                        <span class="text-red-600">*</span>
                    </Label>
                    <textarea
                        id="rekomendasi_sanksi"
                        v-model="form.rekomendasi_sanksi"
                        rows="3"
                        placeholder="Tuliskan 1 rekomendasi sanksi terberat (sanksi e–h) yang diusulkan ke Direktur..."
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        required
                    />
                    <InputError :message="form.errors.rekomendasi_sanksi" />
                </div>

                <InputError
                    :message="
                        (form.errors as Record<string, string>)
                            .catatan_investigasi ||
                        (form.errors as Record<string, string>).pembelaan ||
                        (form.errors as Record<string, string>).status
                    "
                />

                <div class="flex justify-end">
                    <Button
                        type="submit"
                        class="bg-indigo-600 text-white hover:bg-indigo-700"
                        :disabled="!syaratTerpenuhi || form.processing"
                    >
                        <Send class="mr-2 size-4" />
                        {{
                            form.processing
                                ? 'Mengirim...'
                                : 'Kirim Rekomendasi ke Direktur'
                        }}
                    </Button>
                </div>
            </form>
        </CardContent>
    </Card>
</template>
