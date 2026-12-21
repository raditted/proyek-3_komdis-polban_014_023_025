<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, ShieldCheck, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { dashboard, home, login } from '@/routes';

const page = usePage();
const isAuthenticated = computed(() => Boolean(page.props.auth?.user));
const mobileMenuOpen = ref(false);
</script>

<template>
    <div
        class="flex min-h-dvh flex-col bg-slate-50 text-slate-900"
        style="color-scheme: light"
    >
        <header
            class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur"
        >
            <div
                class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8"
            >
                <Link :href="home()" class="flex items-center gap-3">
                    <div
                        class="flex size-9 items-center justify-center rounded-lg bg-[#0B4EA2] text-white"
                    >
                        <ShieldCheck class="size-5" />
                    </div>
                    <div class="leading-tight">
                        <p class="text-sm font-semibold text-slate-900">
                            Komdis POLBAN
                        </p>
                        <p class="text-xs text-slate-500">
                            Politeknik Negeri Bandung
                        </p>
                    </div>
                </Link>

                <nav
                    class="hidden items-center gap-5 text-sm font-medium md:flex"
                >
                    <Link
                        :href="home()"
                        class="text-slate-600 transition hover:text-[#0B4EA2]"
                    >
                        Informasi
                    </Link>
                    <Link
                        href="/aturan"
                        class="text-slate-600 transition hover:text-[#0B4EA2]"
                    >
                        4 Peraturan &amp; Sanksi
                    </Link>
                    <Button
                        as-child
                        size="sm"
                        variant="outline"
                        class="border-[#0B4EA2] bg-white text-[#0B4EA2] hover:bg-blue-50 dark:bg-white dark:hover:bg-blue-50"
                    >
                        <Link href="/lapor">Lapor</Link>
                    </Button>
                    <Button
                        as-child
                        size="sm"
                        class="bg-[#0B4EA2] text-white hover:bg-[#094187]"
                    >
                        <Link :href="isAuthenticated ? dashboard() : login()">
                            {{ isAuthenticated ? 'Portal Internal' : 'Login' }}
                        </Link>
                    </Button>
                </nav>

                <button
                    type="button"
                    class="inline-flex items-center justify-center rounded-md p-2 text-slate-600 hover:bg-slate-100 md:hidden"
                    aria-label="Toggle navigation menu"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                >
                    <X v-if="mobileMenuOpen" class="size-5" />
                    <Menu v-else class="size-5" />
                </button>
            </div>

            <div
                v-if="mobileMenuOpen"
                class="border-t border-slate-200 bg-white px-4 py-3 md:hidden"
            >
                <div class="flex flex-col gap-3 text-sm font-medium">
                    <Link
                        :href="home()"
                        class="rounded-md px-2 py-1.5 text-slate-700 hover:bg-slate-100"
                        @click="mobileMenuOpen = false"
                    >
                        Informasi
                    </Link>
                    <Link
                        href="/aturan"
                        class="rounded-md px-2 py-1.5 text-slate-700 hover:bg-slate-100"
                        @click="mobileMenuOpen = false"
                    >
                        4 Peraturan &amp; Sanksi
                    </Link>
                    <Button
                        as-child
                        variant="outline"
                        class="w-full border-[#0B4EA2] bg-white text-[#0B4EA2] hover:bg-blue-50 dark:bg-white dark:hover:bg-blue-50"
                    >
                        <Link href="/lapor" @click="mobileMenuOpen = false">
                            Lapor
                        </Link>
                    </Button>
                    <Button
                        as-child
                        class="w-full bg-[#0B4EA2] text-white hover:bg-[#094187]"
                    >
                        <Link :href="isAuthenticated ? dashboard() : login()">
                            {{ isAuthenticated ? 'Portal Internal' : 'Login' }}
                        </Link>
                    </Button>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <slot />
        </main>

        <footer
            class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500"
        >
            Sistem Pelaporan &amp; Informasi Komisi Disiplin Politeknik Negeri
            Bandung
        </footer>
    </div>
</template>
