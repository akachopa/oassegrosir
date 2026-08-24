<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import InputLabel from '@/components/ui/InputLabel.vue';
import TextInput from '@/components/ui/TextInput.vue';
import SelectInput from '@/components/ui/SelectInput.vue';
import InputError from '@/components/ui/InputError.vue';
import type { OutletOption } from '@/types';

interface RoleOption {
    id: string;
    name: string;
    slug: string;
}

interface UserData {
    id: string;
    name: string;
    email: string;
    phone: string | null;
    status: string;
    role_ids: string[];
    scope_type: 'company' | 'outlet';
    outlet_ids: string[];
}

const props = defineProps<{
    roles: RoleOption[];
    outlets: OutletOption[];
    user?: UserData;
}>();

const isEdit = Boolean(props.user);

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    phone: props.user?.phone ?? '',
    password: '',
    pin: '',
    status: props.user?.status ?? 'active',
    role_ids: props.user?.role_ids ?? ([] as string[]),
    scope_type: props.user?.scope_type ?? 'outlet',
    outlet_ids: props.user?.outlet_ids ?? ([] as string[]),
});

function submit() {
    if (isEdit) {
        form.put(`/settings/users/${props.user!.id}`);
    } else {
        form.post('/settings/users');
    }
}
</script>

<template>
    <AppLayout>
        <Head :title="isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna'" />

        <PageHeader
            :title="isEdit ? 'Ubah Pengguna' : 'Tambah Pengguna'"
            description="Akun, peran, dan scope akses ditentukan di sini."
        />

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="mb-4 text-sm font-semibold text-stone-900">Data Akun</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel value="Nama" required />
                        <TextInput v-model="form.name" placeholder="Nama lengkap" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <InputLabel value="Email" required />
                        <TextInput v-model="form.email" type="email" placeholder="nama@perusahaan.com" />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div>
                        <InputLabel value="Telepon / WhatsApp" />
                        <TextInput v-model="form.phone" placeholder="08xxxxxxxxxx" />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div>
                        <InputLabel value="Status" required />
                        <SelectInput v-model="form.status">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </SelectInput>
                        <InputError :message="form.errors.status" />
                    </div>
                    <div>
                        <InputLabel :value="isEdit ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi'" :required="!isEdit" />
                        <TextInput v-model="form.password" type="password" autocomplete="new-password" placeholder="Minimal 8 karakter" />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div>
                        <InputLabel value="PIN POS (opsional)" />
                        <TextInput v-model="form.pin" placeholder="4–6 digit" />
                        <InputError :message="form.errors.pin" />
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="mb-1 text-sm font-semibold text-stone-900">Peran</h2>
                <p class="mb-4 text-xs text-stone-500">Pengguna dapat memiliki lebih dari satu peran.</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="role in props.roles"
                        :key="role.id"
                        class="flex items-center gap-2.5 rounded-lg border px-3 py-2.5 text-sm"
                        :class="
                            form.role_ids.includes(role.id)
                                ? 'border-primary-300 bg-primary-50 text-primary-800'
                                : 'border-stone-200 text-stone-700 hover:bg-stone-50'
                        "
                    >
                        <input
                            v-model="form.role_ids"
                            type="checkbox"
                            :value="role.id"
                            class="size-4 rounded border-stone-300 text-primary-600 focus:ring-primary-600"
                        />
                        {{ role.name }}
                    </label>
                </div>
                <InputError :message="form.errors.role_ids" />
            </div>

            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <h2 class="mb-1 text-sm font-semibold text-stone-900">Scope Akses</h2>
                <p class="mb-4 text-xs text-stone-500">
                    Pengguna hanya dapat mengakses data pada scope yang dipilih.
                </p>
                <div class="mb-4 flex gap-2">
                    <button
                        type="button"
                        class="rounded-lg px-3.5 py-2 text-sm font-medium ring-1 ring-inset"
                        :class="
                            form.scope_type === 'company'
                                ? 'bg-primary-600 text-white ring-primary-600'
                                : 'text-stone-600 ring-stone-300 hover:bg-stone-50'
                        "
                        @click="form.scope_type = 'company'"
                    >
                        Seluruh Perusahaan
                    </button>
                    <button
                        type="button"
                        class="rounded-lg px-3.5 py-2 text-sm font-medium ring-1 ring-inset"
                        :class="
                            form.scope_type === 'outlet'
                                ? 'bg-primary-600 text-white ring-primary-600'
                                : 'text-stone-600 ring-stone-300 hover:bg-stone-50'
                        "
                        @click="form.scope_type = 'outlet'"
                    >
                        Outlet Tertentu
                    </button>
                </div>

                <div v-if="form.scope_type === 'outlet'" class="grid gap-2 sm:grid-cols-2">
                    <label
                        v-for="outlet in props.outlets"
                        :key="outlet.id"
                        class="flex items-center gap-2.5 rounded-lg border px-3 py-2.5 text-sm"
                        :class="
                            form.outlet_ids.includes(outlet.id)
                                ? 'border-primary-300 bg-primary-50 text-primary-800'
                                : 'border-stone-200 text-stone-700 hover:bg-stone-50'
                        "
                    >
                        <input
                            v-model="form.outlet_ids"
                            type="checkbox"
                            :value="outlet.id"
                            class="size-4 rounded border-stone-300 text-primary-600 focus:ring-primary-600"
                        />
                        <span>
                            {{ outlet.name }}
                            <span class="text-xs text-stone-400">({{ outlet.code }})</span>
                        </span>
                    </label>
                </div>
                <InputError :message="form.errors.outlet_ids" />
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
                <Link href="/settings/users" class="text-sm font-medium text-stone-500 hover:text-stone-700">
                    Batal
                </Link>
            </div>
        </form>
    </AppLayout>
</template>
