<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { store, update } from '@/routes/master/kriteria';
import type {
    KategoriAturan,
    KriteriaPelanggaran,
    TingkatPelanggaran,
} from '@/types/models';

export interface SelectOption<T extends string = string> {
    value: T;
    label: string;
}

const props = defineProps<{
    open: boolean;
    editing: KriteriaPelanggaran | null;
    kategoriOptions: SelectOption<KategoriAturan>[];
    tingkatOptions: SelectOption<TingkatPelanggaran>[];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const isEditing = computed(() => props.editing !== null);

const kriteriaForm = useForm<{
    kode: string;
    kategori_aturan: KategoriAturan;
    nama_pelanggaran: string;
    tingkat: TingkatPelanggaran;
    dokumen_sumber: string;
    pasal: string;
    tautan_resmi: string;
    deskripsi: string;
    sanksi_minimal: string;
    sanksi_maksimal: string;
    sanksi_acuan: string;
}>({
    kode: '',
    kategori_aturan: 'kedisiplinan',
    nama_pelanggaran: '',
    tingkat: 'ringan',
    dokumen_sumber: '',
    pasal: '',
    tautan_resmi: '',
    deskripsi: '',
    sanksi_minimal: '',
    sanksi_maksimal: '',
    sanksi_acuan: '',
});

watch(
    () => [props.open, props.editing] as const,
    ([isOpen, item]) => {
        if (!isOpen) {
            return;
        }

        kriteriaForm.clearErrors();

        if (item) {
            kriteriaForm.kode = item.kode;
            kriteriaForm.kategori_aturan = item.kategori_aturan;
            kriteriaForm.nama_pelanggaran = item.nama_pelanggaran;
            kriteriaForm.tingkat = item.tingkat;
            kriteriaForm.dokumen_sumber = item.dokumen_sumber;
            kriteriaForm.pasal = item.pasal;
            kriteriaForm.tautan_resmi = item.tautan_resmi ?? '';
            kriteriaForm.deskripsi = item.deskripsi;
            kriteriaForm.sanksi_minimal = item.sanksi_minimal;
            kriteriaForm.sanksi_maksimal = item.sanksi_maksimal;
            kriteriaForm.sanksi_acuan = item.sanksi_acuan ?? '';
        } else {
            kriteriaForm.reset();
        }
    },
    { immediate: true },
);

function closeDialog(): void {
    emit('update:open', false);
}

function submit(): void {
    if (props.editing) {
        kriteriaForm.put(update.url(props.editing.id), {
            preserveScroll: true,
            onSuccess: () => closeDialog(),
        });

        return;
    }

    kriteriaForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => closeDialog(),
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? `Terbitkan Versi Baru (${editing?.kode} — v${(editing?.versi ?? 1) + 1})`
                            : 'Tambah Kriteria Pelanggaran Baru'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Lengkapi dasar peraturan resmi Polban dan rentang sanksi
                    sesuai aturan BR-07.
                </DialogDescription>
            </DialogHeader>

            <Alert v-if="isEditing" class="border-amber-500/40 bg-amber-500/10">
                <AlertDescription class="text-xs leading-relaxed">
                    <strong>Soft-Versioning (BR-07):</strong> Versi lama ({{
                        editing?.kode
                    }}
                    v{{ editing?.versi }}) akan otomatis diubah menjadi
                    <strong>Arsip</strong> agar kasus lama tetap merujuk aturan
                    saat kejadian, dan versi baru v{{
                        (editing?.versi ?? 1) + 1
                    }}
                    menjadi aktif.
                </AlertDescription>
            </Alert>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="kode">Kode Kriteria</Label>
                        <Input
                            id="kode"
                            v-model="kriteriaForm.kode"
                            :disabled="isEditing"
                            placeholder="Contoh: AKD-01"
                            maxlength="30"
                        />
                        <InputError :message="kriteriaForm.errors.kode" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="kategori_aturan">Kategori Peraturan</Label>
                        <select
                            id="kategori_aturan"
                            v-model="kriteriaForm.kategori_aturan"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option
                                v-for="opt in kategoriOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <InputError
                            :message="kriteriaForm.errors.kategori_aturan"
                        />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="space-y-1.5 sm:col-span-2">
                        <Label for="nama_pelanggaran">Nama Pelanggaran</Label>
                        <Input
                            id="nama_pelanggaran"
                            v-model="kriteriaForm.nama_pelanggaran"
                            placeholder="Contoh: Pemalsuan Dokumen / Tanda Tangan"
                        />
                        <InputError
                            :message="kriteriaForm.errors.nama_pelanggaran"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="tingkat">Tingkat Default</Label>
                        <select
                            id="tingkat"
                            v-model="kriteriaForm.tingkat"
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
                        <InputError :message="kriteriaForm.errors.tingkat" />
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="dokumen_sumber">Dokumen Sumber</Label>
                        <Input
                            id="dokumen_sumber"
                            v-model="kriteriaForm.dokumen_sumber"
                            placeholder="Contoh: Peraturan Akademik Polban 2025"
                        />
                        <InputError
                            :message="kriteriaForm.errors.dokumen_sumber"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="pasal">Dasar Pasal</Label>
                        <Input
                            id="pasal"
                            v-model="kriteriaForm.pasal"
                            placeholder="Contoh: Pasal 24 Ayat (2)"
                        />
                        <InputError :message="kriteriaForm.errors.pasal" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="tautan_resmi"
                        >Tautan Dokumen Resmi (Opsional)</Label
                    >
                    <Input
                        id="tautan_resmi"
                        v-model="kriteriaForm.tautan_resmi"
                        type="url"
                        placeholder="Masukkan tautan dokumen resmi Polban"
                    />
                    <InputError :message="kriteriaForm.errors.tautan_resmi" />
                </div>

                <div class="space-y-1.5">
                    <Label for="deskripsi"
                        >Deskripsi / Contoh Pelanggaran</Label
                    >
                    <textarea
                        id="deskripsi"
                        v-model="kriteriaForm.deskripsi"
                        rows="2"
                        class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        placeholder="Jelaskan ruang lingkup pelanggaran..."
                    />
                    <InputError :message="kriteriaForm.errors.deskripsi" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="sanksi_minimal">Sanksi Minimal</Label>
                        <textarea
                            id="sanksi_minimal"
                            v-model="kriteriaForm.sanksi_minimal"
                            rows="2"
                            class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            placeholder="Contoh: Skorsing 1 semester (huruf e)"
                        />
                        <InputError
                            :message="kriteriaForm.errors.sanksi_minimal"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="sanksi_maksimal">Sanksi Maksimal</Label>
                        <textarea
                            id="sanksi_maksimal"
                            v-model="kriteriaForm.sanksi_maksimal"
                            rows="2"
                            class="flex w-full rounded-md border border-input bg-background px-3 py-2 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                            placeholder="Contoh: Diberhentikan permanen / DO (huruf f)"
                        />
                        <InputError
                            :message="kriteriaForm.errors.sanksi_maksimal"
                        />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="sanksi_acuan"
                        >Catatan Acuan Tambahan (Opsional)</Label
                    >
                    <Input
                        id="sanksi_acuan"
                        v-model="kriteriaForm.sanksi_acuan"
                        placeholder="Contoh: Koordinasi dengan Kajur untuk sanksi huruf a–d"
                    />
                    <InputError :message="kriteriaForm.errors.sanksi_acuan" />
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="closeDialog"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="kriteriaForm.processing">
                        {{
                            kriteriaForm.processing
                                ? 'Menyimpan...'
                                : isEditing
                                  ? 'Terbitkan Versi Baru'
                                  : 'Simpan Kriteria'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
