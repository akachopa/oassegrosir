<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import InputLabel from '@/components/ui/InputLabel.vue';
import TextInput from '@/components/ui/TextInput.vue';
import InputError from '@/components/ui/InputError.vue';

interface PermissionOption {
    key: string;
    module: string;
    label: string;
    is_sensitive: boolean;
}

interface PermissionGroup {
    module: string;
    permissions: PermissionOption[];
}

interface RoleData {
    id: string;
    name: string;
    description: string | null;
    permission_keys: string[];
}

const props = defineProps<{
    permissionGroups: PermissionGroup[];
    role?: RoleData;
}>();

const isEdit = Boolean(props.role);

const moduleLabels: Record<string, string> = {
    dashboard: 'Dashboard',
    settings: 'Pengaturan',
    audit: 'Audit',
};

const form = useForm({
    name: props.role?.name ?? '',
    description: props.role?.description ?? '',
    permission_keys: props.role?.permission_keys ?? ([] as string[]),
});

function toggleModule(group: PermissionGroup) {
    const keys = group.permissions.map((permission) => permission.key);
    const allSelected = keys.every((key) => form.permission_keys.includes(key));

    if (allSelected) {
        form.permission_keys = form.permission_keys.filter((key) => !keys.includes(key));
    } else {
        form.permission_keys = [...new Set([...form.permission_keys, ...keys])];
    }
}

function submit() {
    if (isEdit) {
        form.put(`/settings/roles/${props.role!.id}`);
    } else {
        form.post('/settings/roles');
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEdit ? 'Ubah Peran' : 'Buat Peran'" />

        <PageHeader :title="isEdit ? 'Ubah Peran' : 'Buat Peran'" />

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <div class="grid gap-4">
                    <div>
                        <InputLabel value="Nama Peran" required />
                        <TextInput v-model="form.name" placeholder="cth. Supervisor Gudang" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <InputLabel value="Deskripsi" />
                        <TextInput v-model="form.description" placeholder="Deskripsi singkat peran" />
                        <InputError :message="form.errors.description" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="mb-1 text-sm font-semibold text-stone-900">Permission</h2>
                <p class="mb-4 text-xs text-stone-500">
                    Pilih permission yang dimiliki peran ini. Permission sensitif diberi tanda.
                </p>
                <InputError :message="form.errors.permission_keys" class="mb-3" />

                <div class="space-y-5">
                    <div v-for="group in props.permissionGroups" :key="group.module">
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-stone-500">
                                {{ moduleLabels[group.module] ?? group.module }}
                            </h3>
                            <button
                                type="button"
                                class="text-xs font-medium text-primary-600 hover:text-primary-700"
                                @click="toggleModule(group)"
                            >
                                Pilih semua
                            </button>
                        </div>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <label
                                v-for="permission in group.permissions"
                                :key="permission.key"
                                class="flex items-start gap-2.5 rounded-lg border px-3 py-2.5 text-sm"
                                :class="
                                    form.permission_keys.includes(permission.key)
                                        ? 'border-primary-300 bg-primary-50 text-primary-800'
                                        : 'border-stone-200 text-stone-700 hover:bg-stone-50'
                                "
                            >
                                <input
                                    v-model="form.permission_keys"
                                    type="checkbox"
                                    :value="permission.key"
                                    class="mt-0.5 size-4 rounded border-stone-300 text-primary-600 focus:ring-primary-600"
                                />
                                <span>
                                    {{ permission.label }}
                                    <span
                                        v-if="permission.is_sensitive"
                                        class="ml-1 rounded-full bg-amber-50 px-1.5 py-0.5 text-[10px] font-medium text-amber-700"
                                    >
                                        Sensitif
                                    </span>
                                    <span class="block text-[11px] text-stone-400">{{ permission.key }}</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
                <Link href="/settings/roles" class="text-sm font-medium text-stone-500 hover:text-stone-700">
                    Batal
                </Link>
            </div>
        </form>
    </AppLayout>
</template>
