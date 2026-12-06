<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { store, update } from '@/routes/master/anggota-komdis';
import type { AnggotaKomdis, JenisAnggotaKomdis, Jurusan } from '@/types';

export interface SelectOption<T extends string = string> {
    value: T;
    label: string;
}

export interface AnggotaUserItem {
    id: number;
    name: string;
    email: string;
    nim_nip: string | null;
}

export interface AnggotaKomdisItem extends AnggotaKomdis {
    user?: AnggotaUserItem | null;
}

const props = defineProps<{
    open: boolean;
    editing: AnggotaKomdisItem | null;
    jurusanList: Jurusan[];
    availableUsers: AnggotaUserItem[];
    jenisOptions: SelectOption<JenisAnggotaKomdis>[];
}>();

const emit = defineEmits<{
    (e: 'update:open', value: boolean): void;
}>();

const isEditing = computed(() => props.editing !== null);
const hasAvailableUsers = computed(() => props.availableUsers.length > 0);

const anggotaForm = useForm<{
    create_user: boolean;
    user_id: string;
    name: string;
    email: string;
    nim_nip: string;
    password: string;
    jenis: JenisAnggotaKomdis;
    jurusan_id: string;
    jabatan: string;
    is_penanggung_jawab: boolean;
}>({
    create_user: false,
    user_id: '',
    name: '',
    email: '',
    nim_nip: '',
    password: '',
    jenis: 'jurusan',
    jurusan_id: '',
    jabatan: '',
    is_penanggung_jawab: false,
});

watch(
    () => [props.open, props.editing] as const,
    ([isOpen, item]) => {
        if (!isOpen) {
            return;
        }

        anggotaForm.clearErrors();

        if (item) {
            anggotaForm.create_user = false;
            anggotaForm.user_id = String(item.user_id);
            anggotaForm.name = item.user?.name ?? '';
            anggotaForm.email = item.user?.email ?? '';
            anggotaForm.nim_nip = item.user?.nim_nip ?? '';
            anggotaForm.password = '';
            anggotaForm.jenis = item.jenis;
            anggotaForm.jurusan_id = item.jurusan_id
                ? String(item.jurusan_id)
                : '';
            anggotaForm.jabatan = item.jabatan;
            anggotaForm.is_penanggung_jawab = item.is_penanggung_jawab;
        } else {
            anggotaForm.reset();
            anggotaForm.create_user = !hasAvailableUsers.value;
            anggotaForm.user_id = props.availableUsers[0]
                ? String(props.availableUsers[0].id)
                : '';
        }
    },
    { immediate: true },
);

function closeDialog(): void {
    emit('update:open', false);
}

function submit(): void {
    if (props.editing) {
        anggotaForm.put(update.url(props.editing.id), {
            preserveScroll: true,
            onSuccess: () => closeDialog(),
        });

        return;
    }

    anggotaForm.post(store.url(), {
        preserveScroll: true,
        onSuccess: () => closeDialog(),
    });
}
</script>

