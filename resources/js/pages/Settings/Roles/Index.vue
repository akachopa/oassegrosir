<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import Icon from '@/components/ui/Icon.vue';
import { useAuth } from '@/composables/useAuth';

interface RoleRow {
    id: string;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    users_count: number;
    permissions_count: number;
}

const props = defineProps<{ roles: RoleRow[] }>();

const { can } = useAuth();

function destroy(role: RoleRow) {
    if (confirm(`Hapus peran ${role.name}?`)) {
        router.delete(`/settings/roles/${role.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout>
        <Head title="Peran & Akses" />

        <PageHeader
            title="Peran & Akses"
            description="Peran sistem tersedia bawaan. Buat peran baru bila butuh kombinasi akses khusus."
        >
            <template #actions>
                <Link
                    v-if="can('settings.roles.manage')"
                    href="/settings/roles/create"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-700"
                >
                    <Icon name="plus" class="size-4" />
                    Buat Peran
                </Link>
            </template>
        </PageHeader>

        <div v-if="props.roles.length > 0" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="role in props.roles"
                :key="role.id"
                class="flex flex-col rounded-xl bg-white p-4 shadow-sm ring-1 ring-stone-200"
            >
                <div class="mb-2 flex items-start justify-between gap-2">
                    <div class="flex items-center gap-2.5">
                        <div class="flex size-9 items-center justify-center rounded-lg bg-primary-50 text-primary-600">
                            <Icon name="shield" class="size-5" />
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-stone-900">{{ role.name }}</p>
                            <span
                                v-if="role.is_system"
                                class="rounded-full bg-stone-100 px-2 py-0.5 text-[10px] font-medium text-stone-500"
                            >
                                Peran sistem
                            </span>
                        </div>
                    </div>
                    <div v-if="!role.is_system && can('settings.roles.manage')" class="flex gap-1">
                        <Link
                            :href="`/settings/roles/${role.id}/edit`"
                            class="rounded-md p-1.5 text-stone-400 hover:bg-stone-100 hover:text-primary-600"
                            title="Ubah"
                        >
                            <Icon name="pencil" class="size-4" />
                        </Link>
                        <button
                            type="button"
                            class="rounded-md p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
                            title="Hapus"
                            @click="destroy(role)"
                        >
                            <Icon name="trash" class="size-4" />
                        </button>
                    </div>
                </div>
                <p v-if="role.description" class="mb-3 text-xs text-stone-500">{{ role.description }}</p>
                <div class="mt-auto flex gap-4 text-xs text-stone-500">
                    <span>{{ role.users_count }} pengguna</span>
                    <span>{{ role.permissions_count }} permission</span>
                </div>
            </div>
        </div>

        <EmptyState v-else icon="shield" title="Belum ada peran" />
    </AppLayout>
</template>
