<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, FilePlus2, Home, Lock, PhoneCall } from '@lucide/vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { home } from '@/routes';
import { create } from '@/routes/pelapor/laporan';

interface SubmittedLaporanSummary {
    nomor_laporan: string;
    tahun_akademik: string;
    status_label: string;
    dikirim_pada: string | null;
}

defineProps<{
    submittedLaporan: SubmittedLaporanSummary | null;
}>();
</script>

<template>
    <PublicLayout>
        <Head title="Laporan Terkirim — Komdis POLBAN" />

        <div class="mx-auto max-w-2xl py-6">
            <Card class="border-emerald-200 shadow-sm">
                <CardHeader class="items-center text-center">
                    <div
                        class="mb-2 flex size-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"
                    >
                        <CheckCircle2 class="size-8" />
                    </div>
                    <CardTitle class="text-2xl text-slate-900">
                        Laporan Berhasil Dikirim
                    </CardTitle>
                    <CardDescription class="max-w-md text-sm">
                        Terima kasih telah berpartisipasi menjaga integritas dan
                        kedisiplinan di lingkungan Politeknik Negeri Bandung.
                    </CardDescription>
                </CardHeader>

                <CardContent class="space-y-6">
                    <div
                        v-if="submittedLaporan"
                        class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm"
                    >
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-3"
                        >
                            <div>
                                <p class="text-xs text-slate-500">
                                    Nomor Laporan
                                </p>
                                <p
                                    class="font-mono text-lg font-bold text-[#0B4EA2]"
                                >
                                    {{ submittedLaporan.nomor_laporan }}
                                </p>
                            </div>
                            <Badge class="bg-blue-100 text-[#0B4EA2]">
                                {{ submittedLaporan.status_label }}
                            </Badge>
                        </div>

                        <div
                            class="mt-3 grid grid-cols-1 gap-2 text-xs text-slate-600 sm:grid-cols-2"
                        >
                            <div>
                                <span class="text-slate-500"
                                    >Tahun Akademik:</span
                                >
                                <span class="ml-1 font-medium text-slate-800">
                                    {{ submittedLaporan.tahun_akademik }}
                                </span>
                            </div>
                            <div v-if="submittedLaporan.dikirim_pada">
                                <span class="text-slate-500"
                                    >Dikirim pada:</span
                                >
                                <span class="ml-1 font-medium text-slate-800">
                                    {{ submittedLaporan.dikirim_pada }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 text-sm text-slate-600">
                        <div class="flex items-start gap-3">
                            <PhoneCall
                                class="mt-0.5 size-4 shrink-0 text-[#0B4EA2]"
                            />
                            <p>
                                Tim <strong>Komdis Pusat</strong> akan melakukan
                                penapisan awal dan menghubungi Anda melalui
                                nomor HP yang dicantumkan apabila diperlukan
                                konfirmasi lebih lanjut.
                            </p>
                        </div>
                        <div class="flex items-start gap-3">
                            <Lock
                                class="mt-0.5 size-4 shrink-0 text-emerald-700"
                            />
                            <p>
                                Identitas dan nomor HP Anda dijaga
                                kerahasiaannya dan tidak ditampilkan ke terlapor
                                maupun publik.
                            </p>
                        </div>
                    </div>

                    <div
                        class="flex flex-col gap-3 border-t border-slate-200 pt-4 sm:flex-row sm:justify-center"
                    >
                        <Button as-child variant="outline">
                            <Link :href="home()">
                                <Home class="mr-2 size-4" />
                                Kembali ke Beranda
                            </Link>
                        </Button>
                        <Button
                            as-child
                            class="bg-[#0B4EA2] text-white hover:bg-[#094187]"
                        >
                            <Link :href="create()">
                                <FilePlus2 class="mr-2 size-4" />
                                Buat Laporan Lain
                            </Link>
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </PublicLayout>
</template>