<template>
    <Dialog :open="open" @update:open="emit('update:open', $event)">
        <DialogContent class="max-h-[90vh] overflow-y-auto sm:max-w-xl">
            <DialogHeader>
                <DialogTitle>
                    {{
                        isEditing
                            ? `Kelola Anggota (${editing?.user?.name ?? 'Komdis'})`
                            : 'Tambah Anggota Komdis'
                    }}
                </DialogTitle>
                <DialogDescription>
                    Atur kedudukan anggota Komdis Pusat serta pemetaan dosen
                    perwakilan jurusan untuk koordinasi ke Kajur.
                </DialogDescription>
            </DialogHeader>

            <form class="space-y-4" @submit.prevent="submit">
                <!-- Mode akun baru vs akun existing saat tambah -->
                <div v-if="!isEditing" class="space-y-3 rounded-lg border p-3">
                    <div
                        v-if="hasAvailableUsers"
                        class="flex flex-wrap gap-2 text-xs"
                    >
                        <Button
                            type="button"
                            size="sm"
                            :variant="
                                !anggotaForm.create_user ? 'default' : 'outline'
                            "
                            @click="anggotaForm.create_user = false"
                        >
                            Pilih Akun Komdis Pusat
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            :variant="
                                anggotaForm.create_user ? 'default' : 'outline'
                            "
                            @click="anggotaForm.create_user = true"
                        >
                            Buat Akun Komdis Baru
                        </Button>
                    </div>

                    <div
                        v-if="!anggotaForm.create_user && hasAvailableUsers"
                        class="space-y-1.5"
                    >
                        <Label for="user_id"
                            >Akun Pengguna (Role Komdis Pusat)</Label
                        >
                        <select
                            id="user_id"
                            v-model="anggotaForm.user_id"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option
                                v-for="u in availableUsers"
                                :key="u.id"
                                :value="String(u.id)"
                            >
                                {{ u.name }} ({{ u.email }})
                            </option>
                        </select>
                        <InputError :message="anggotaForm.errors.user_id" />
                    </div>

                    <div v-else class="space-y-3">
                        <p class="text-xs text-muted-foreground">
                            Akun baru otomatis diberi role
                            <strong>Komdis Pusat</strong>.
                        </p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="name">Nama Lengkap</Label>
                                <Input
                                    id="name"
                                    v-model="anggotaForm.name"
                                    placeholder="Nama dosen / anggota"
                                />
                                <InputError
                                    :message="anggotaForm.errors.name"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="nim_nip"
                                    >NIP / ID Pegawai (Opsional)</Label
                                >
                                <Input
                                    id="nim_nip"
                                    v-model="anggotaForm.nim_nip"
                                    placeholder="Contoh: 198501012015041001"
                                />
                                <InputError
                                    :message="anggotaForm.errors.nim_nip"
                                />
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <Label for="email">Email Kampus</Label>
                                <Input
                                    id="email"
                                    v-model="anggotaForm.email"
                                    type="email"
                                    placeholder="nama@polban.ac.id"
                                />
                                <InputError
                                    :message="anggotaForm.errors.email"
                                />
                            </div>
                            <div class="space-y-1.5">
                                <Label for="password">Kata Sandi Awal</Label>
                                <Input
                                    id="password"
                                    v-model="anggotaForm.password"
                                    type="password"
                                    placeholder="Minimal 8 karakter"
                                />
                                <InputError
                                    :message="anggotaForm.errors.password"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <Label for="jenis">Kedudukan</Label>
                        <select
                            id="jenis"
                            v-model="anggotaForm.jenis"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option
                                v-for="opt in jenisOptions"
                                :key="opt.value"
                                :value="opt.value"
                            >
                                {{ opt.label }}
                            </option>
                        </select>
                        <InputError :message="anggotaForm.errors.jenis" />
                    </div>

                    <div class="space-y-1.5">
                        <Label for="jurusan_id">
                            Perwakilan Jurusan
                            {{
                                anggotaForm.jenis === 'jurusan'
                                    ? '(Wajib)'
                                    : '(Opsional)'
                            }}
                        </Label>
                        <select
                            id="jurusan_id"
                            v-model="anggotaForm.jurusan_id"
                            class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <option value="">— Lintas Jurusan / Pusat —</option>
                            <option
                                v-for="jur in jurusanList"
                                :key="jur.id"
                                :value="String(jur.id)"
                            >
                                {{ jur.kode }} — {{ jur.nama }}
                            </option>
                        </select>
                        <InputError :message="anggotaForm.errors.jurusan_id" />
                    </div>
                </div>

                <div class="space-y-1.5">
                    <Label for="jabatan">Jabatan</Label>
                    <Input
                        id="jabatan"
                        v-model="anggotaForm.jabatan"
                        placeholder="Contoh: Perwakilan Jurusan JTE / Sekretaris Komdis"
                    />
                    <InputError :message="anggotaForm.errors.jabatan" />
                </div>

                <div class="flex items-center gap-2.5 pt-1">
                    <Checkbox
                        id="is_penanggung_jawab"
                        :model-value="anggotaForm.is_penanggung_jawab"
                        @update:model-value="
                            anggotaForm.is_penanggung_jawab = Boolean($event)
                        "
                    />
                    <Label
                        for="is_penanggung_jawab"
                        class="cursor-pointer font-normal"
                    >
                        Tunjuk sebagai Penanggung Jawab (PJ) penanganan kasus
                    </Label>
                </div>

                <DialogFooter class="gap-2 pt-2">
                    <Button
                        type="button"
                        variant="outline"
                        @click="closeDialog"
                    >
                        Batal
                    </Button>
                    <Button type="submit" :disabled="anggotaForm.processing">
                        {{
                            anggotaForm.processing
                                ? 'Menyimpan...'
                                : isEditing
                                  ? 'Simpan Perubahan'
                                  : 'Tambah Anggota'
                        }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
