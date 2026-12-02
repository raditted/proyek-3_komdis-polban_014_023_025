<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { ArrowRight, Info, ShieldCheck } from '@lucide/vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { home } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister?: boolean;
}>();

const flowSteps = [
    { label: 'Diajukan', active: false },
    { label: 'Dalam Investigasi', active: true },
    { label: 'Menunggu Keputusan', active: false },
    { label: 'Diputuskan', active: false },
    { label: 'Selesai', active: false },
];
</script>

<template>
    <Head title="Masuk — Komdis POLBAN" />

    <div class="grid min-h-dvh bg-white lg:grid-cols-2">
        <!-- Panel Kiri Desktop (D00) -->
        <aside
            class="hidden flex-col justify-between bg-gradient-to-br from-[#0B4EA2] to-[#083A7A] p-12 text-white lg:flex"
        >
            <div>
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-white/15"
                    >
                        <ShieldCheck class="size-6 text-white" />
                    </div>
                    <div>
                        <p class="text-base font-semibold">Komdis POLBAN</p>
                        <p class="text-xs text-blue-100">
                            Komisi Disiplin Politeknik Negeri Bandung
                        </p>
                    </div>
                </div>

                <div class="mt-14 max-w-lg space-y-4">
                    <h1 class="text-3xl leading-tight font-bold">
                        Setiap laporan tercatat, dari bukti pertama sampai SK
                        Direktur.
                    </h1>
                    <p class="text-sm leading-relaxed text-blue-100">
                        Portal internal Komdis Pusat dan Direktur untuk
                        penapisan laporan publik, investigasi kasus sanksi e–h,
                        hingga penetapan SK dan pelaksanaan sanksi.
                    </p>
                </div>

                <div class="mt-10 flex flex-wrap items-center gap-2">
                    <span
                        v-for="step in flowSteps"
                        :key="step.label"
                        :class="[
                            'rounded-full px-3 py-1 text-xs font-medium',
                            step.active
                                ? 'bg-amber-400 text-slate-950'
                                : 'bg-white/15 text-blue-50',
                        ]"
                    >
                        {{ step.label }}
                    </span>
                </div>
            </div>

            <div class="rounded-xl border border-white/15 bg-white/10 p-4">
                <p class="text-xs font-semibold text-white">
                    Privasi Pelapor &amp; Terlapor Terjaga
                </p>
                <p class="mt-1 text-xs leading-relaxed text-blue-100">
                    Identitas dan nomor HP pelapor publik dirahasiakan oleh
                    Komdis Pusat dan tidak pernah ditampilkan di halaman maupun
                    PDF publik.
                </p>
            </div>
        </aside>

        <!-- Panel Kanan / Mobile (D00 & M00) -->
        <main class="flex flex-col justify-center px-6 py-10 sm:px-10 lg:px-16">
            <div class="mx-auto w-full max-w-md space-y-6">
                <div class="flex items-center gap-3 lg:hidden">
                    <div
                        class="flex size-10 items-center justify-center rounded-xl bg-[#0B4EA2] text-white"
                    >
                        <ShieldCheck class="size-5" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-slate-900">
                            Komdis POLBAN
                        </p>
                        <p class="text-xs text-slate-500">
                            Politeknik Negeri Bandung
                        </p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <h2
                        class="text-2xl font-bold tracking-tight text-slate-900"
                    >
                        Masuk Portal Internal
                    </h2>
                    <p class="text-sm text-slate-600">
                        Gunakan NIP atau Email akun Komdis Pusat / Direktur
                        Anda.
                    </p>
                </div>

                <div
                    v-if="status"
                    class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"
                >
                    {{ status }}
                </div>

                <Form
                    v-bind="store.form()"
                    :reset-on-success="['password']"
                    v-slot="{ errors, processing }"
                    class="flex flex-col gap-5"
                >
                    <div class="grid gap-2">
                        <Label for="identifier">NIP atau Email</Label>
                        <Input
                            id="identifier"
                            type="text"
                            name="identifier"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="username"
                            placeholder="Contoh: 198001012010011001 atau komdis.pusat@polban.ac.id"
                        />
                        <InputError :message="errors.identifier" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label for="password">Kata sandi</Label>
                            <TextLink
                                v-if="canResetPassword"
                                :href="request()"
                                class="text-xs"
                                :tabindex="4"
                            >
                                Lupa kata sandi?
                            </TextLink>
                        </div>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <div class="flex items-center gap-2.5">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <Label
                            for="remember"
                            class="cursor-pointer text-sm font-normal text-slate-700"
                        >
                            Ingat saya
                        </Label>
                    </div>

                    <Button
                        type="submit"
                        class="w-full bg-[#0B4EA2] text-white hover:bg-[#094187]"
                        :tabindex="4"
                        :disabled="processing"
                        data-test="login-button"
                    >
                        <Spinner v-if="processing" />
                        Masuk
                    </Button>
                </Form>

                <div
                    class="flex items-start gap-2.5 rounded-lg border border-blue-100 bg-blue-50/70 p-3.5 text-xs leading-relaxed text-slate-700"
                >
                    <Info class="mt-0.5 size-4 shrink-0 text-[#0B4EA2]" />
                    <p>
                        Menu menyesuaikan peran akun Anda: Komdis Pusat atau
                        Direktur. Pelapor tidak perlu login untuk mengirim
                        laporan.
                    </p>
                </div>

                <div
                    class="flex flex-col items-center gap-2 border-t border-slate-200 pt-4 text-center"
                >
                    <Link
                        href="/lapor"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-[#0B4EA2] hover:underline"
                    >
                        <span>Kirim laporan pelanggaran tanpa masuk</span>
                        <ArrowRight class="size-4" />
                    </Link>
                    <Link
                        :href="home()"
                        class="text-xs text-slate-500 hover:text-slate-700 hover:underline"
                    >
                        Kembali ke halaman Informasi
                    </Link>
                </div>
            </div>
        </main>
    </div>
</template>
