<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import SearchInput from '@/components/ui/SearchInput.vue';
import Pagination from '@/components/ui/Pagination.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Icon from '@/components/ui/Icon.vue';
import type { Paginated } from '@/types';

interface AuditRow {
    id: string;
    created_at: string;
    user_name: string | null;
    role_name: string | null;
    action: string;
    entity_type: string | null;
    entity_id: string | null;
    before: Record<string, unknown> | null;
    after: Record<string, unknown> | null;
    reason: string | null;
    ip_address: string | null;
}

const props = defineProps<{
    logs: Paginated<AuditRow>;
    filters: { search?: string; action?: string; date_from?: string; date_to?: string };
    actions: string[];
}>();

const search = ref(props.filters.search ?? '');
const action = ref(props.filters.action ?? '');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');

watch([search, action, dateFrom, dateTo], ([searchValue, actionValue, fromValue, toValue]) => {
    router.get(
        '/settings/audit',
        {
            search: searchValue || undefined,
            action: actionValue || undefined,
            date_from: fromValue || undefined,
            date_to: toValue || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const expanded = ref<string | null>(null);
</script>

<template>
    <AppLayout>
        <Head title="Audit Trail" />

        <PageHeader title="Audit Trail" description="Jejak lengkap siapa melakukan apa, kapan, dan dari mana." />

        <div class="rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="grid gap-3 border-b border-stone-200 p-4 sm:grid-cols-2 lg:grid-cols-4">
                <SearchInput v-model="search" placeholder="Cari pengguna atau aksi..." />
                <select
                    v-model="action"
                    class="rounded-lg border-0 py-2 pl-3 pr-9 text-sm text-stone-700 ring-1 ring-inset ring-stone-300 focus:ring-2 focus:ring-primary-600"
                >
                    <option value="">Semua aksi</option>
                    <option v-for="option in props.actions" :key="option" :value="option">{{ option }}</option>
                </select>
                <input
                    v-model="dateFrom"
                    type="date"
                    class="rounded-lg border-0 py-2 px-3 text-sm text-stone-700 ring-1 ring-inset ring-stone-300 focus:ring-2 focus:ring-primary-600"
                />
                <input
                    v-model="dateTo"
                    type="date"
                    class="rounded-lg border-0 py-2 px-3 text-sm text-stone-700 ring-1 ring-inset ring-stone-300 focus:ring-2 focus:ring-primary-600"
                />
            </div>

            <ul v-if="props.logs.data.length > 0" class="divide-y divide-stone-100">
                <li v-for="log in props.logs.data" :key="log.id">
                    <button
                        type="button"
                        class="flex w-full items-start gap-3 px-4 py-3 text-left hover:bg-stone-50"
                        @click="expanded = expanded === log.id ? null : log.id"
                    >
                        <div class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-stone-100 text-stone-500">
                            <Icon name="clipboard" class="size-4" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-stone-900">
                                <span class="font-semibold">{{ log.user_name ?? 'Sistem' }}</span>
                                <span class="text-stone-500"> — {{ log.action }}</span>
                                <span v-if="log.entity_type" class="text-stone-400"> · {{ log.entity_type }}</span>
                            </p>
                            <p class="mt-0.5 text-xs text-stone-500">
                                {{ new Date(log.created_at).toLocaleString('id-ID') }}
                                <span v-if="log.ip_address"> · {{ log.ip_address }}</span>
                                <span v-if="log.role_name"> · {{ log.role_name }}</span>
                            </p>
                        </div>
                        <Icon
                            name="chevron-down"
                            class="mt-1 size-4 shrink-0 text-stone-400 transition-transform"
                            :class="{ 'rotate-180': expanded === log.id }"
                        />
                    </button>
                    <div v-if="expanded === log.id" class="space-y-2 bg-stone-50 px-4 py-3 text-xs">
                        <p v-if="log.reason" class="text-stone-600">
                            <span class="font-semibold">Alasan:</span> {{ log.reason }}
                        </p>
                        <div v-if="log.before && Object.keys(log.before).length" class="rounded-lg bg-white p-3 ring-1 ring-stone-200">
                            <p class="mb-1 font-semibold text-stone-500">Sebelum</p>
                            <pre class="overflow-x-auto text-stone-700">{{ JSON.stringify(log.before, null, 2) }}</pre>
                        </div>
                        <div v-if="log.after && Object.keys(log.after).length" class="rounded-lg bg-white p-3 ring-1 ring-stone-200">
                            <p class="mb-1 font-semibold text-stone-500">Sesudah</p>
                            <pre class="overflow-x-auto text-stone-700">{{ JSON.stringify(log.after, null, 2) }}</pre>
                        </div>
                    </div>
                </li>
            </ul>

            <EmptyState v-else icon="clipboard" title="Belum ada catatan audit" />

            <Pagination :paginator="props.logs" />
        </div>
    </AppLayout>
</template>
