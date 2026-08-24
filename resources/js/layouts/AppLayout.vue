<script setup lang="ts">
import { ref, computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Icon from '@/components/ui/Icon.vue';
import FlashToast from '@/components/FlashToast.vue';
import OutletSwitcher from '@/components/OutletSwitcher.vue';
import { useAuth } from '@/composables/useAuth';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const { can, canAny } = useAuth();

const quickActionOpen = ref(false);
const accountOpen = ref(false);
const mobileMenuOpen = ref(false);

interface NavItem {
    label: string;
    href: string;
    icon: string;
    permission: string;
}

interface NavGroup {
    label: string | null;
    items: NavItem[];
}

const navGroups = computed<NavGroup[]>(() =>
    [
        {
            label: null,
            items: [{ label: 'Hari Ini', href: '/', icon: 'home', permission: 'dashboard.view' }],
        },
        {
            label: 'Pengaturan',
            items: [
                { label: 'Perusahaan', href: '/settings/company', icon: 'building', permission: 'settings.company.view' },
                { label: 'Brand', href: '/settings/brands', icon: 'tag', permission: 'settings.brands.view' },
                { label: 'Outlet', href: '/settings/outlets', icon: 'store', permission: 'settings.outlets.view' },
                { label: 'Pengguna', href: '/settings/users', icon: 'users', permission: 'settings.users.view' },
                { label: 'Peran & Akses', href: '/settings/roles', icon: 'shield', permission: 'settings.roles.view' },
                { label: 'Audit Trail', href: '/settings/audit', icon: 'clipboard', permission: 'audit.view' },
            ],
        },
    ]
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => can(item.permission)),
        }))
        .filter((group) => group.items.length > 0),
);

const settingsVisible = computed(() =>
    canAny([
        'settings.company.view',
        'settings.brands.view',
        'settings.outlets.view',
        'settings.users.view',
        'settings.roles.view',
        'audit.view',
    ]),
);

// Quick action per role — modul terkait akan aktif pada sprint berikutnya.
const quickActions = computed(() => {
    const roles = page.props.auth.roles;
    const actions: { label: string; icon: string }[] = [];

    if (roles.includes('kitchen') || roles.includes('kitchen_lead')) {
        actions.push(
            { label: 'Catat Waste', icon: 'trash' },
            { label: 'Buat Prep', icon: 'clipboard' },
            { label: 'Lapor Stok', icon: 'chart' },
        );
    }

    if (roles.includes('warehouse')) {
        actions.push(
            { label: 'Barang Datang', icon: 'briefcase' },
            { label: 'Transfer Stok', icon: 'store' },
            { label: 'Stock Opname', icon: 'clipboard' },
        );
    }

    if (roles.includes('cashier') || roles.includes('waiter')) {
        actions.push(
            { label: 'Buat Order', icon: 'plus' },
            { label: 'Buka Shift', icon: 'briefcase' },
        );
    }

    if (actions.length === 0) {
        actions.push(
            { label: 'Catat Waste', icon: 'trash' },
            { label: 'Terima Barang', icon: 'briefcase' },
            { label: 'Buat Order', icon: 'plus' },
        );
    }

    return actions;
});

