<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    FilePlus2,
    Lock,
    Paperclip,
    RefreshCw,
    Send,
    ShieldAlert,
    Trash2,
} from '@lucide/vue';
import { computed, ref } from 'vue';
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
import PublicLayout from '@/layouts/PublicLayout.vue';
import { home } from '@/routes';
import { store } from '@/routes/pelapor/laporan';
import type {
    JenisBukti,
    Jurusan,
    KategoriAturan,
    StatusPelapor,
    TingkatPelanggaran,
} from '@/types';

interface KriteriaOption {
    id: number;
    kode: string;
    kategori_aturan: KategoriAturan;
    nama_pelanggaran: string;
    tingkat: TingkatPelanggaran;
    pasal: string;
    dokumen_sumber: string;
}

interface SelectOption<T extends string> {
    value: T;
    label: string;
}

interface BuktiDraft {
    jenis_bukti: JenisBukti;
    file: File | null;
}

const props = defineProps<{
    jurusanList: Pick<Jurusan, 'id' | 'kode' | 'nama'>[];
    kriteriaList: KriteriaOption[];
    statusPelaporOptions: SelectOption<StatusPelapor>[];
    jenisBuktiOptions: SelectOption<JenisBukti>[];
    captchaQuestion: string;
}>();

const refreshingCaptcha = ref(false);

const form = useForm<{
    nama_pelapor: string;
    no_hp_pelapor: string;
    email_pelapor: string;
    status_pelapor: StatusPelapor;
    terlapor_nama: string;
    terlapor_nim: string;
    jurusan_id: string;
    kriteria_dugaan_id: string;
    tanggal_kejadian: string;
    uraian: string;
    penerbit_dokumen: string;
    bukti: BuktiDraft[];
    persetujuan_itikad_baik: boolean;
    captcha_jawaban: string;
}>({
    nama_pelapor: '',
    no_hp_pelapor: '',
    email_pelapor: '',
    status_pelapor: 'mahasiswa',
    terlapor_nama: '',
    terlapor_nim: '',
    jurusan_id: '',
    kriteria_dugaan_id: '',
    tanggal_kejadian: '',
    uraian: '',
    penerbit_dokumen: '',
    bukti: [],
    persetujuan_itikad_baik: false,
    captcha_jawaban: '',
});

const selectedKriteria = computed(() => {
    if (!form.kriteria_dugaan_id) {
        return null;
    }

    return (
        props.kriteriaList.find(
            (item) => String(item.id) === form.kriteria_dugaan_id,
        ) ?? null
    );
});

const todayIso = new Date().toISOString().split('T')[0];

function addBuktiRow(): void {
    if (form.bukti.length >= 5) {
        return;
    }

    form.bukti.push({
        jenis_bukti: 'dokumen',
        file: null,
    });
}

function removeBuktiRow(index: number): void {
    form.bukti.splice(index, 1);
}

function onBuktiFileChange(index: number, event: Event): void {
    const target = event.target as HTMLInputElement | null;
    const file = target?.files?.[0] ?? null;

    if (form.bukti[index]) {
        form.bukti[index].file = file;
    }
}

function refreshCaptcha(): void {
    refreshingCaptcha.value = true;
    router.reload({
        only: ['captchaQuestion'],
        onFinish: () => {
            refreshingCaptcha.value = false;
            form.captcha_jawaban = '';
        },
    });
}

function submitLaporan(): void {
    form.post(store.url(), {
        forceFormData: true,
        preserveScroll: true,
        onError: () => {
            refreshCaptcha();
        },
    });
}

function getBuktiError(
    index: number,
    field: 'jenis_bukti' | 'file',
): string | undefined {
    const key = `bukti.${index}.${field}` as keyof typeof form.errors;

    return form.errors[key];
}
</script>

