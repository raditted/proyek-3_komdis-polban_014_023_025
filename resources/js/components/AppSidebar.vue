<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpen,
    Briefcase,
    FilePlus,
    LayoutGrid,
    Scale,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, home } from '@/routes';
import type { NavItem, RoleUser } from '@/types';

const page = usePage();
const userRole = computed<RoleUser | undefined>(
    () => page.props.auth?.user?.role,
);

const mainNavItems = computed<NavItem[]>(() => {
    const base: NavItem[] = [
        {
            title: 'Beranda',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    switch (userRole.value) {
        case 'komdis_pusat':
            return [
                ...base,
                {
                    title: 'Daftar Kasus',
                    href: '/kasus',
                    icon: Briefcase,
                },
                {
                    title: 'Kriteria Pelanggaran',
                    href: '/master/kriteria',
                    icon: BookOpen,
                },
                {
                    title: 'Anggota Komdis',
                    href: '/master/anggota-komdis',
                    icon: Users,
                },
                {
                    title: 'Report Rekap',
                    href: '/report/rekap',
                    icon: BarChart3,
                },
            ];
        case 'direktur':
            return [
                ...base,
                {
                    title: 'Tinjau Rekomendasi',
                    href: '/direktur/keputusan',
                    icon: Scale,
                },
                {
                    title: 'Daftar Kasus',
                    href: '/kasus',
                    icon: Briefcase,
                },
                {
                    title: 'Report Rekap',
                    href: '/report/rekap',
                    icon: BarChart3,
                },
            ];
        default:
            return base;
    }
});

const footerNavItems: NavItem[] = [
    {
        title: 'Halaman Informasi',
        href: home(),
        icon: BookOpen,
    },
    {
        title: 'Form Lapor Publik',
        href: '/lapor',
        icon: FilePlus,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
