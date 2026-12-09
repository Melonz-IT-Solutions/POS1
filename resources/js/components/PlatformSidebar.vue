<script setup lang="ts">
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import {
    Activity,
    Bell,
    Building2,
    CalendarCheck,
    CreditCard,
    LayoutGrid,
    Server,
} from '@lucide/vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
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
    SidebarSeparator,
} from '@/components/ui/sidebar';
import superAdmin from '@/routes/super-admin';
import type { NavItem } from '@/types';

const page = usePage();
const env = page.props.app_env;
const user = computed(() => page.props.auth);

const envBadge = {
    local:      { label: 'LOCAL',       cls: 'bg-yellow-500/20 border-yellow-500/40 text-yellow-300' },
    staging:    { label: 'STAGING',     cls: 'bg-blue-500/20 border-blue-500/40 text-blue-300' },
    production: { label: 'PRODUCTION',  cls: 'bg-green-500/20 border-green-500/40 text-green-300' },
}[env ?? 'local'] ?? { label: (env ?? 'local').toUpperCase(), cls: 'bg-gray-500/20 border-gray-500/40 text-gray-300' }

const overviewItems: NavItem[] = [
    { title: 'Dashboard', href: superAdmin.dashboard.url(), icon: LayoutGrid },
];

const tenantsItems: NavItem[] = [
    { title: 'All Tenants', href: superAdmin.tenants.index.url(), icon: Building2 },
];

const configItems: NavItem[] = [
    { title: 'Plans',         href: superAdmin.plans.index.url(),         icon: CreditCard },
    { title: 'Announcements', href: superAdmin.announcements.index.url(), icon: Bell },
];

const bookingItems: NavItem[] = [
    { title: 'Bookings', href: superAdmin.bookings.index.url(), icon: CalendarCheck },
];

const systemItems: NavItem[] = [
    { title: 'Webhook Logs', href: superAdmin.webhookLogs.index.url(), icon: Activity },
    // System health, failed jobs — coming soon
];
</script>

<template>
    <div
        style="
            --sidebar: #0B1220;
            --sidebar-foreground: #e0e7ff;
            --sidebar-accent: #312e81;
            --sidebar-accent-foreground: #e0e7ff;
            --sidebar-border: #3730a3;
            --sidebar-primary: #fff;
            --sidebar-primary-foreground: #0B1220;
            --sidebar-ring: #6366f1;
            --sidebar-muted-foreground: #a5b4fc;
        "
    >
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" as-child>
                            <Link :href="superAdmin.dashboard.url()">
                                <div class="flex aspect-square items-center justify-center rounded-md bg-indigo-500 text-white">
                                    <AppLogoIcon :logo="'/images/POS1-app-dark-icon.png'" class="size-5" />
                                </div>
                                <div class="ml-1 grid flex-1 text-left">
                                    <span class="truncate font-bold text-xl leading-tight text-indigo-100">
                                        POS<span class="text-white">1</span>
                                    </span>
                                    <span class="text-[12px] text-indigo-300 leading-tight">{{ user?.is_super_admin ? 'Super Admin' : '' }}</span>
                                </div>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent class="overflow-x-hidden">
                <NavMain :items="overviewItems" label="Overview" />
                <SidebarSeparator class="bg-gray-800" />
                <NavMain :items="tenantsItems" label="Tenants" />
                <SidebarSeparator class="bg-gray-800" />
                <NavMain :items="configItems" label="Configuration" />
                <SidebarSeparator class="bg-gray-800" />
                <NavMain :items="bookingItems" label="Bookings" />
                <SidebarSeparator class="bg-gray-800" />
                <NavMain :items="systemItems" label="System" />
            </SidebarContent>

            <SidebarFooter>
                <!-- Environment badge — so you never accidentally change prod data -->
                <div class="px-2 py-1">
                    <div :class="['flex items-center gap-2 rounded-md border px-3 py-2 text-xs font-medium', envBadge.cls]">
                        <Server class="h-3.5 w-3.5 shrink-0" />
                        <span>{{ envBadge.label }}</span>
                    </div>
                </div>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    </div>
</template>