function isActive(href: string): boolean {
    const current = page.url.split('?')[0];

    return href === '/' ? current === '/' : current.startsWith(href);
}

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-stone-50">
        <!-- Sidebar desktop -->
        <aside class="fixed inset-y-0 left-0 z-20 hidden w-64 flex-col border-r border-stone-200 bg-white lg:flex">
            <div class="flex h-16 items-center gap-2 px-5">
                <div class="flex size-8 items-center justify-center rounded-lg bg-primary-600 text-sm font-bold text-white">
                    S
                </div>
                <div>
                    <p class="text-sm font-bold leading-tight text-stone-900">SimpleFun</p>
                    <p class="text-[11px] leading-tight text-stone-400">Restaurant OS</p>
                </div>
            </div>

            <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
                <div v-for="group in navGroups" :key="group.label ?? 'main'">
                    <p
                        v-if="group.label"
                        class="mb-1 px-2 text-xs font-semibold uppercase tracking-wide text-stone-400"
                    >
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.href"
                        :href="item.href"
                        class="mb-0.5 flex items-center gap-3 rounded-lg px-2.5 py-2 text-sm font-medium"
                        :class="
                            isActive(item.href)
                                ? 'bg-primary-50 text-primary-700'
                                : 'text-stone-600 hover:bg-stone-50 hover:text-stone-900'
                        "
                    >
                        <Icon :name="item.icon" class="size-5 shrink-0" />
                        {{ item.label }}
                    </Link>
                </div>
            </nav>

            <div class="border-t border-stone-200 p-3">
                <div class="flex items-center gap-3 rounded-lg px-2 py-2">
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary-100 text-sm font-semibold text-primary-700">
                        {{ page.props.auth.user?.name.charAt(0) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-stone-900">
                            {{ page.props.auth.user?.name }}
                        </p>
                        <p class="truncate text-xs text-stone-500">{{ page.props.auth.user?.email }}</p>
                    </div>
                    <button
                        type="button"
                        class="rounded-md p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-600"
                        title="Keluar"
                        @click="logout"
                    >
                        <Icon name="logout" class="size-5" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- Topbar -->
        <header
            class="sticky top-0 z-10 flex h-14 items-center justify-between gap-3 border-b border-stone-200 bg-white/90 px-4 backdrop-blur lg:left-64 lg:h-16 lg:px-6"
            :class="'lg:ml-64'"
        >
            <div class="flex items-center gap-2 lg:hidden">
                <div class="flex size-7 items-center justify-center rounded-md bg-primary-600 text-xs font-bold text-white">
                    S
                </div>
                <span class="text-sm font-bold text-stone-900">SimpleFun</span>
            </div>
            <div class="hidden lg:block">
                <p v-if="page.props.context.company" class="text-sm text-stone-500">
                    {{ page.props.context.company.name }}
                </p>
            </div>
            <OutletSwitcher />
        </header>

        <!-- Konten -->
        <main class="px-4 pb-24 pt-5 lg:ml-64 lg:px-8 lg:pb-10 lg:pt-8">
            <slot />
        </main>

        <!-- Bottom nav mobile -->
        <nav
            class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-stone-200 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden"
        >
            <Link
                href="/"
                class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium"
                :class="isActive('/') ? 'text-primary-700' : 'text-stone-500'"
            >
                <Icon name="home" class="size-5" />
                Hari Ini
            </Link>
            <button type="button" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium text-stone-300" disabled>
                <Icon name="briefcase" class="size-5" />
                Kerja
            </button>
            <button
                type="button"
                class="flex flex-col items-center py-1.5"
                aria-label="Quick action"
                @click="quickActionOpen = true"
            >
                <span class="flex size-10 items-center justify-center rounded-full bg-primary-600 text-white shadow-md">
                    <Icon name="plus" class="size-5" />
                </span>
            </button>
            <button type="button" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium text-stone-300" disabled>
                <Icon name="chart" class="size-5" />
                Insight
            </button>
            <button
                type="button"
                class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium"
                :class="accountOpen || mobileMenuOpen ? 'text-primary-700' : 'text-stone-500'"
                @click="accountOpen = true"
            >
                <Icon name="user" class="size-5" />
                Akun
            </button>
        </nav>

        <!-- Sheet quick action -->
        <Teleport to="body">
            <div v-if="quickActionOpen" class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-stone-900/50" @click="quickActionOpen = false" />
                <div class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
                    <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-stone-200" />
                    <h2 class="mb-3 text-base font-semibold text-stone-900">Aksi Cepat</h2>
                    <div class="grid grid-cols-3 gap-3">
                        <button
                            v-for="action in quickActions"
                            :key="action.label"
                            type="button"
                            class="flex flex-col items-center gap-2 rounded-xl border border-stone-200 p-3 text-center"
                            disabled
                        >
                            <Icon :name="action.icon" class="size-6 text-stone-300" />
                            <span class="text-xs font-medium text-stone-400">{{ action.label }}</span>
                            <span class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] text-stone-400">Segera</span>
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- Sheet akun -->
        <Teleport to="body">
            <div v-if="accountOpen" class="fixed inset-0 z-50 lg:hidden">
                <div class="absolute inset-0 bg-stone-900/50" @click="accountOpen = false" />
                <div class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]">
                    <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-stone-200" />
                    <div class="mb-4 flex items-center gap-3">
                        <div class="flex size-11 items-center justify-center rounded-full bg-primary-100 text-base font-semibold text-primary-700">
                            {{ page.props.auth.user?.name.charAt(0) }}
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-stone-900">
                                {{ page.props.auth.user?.name }}
                            </p>
                            <p class="truncate text-xs text-stone-500">{{ page.props.auth.user?.email }}</p>
                        </div>
                    </div>

                    <div v-if="settingsVisible" class="mb-3 space-y-0.5">
                        <template v-for="group in navGroups" :key="group.label ?? 'main'">
                            <template v-if="group.label === 'Pengaturan'">
                                <Link
                                    v-for="item in group.items"
                                    :key="item.href"
                                    :href="item.href"
                                    class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-stone-700 hover:bg-stone-50"
                                    @click="accountOpen = false"
                                >
                                    <Icon :name="item.icon" class="size-5 text-stone-400" />
                                    {{ item.label }}
                                </Link>
                            </template>
                        </template>
                    </div>

                    <button
                        type="button"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50"
                        @click="logout"
                    >
                        <Icon name="logout" class="size-5" />
                        Keluar
                    </button>
                </div>
            </div>
        </Teleport>

        <FlashToast />
    </div>
</template>
