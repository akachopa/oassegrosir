<script setup lang="ts">
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Icon from '@/components/ui/Icon.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import type { SharedProps } from '@/types';

interface Kpi {
    key: string;
    label: string;
    value: number | null;
    format: 'currency' | 'number' | 'percentage';
}

interface Attention {
    severity: 'warning' | 'critical';
    message: string;
}

const props = defineProps<{ kpis: Kpi[]; attentions: Attention[] }>();

const page = usePage<SharedProps>();

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 11) return 'Selamat pagi';
    if (hour < 15) return 'Selamat siang';
    if (hour < 19) return 'Selamat sore';

    return 'Selamat malam';
});

function formatValue(kpi: Kpi): string {
    if (kpi.value === null) return '—';

    if (kpi.format === 'currency') {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: page.props.context.company?.currency ?? 'IDR',
            maximumFractionDigits: 0,
        }).format(kpi.value);
    }

    if (kpi.format === 'percentage') {
        return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(kpi.value)}%`;
    }

    return new Intl.NumberFormat('id-ID').format(kpi.value);
}
</script>

<template>
    <AppLayout>
        <Head title="Hari Ini" />

        <div class="mb-6">
            <h1 class="text-xl font-bold text-stone-900">
                {{ greeting }}, {{ page.props.auth.user?.name.split(' ')[0] }}
            </h1>
            <p class="mt-0.5 text-sm text-stone-500">
                <template v-if="page.props.context.outlet">
                    Ringkasan {{ page.props.context.outlet.name }} hari ini.
                </template>
                <template v-else>Belum ada outlet pada akses Anda.</template>
            </p>
        </div>

        <!-- KPI Hari Ini -->
        <div class="mb-8 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
            <div
                v-for="kpi in props.kpis"
                :key="kpi.key"
                class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200"
            >
                <p class="text-xs font-medium text-stone-500">{{ kpi.label }}</p>
                <p class="mt-1 truncate text-lg font-bold" :class="kpi.value === null ? 'text-stone-300' : 'text-stone-900'">
                    {{ formatValue(kpi) }}
                </p>
            </div>
        </div>

        <!-- Perlu Perhatian -->
        <section class="rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="flex items-center gap-2 border-b border-stone-200 px-5 py-4">
                <Icon name="warning" class="size-5 text-amber-500" />
                <h2 class="text-base font-semibold text-stone-900">Perlu Perhatian</h2>
            </div>

            <ul v-if="props.attentions.length > 0" class="divide-y divide-stone-100">
                <li
                    v-for="(attention, index) in props.attentions"
                    :key="index"
                    class="flex items-center gap-3 px-5 py-3 text-sm text-stone-700"
                >
                    <span
                        class="size-2 shrink-0 rounded-full"
                        :class="attention.severity === 'critical' ? 'bg-red-500' : 'bg-amber-400'"
                    />
                    {{ attention.message }}
                </li>
            </ul>

            <EmptyState
                v-else
                icon="check"
                title="Tidak ada yang perlu perhatian"
                description="Exception operasional (food cost naik, stok minus, selisih kas, dan lainnya) akan muncul di sini begitu modul transaksi aktif."
            />
        </section>
    </AppLayout>
</template>