<template>
    <PublicLayout>
        <Head title="Buat Laporan Pelanggaran — Komdis POLBAN" />

        <div class="mx-auto max-w-4xl space-y-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <Badge
                        variant="secondary"
                        class="bg-blue-50 text-[#0B4EA2]"
                    >
                        Pelaporan Publik Tanpa Login
                    </Badge>
                    <Badge
                        variant="outline"
                        class="border-emerald-200 bg-emerald-50 text-emerald-700"
                    >
                        <Lock class="mr-1 size-3" />
                        Identitas Pelapor Dirahasiakan
                    </Badge>
                </div>
                <h1
                    class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl"
                >
                    Formulir Pengaduan Pelanggaran Disiplin
                </h1>
                <p class="text-sm leading-relaxed text-slate-600">
                    Laporkan dugaan pelanggaran disiplin atau kode etik
                    mahasiswa Politeknik Negeri Bandung tanpa perlu login.
                    Komisi Disiplin Pusat akan menindaklanjuti laporan dan
                    menghubungi Anda melalui nomor HP yang dicantumkan.
                </p>
            </div>

            <div
                class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-sm text-slate-700"
            >
                <ShieldAlert class="mt-0.5 size-5 shrink-0 text-[#0B4EA2]" />
                <div class="space-y-1">
                    <p class="font-semibold text-slate-900">
                        Jaminan Kerahasiaan Pelapor (BR-04)
                    </p>
                    <p
                        class="text-xs leading-relaxed text-slate-600 sm:text-sm"
                    >
                        Nama, nomor HP, dan email pelapor hanya dapat diakses
                        oleh tim internal Komdis Pusat untuk keperluan
                        konfirmasi dan verifikasi. Data tersebut tidak akan
                        ditampilkan kepada terlapor maupun di halaman publik.
                    </p>
                </div>
            </div>

            <form class="space-y-6" @submit.prevent="submitLaporan">
                <Card>
                    <CardHeader>
                        <CardTitle>1. Identitas Pelapor</CardTitle>
                        <CardDescription>
                            Nomor HP aktif wajib diisi agar Komdis Pusat dapat
                            melakukan konfirmasi tindak lanjut.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <Label for="nama_pelapor">
                                Nama Lengkap Pelapor
                                <span class="text-red-600">*</span>
                            </Label>
                            <Input
                                id="nama_pelapor"
                                v-model="form.nama_pelapor"
                                type="text"
                                placeholder="Masukkan nama lengkap Anda"
                                required
                            />
                            <p
                                v-if="form.errors.nama_pelapor"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.nama_pelapor }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="status_pelapor">
                                Peran / Status Pelapor
                                <span class="text-red-600">*</span>
                            </Label>
                            <select
                                id="status_pelapor"
                                v-model="form.status_pelapor"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                required
                            >
                                <option
                                    v-for="option in statusPelaporOptions"
                                    :key="option.value"
                                    :value="option.value"
                                >
                                    {{ option.label }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.status_pelapor"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.status_pelapor }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="no_hp_pelapor">
                                Nomor HP / WhatsApp Aktif
                                <span class="text-red-600">*</span>
                            </Label>
                            <Input
                                id="no_hp_pelapor"
                                v-model="form.no_hp_pelapor"
                                type="tel"
                                placeholder="Contoh: 081234567890"
                                required
                            />
                            <p
                                v-if="form.errors.no_hp_pelapor"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.no_hp_pelapor }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="email_pelapor">
                                Email Pelapor (Opsional)
                            </Label>
                            <Input
                                id="email_pelapor"
                                v-model="form.email_pelapor"
                                type="email"
                                placeholder="nama@polban.ac.id"
                            />
                            <p
                                v-if="form.errors.email_pelapor"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.email_pelapor }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>2. Identitas Mahasiswa Terlapor</CardTitle>
                        <CardDescription>
                            Isikan identitas mahasiswa yang diduga melakukan
                            pelanggaran. NIM boleh dikosongkan apabila belum
                            diketahui.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="space-y-1.5 sm:col-span-2">
                            <Label for="terlapor_nama">
                                Nama Mahasiswa Terlapor
                                <span class="text-red-600">*</span>
                            </Label>
                            <Input
                                id="terlapor_nama"
                                v-model="form.terlapor_nama"
                                type="text"
                                placeholder="Masukkan nama lengkap terlapor"
                                required
                            />
                            <p
                                v-if="form.errors.terlapor_nama"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.terlapor_nama }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="terlapor_nim">
                                NIM Terlapor (Opsional)
                            </Label>
                            <Input
                                id="terlapor_nim"
                                v-model="form.terlapor_nim"
                                type="text"
                                placeholder="Contoh: 251511001"
                            />
                            <p
                                v-if="form.errors.terlapor_nim"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.terlapor_nim }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="jurusan_id">
                                Asal Jurusan Terlapor
                                <span class="text-red-600">*</span>
                            </Label>
                            <select
                                id="jurusan_id"
                                v-model="form.jurusan_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                required
                            >
                                <option value="" disabled>
                                    Pilih jurusan terlapor
                                </option>
                                <option
                                    v-for="jurusan in jurusanList"
                                    :key="jurusan.id"
                                    :value="String(jurusan.id)"
                                >
                                    {{ jurusan.kode }} — {{ jurusan.nama }}
                                </option>
                            </select>
                            <p
                                v-if="form.errors.jurusan_id"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.jurusan_id }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            3. Dugaan Pelanggaran &amp; Kronologi Kejadian
                        </CardTitle>
                        <CardDescription>
                            Pilih jenis pelanggaran sesuai peraturan resmi
                            Polban yang berlaku dan jelaskan kronologi secara
                            objektif.
                        </CardDescription>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="space-y-1.5 sm:col-span-2">
                                <Label for="kriteria_dugaan_id">
                                    Jenis Dugaan Pelanggaran (Kriteria Aktif)
                                    <span class="text-red-600">*</span>
                                </Label>
                                <select
                                    id="kriteria_dugaan_id"
                                    v-model="form.kriteria_dugaan_id"
                                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                    required
                                >
                                    <option value="" disabled>
                                        Pilih dugaan pelanggaran
                                    </option>
                                    <option
                                        v-for="kriteria in kriteriaList"
                                        :key="kriteria.id"
                                        :value="String(kriteria.id)"
                                    >
                                        [{{ kriteria.kode }}]
                                        {{ kriteria.nama_pelanggaran }} ({{
                                            kriteria.pasal
                                        }})
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.kriteria_dugaan_id"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.kriteria_dugaan_id }}
                                </p>
                            </div>

                            <div
                                v-if="selectedKriteria"
                                class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600 sm:col-span-2"
                            >
                                <p class="font-medium text-slate-800">
                                    Dasar Aturan:
                                    {{ selectedKriteria.dokumen_sumber }} —
                                    {{ selectedKriteria.pasal }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="tanggal_kejadian">
                                    Tanggal Kejadian
                                    <span class="text-red-600">*</span>
                                </Label>
                                <Input
                                    id="tanggal_kejadian"
                                    v-model="form.tanggal_kejadian"
                                    type="date"
                                    :max="todayIso"
                                    required
                                />
                                <p
                                    v-if="form.errors.tanggal_kejadian"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.tanggal_kejadian }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <Label for="penerbit_dokumen">
                                    Instansi / Penerbit Dokumen (Opsional)
                                </Label>
                                <Input
                                    id="penerbit_dokumen"
                                    v-model="form.penerbit_dokumen"
                                    type="text"
                                    placeholder="Misal: Nama klinik/puskesmas jika terkait surat"
                                />
                                <p
                                    v-if="form.errors.penerbit_dokumen"
                                    class="text-xs text-red-600"
                                >
                                    {{ form.errors.penerbit_dokumen }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <Label for="uraian">
                                Kronologi / Uraian Kejadian
                                <span class="text-red-600">*</span>
                            </Label>
                            <textarea
                                id="uraian"
                                v-model="form.uraian"
                                rows="5"
                                placeholder="Jelaskan waktu, lokasi, pihak yang terlibat, dan kronologi kejadian secara rinci (minimal 20 karakter)..."
                                class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                required
                            />
                            <p
                                v-if="form.errors.uraian"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.uraian }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-start justify-between gap-4"
                    >
                        <div class="space-y-1">
                            <CardTitle
                                >4. Berkas Bukti Pendukung (Opsional)</CardTitle
                            >
                            <CardDescription>
                                Unggah hingga 5 berkas (PDF, JPG, PNG, DOC, DOCX
                                — maksimal 10 MB per berkas). Berkas disimpan di
                                penyimpanan privat Komdis.
                            </CardDescription>
                        </div>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            :disabled="form.bukti.length >= 5"
                            @click="addBuktiRow"
                        >
                            <FilePlus2 class="mr-1.5 size-4" />
                            Tambah Bukti
                        </Button>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p
                            v-if="form.bukti.length === 0"
                            class="rounded-lg border border-dashed border-slate-300 bg-slate-50/70 p-4 text-center text-xs text-slate-500"
                        >
                            Belum ada berkas bukti ditambahkan. Klik "Tambah
                            Bukti" jika ingin melampirkan dokumen pendukung.
                        </p>

                        <div
                            v-for="(item, index) in form.bukti"
                            :key="index"
                            class="grid grid-cols-1 gap-3 rounded-lg border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-12 sm:items-end"
                        >
                            <div class="space-y-1 sm:col-span-4">
                                <Label :for="`jenis_bukti_${index}`">
                                    Jenis Bukti
                                </Label>
                                <select
                                    :id="`jenis_bukti_${index}`"
                                    v-model="item.jenis_bukti"
                                    class="flex h-9 w-full rounded-md border border-input bg-white px-3 py-1 text-sm shadow-xs focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none"
                                >
                                    <option
                                        v-for="opt in jenisBuktiOptions"
                                        :key="opt.value"
                                        :value="opt.value"
                                    >
                                        {{ opt.label }}
                                    </option>
                                </select>
                                <p
                                    v-if="getBuktiError(index, 'jenis_bukti')"
                                    class="text-xs text-red-600"
                                >
                                    {{ getBuktiError(index, 'jenis_bukti') }}
                                </p>
                            </div>

                            <div class="space-y-1 sm:col-span-7">
                                <Label :for="`file_bukti_${index}`">
                                    Pilih Berkas
                                </Label>
                                <div class="flex items-center gap-2">
                                    <Paperclip
                                        class="size-4 shrink-0 text-slate-400"
                                    />
                                    <input
                                        :id="`file_bukti_${index}`"
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-[#0B4EA2] hover:file:bg-blue-100"
                                        @change="
                                            onBuktiFileChange(index, $event)
                                        "
                                    />
                                </div>
                                <p
                                    v-if="getBuktiError(index, 'file')"
                                    class="text-xs text-red-600"
                                >
                                    {{ getBuktiError(index, 'file') }}
                                </p>
                            </div>

                            <div class="flex justify-end sm:col-span-1">
                                <Button
                                    type="button"
                                    size="icon"
                                    variant="ghost"
                                    class="text-red-600 hover:bg-red-50 hover:text-red-700"
                                    aria-label="Hapus bukti"
                                    @click="removeBuktiRow(index)"
                                >
                                    <Trash2 class="size-4" />
                                </Button>
                            </div>
                        </div>

                        <p
                            v-if="form.errors.bukti"
                            class="text-xs text-red-600"
                        >
                            {{ form.errors.bukti }}
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>5. Verifikasi &amp; Pernyataan</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div
                            class="rounded-lg border border-slate-200 bg-slate-50 p-4"
                        >
                            <div
                                class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
                            >
                                <div class="space-y-1.5 sm:max-w-xs">
                                    <Label for="captcha_jawaban">
                                        Verifikasi Anti-Spam:
                                        <span
                                            class="font-semibold text-[#0B4EA2]"
                                        >
                                            {{ captchaQuestion }}
                                        </span>
                                        <span class="text-red-600">*</span>
                                    </Label>
                                    <Input
                                        id="captcha_jawaban"
                                        v-model="form.captcha_jawaban"
                                        type="number"
                                        inputmode="numeric"
                                        placeholder="Masukkan angka hasil penjumlahan"
                                        required
                                    />
                                    <p
                                        v-if="form.errors.captcha_jawaban"
                                        class="text-xs text-red-600"
                                    >
                                        {{ form.errors.captcha_jawaban }}
                                    </p>
                                </div>

                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    :disabled="refreshingCaptcha"
                                    @click="refreshCaptcha"
                                >
                                    <RefreshCw
                                        class="mr-1.5 size-3.5"
                                        :class="{
                                            'animate-spin': refreshingCaptcha,
                                        }"
                                    />
                                    Muat Ulang Soal
                                </Button>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                class="flex items-start gap-3 text-sm text-slate-700"
                            >
                                <input
                                    v-model="form.persetujuan_itikad_baik"
                                    type="checkbox"
                                    class="mt-1 size-4 rounded border-slate-300 text-[#0B4EA2] focus:ring-[#0B4EA2]"
                                />
                                <span>
                                    Saya menyatakan bahwa laporan ini dibuat
                                    dengan itikad baik, berdasarkan fakta yang
                                    saya ketahui, dan bersedia dihubungi oleh
                                    Komdis Pusat melalui nomor HP yang tercantum
                                    bila diperlukan klarifikasi.
                                </span>
                            </label>
                            <p
                                v-if="form.errors.persetujuan_itikad_baik"
                                class="text-xs text-red-600"
                            >
                                {{ form.errors.persetujuan_itikad_baik }}
                            </p>
                        </div>

                        <div
                            class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <Button as-child variant="ghost">
                                <Link :href="home()">Kembali ke Beranda</Link>
                            </Button>

                            <Button
                                type="submit"
                                class="bg-[#0B4EA2] text-white hover:bg-[#094187]"
                                :disabled="form.processing"
                            >
                                <Send class="mr-2 size-4" />
                                {{
                                    form.processing
                                        ? 'Mengirim Laporan...'
                                        : 'Kirim Laporan'
                                }}
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </form>
        </div>
    </PublicLayout>
</template>
