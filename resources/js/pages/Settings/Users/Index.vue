<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import SearchInput from '@/components/ui/SearchInput.vue';
import Pagination from '@/components/ui/Pagination.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Icon from '@/components/ui/Icon.vue';
import { useAuth } from '@/composables/useAuth';
import type { Paginated } from '@/types';

interface UserRow {
    id: string;
    name: string;
    email: string;
    phone: string | null;
    status: string;
    roles: string[];
    last_login_at: string | null;
}

const props = defineProps<{
    users: Paginated<UserRow>;
    filters: { search?: string; status?: string };
}>();

const { can } = useAuth();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

watch([search, status], ([searchValue, statusValue]) => {
    router.get(
        '/settings/users',
        { search: searchValue || undefined, status: statusValue || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

function deactivate(user: UserRow) {
    if (confirm(`Nonaktifkan pengguna ${user.name}?`)) {
        router.delete(`/settings/users/${user.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout>
        <Head title="Pengguna" />

        <PageHeader title="Pengguna" description="Kelola akun, peran, dan scope akses tim Anda.">
            <template #actions>
                <Link
                    v-if="can('settings.users.manage')"
                    href="/settings/users/create"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-700"
                >
                    <Icon name="plus" class="size-4" />
                    Tambah Pengguna
                </Link>
            </template>
        </PageHeader>

        <div class="rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="flex flex-col gap-3 border-b border-stone-200 p-4 sm:flex-row">
                <div class="flex-1">
                    <SearchInput v-model="search" placeholder="Cari nama atau email..." />
                </div>
                <select
                    v-model="status"
                    class="rounded-lg border-0 py-2 pl-3 pr-9 text-sm text-stone-700 ring-1 ring-inset ring-stone-300 focus:ring-2 focus:ring-primary-600"
                >
                    <option value="">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>

            <div v-if="props.users.data.length > 0" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
                            <th class="px-4 py-3">No.</th>
                            <th class="px-4 py-3">Nama</th>
                            <th class="hidden px-4 py-3 md:table-cell">Peran</th>
                            <th class="hidden px-4 py-3 lg:table-cell">Login Terakhir</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="(user, index) in props.users.data" :key="user.id" class="hover:bg-stone-50">
                            <td class="px-4 py-3 text-stone-500">
                                {{ (props.users.from ?? 1) + index }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-stone-900">{{ user.name }}</p>
                                <p class="text-xs text-stone-500">{{ user.email }}</p>
                            </td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                <div class="flex flex-wrap gap-1">
                                    <span
                                        v-for="role in user.roles"
                                        :key="role"
                                        class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-600"
                                    >
                                        {{ role }}
                                    </span>
                                </div>
                            </td>
                            <td class="hidden px-4 py-3 text-stone-500 lg:table-cell">
                                {{
                                    user.last_login_at
                                        ? new Date(user.last_login_at).toLocaleString('id-ID')
                                        : 'Belum pernah'
                                }}
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="user.status" />
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="can('settings.users.manage')" class="flex justify-end gap-1">
                                    <Link
                                        :href="`/settings/users/${user.id}/edit`"
                                        class="rounded-md p-1.5 text-stone-400 hover:bg-stone-100 hover:text-primary-600"
                                        title="Ubah"
                                    >
                                        <Icon name="pencil" class="size-4" />
                                    </Link>
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
                                        title="Nonaktifkan"
                                        @click="deactivate(user)"
                                    >
                                        <Icon name="trash" class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState
                v-else
                icon="users"
                title="Belum ada pengguna"
                description="Tambahkan pengguna dan atur peran serta scope aksesnya."
            />

            <Pagination :paginator="props.users" />
        </div>
    </AppLayout>
</template>
