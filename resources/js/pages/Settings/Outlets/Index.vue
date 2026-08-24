<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import Modal from '@/components/ui/Modal.vue';
import SearchInput from '@/components/ui/SearchInput.vue';
import Pagination from '@/components/ui/Pagination.vue';
import StatusBadge from '@/components/ui/StatusBadge.vue';
import EmptyState from '@/components/ui/EmptyState.vue';
import InputLabel from '@/components/ui/InputLabel.vue';
import TextInput from '@/components/ui/TextInput.vue';
import SelectInput from '@/components/ui/SelectInput.vue';
import InputError from '@/components/ui/InputError.vue';
import Icon from '@/components/ui/Icon.vue';
import { useAuth } from '@/composables/useAuth';
import type { Paginated } from '@/types';

interface OutletRow {
    id: string;
    name: string;
    code: string;
    brand: string | null;
    brand_id: string;
    address: string | null;
    city: string | null;
    phone: string | null;
    timezone: string | null;
    status: string;
}

const props = defineProps<{
    outlets: Paginated<OutletRow>;
    filters: { search?: string; status?: string };
    brands: { id: string; name: string }[];
}>();

const { can } = useAuth();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');

watch([search, status], ([searchValue, statusValue]) => {
    router.get(
        '/settings/outlets',
        { search: searchValue || undefined, status: statusValue || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const modalOpen = ref(false);
const editing = ref<OutletRow | null>(null);

const form = useForm({
    brand_id: '',
    name: '',
    code: '',
    address: '',
    city: '',
    phone: '',
    timezone: '',
    status: 'active',
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.brand_id = props.brands[0]?.id ?? '';
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(outlet: OutletRow) {
    editing.value = outlet;
    form.brand_id = outlet.brand_id;
    form.name = outlet.name;
    form.code = outlet.code;
    form.address = outlet.address ?? '';
    form.city = outlet.city ?? '';
    form.phone = outlet.phone ?? '';
    form.timezone = outlet.timezone ?? '';
    form.status = outlet.status;
    form.clearErrors();
    modalOpen.value = true;
}

function submit() {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            modalOpen.value = false;
        },
    };

    const transformed = form.transform((data) => ({
        ...data,
        timezone: data.timezone || null,
    }));

    if (editing.value) {
        transformed.put(`/settings/outlets/${editing.value.id}`, options);
    } else {
        transformed.post('/settings/outlets', options);
    }
}

function deactivate(outlet: OutletRow) {
    if (confirm(`Nonaktifkan outlet ${outlet.name}?`)) {
        router.delete(`/settings/outlets/${outlet.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout>
        <Head title="Outlet" />

        <PageHeader title="Outlet" description="Kelola outlet per brand beserta lokasi dan statusnya.">
            <template #actions>
                <button
                    v-if="can('settings.outlets.manage')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-700"
                    @click="openCreate"
                >
                    <Icon name="plus" class="size-4" />
                    Tambah Outlet
                </button>
            </template>
        </PageHeader>

        <div class="rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="flex flex-col gap-3 border-b border-stone-200 p-4 sm:flex-row">
                <div class="flex-1">
                    <SearchInput v-model="search" placeholder="Cari nama, kode, atau kota..." />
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

            <div v-if="props.outlets.data.length > 0" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
                            <th class="px-4 py-3">No.</th>
                            <th class="px-4 py-3">Outlet</th>
                            <th class="hidden px-4 py-3 sm:table-cell">Brand</th>
                            <th class="hidden px-4 py-3 md:table-cell">Kota</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="(outlet, index) in props.outlets.data" :key="outlet.id" class="hover:bg-stone-50">
                            <td class="px-4 py-3 text-stone-500">
                                {{ (props.outlets.from ?? 1) + index }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-stone-900">{{ outlet.name }}</p>
                                <p class="text-xs text-stone-500">{{ outlet.code }}</p>
                            </td>
                            <td class="hidden px-4 py-3 text-stone-500 sm:table-cell">{{ outlet.brand }}</td>
                            <td class="hidden px-4 py-3 text-stone-500 md:table-cell">
                                {{ outlet.city ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="outlet.status" />
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="can('settings.outlets.manage')" class="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-stone-400 hover:bg-stone-100 hover:text-primary-600"
                                        title="Ubah"
                                        @click="openEdit(outlet)"
                                    >
                                        <Icon name="pencil" class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
                                        title="Nonaktifkan"
                                        @click="deactivate(outlet)"
                                    >
                                        <Icon name="trash" class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState v-else icon="store" title="Belum ada outlet" />

            <Pagination :paginator="props.outlets" />
        </div>

        <Modal :show="modalOpen" :title="editing ? 'Ubah Outlet' : 'Tambah Outlet'" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <InputLabel value="Brand" required />
                    <SelectInput v-model="form.brand_id">
                        <option v-for="brand in props.brands" :key="brand.id" :value="brand.id">
                            {{ brand.name }}
                        </option>
                    </SelectInput>
                    <InputError :message="form.errors.brand_id" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel value="Nama Outlet" required />
                        <TextInput v-model="form.name" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <InputLabel value="Kode" required />
                        <TextInput v-model="form.code" placeholder="cth. SDM01" />
                        <InputError :message="form.errors.code" />
                    </div>
                </div>
                <div>
                    <InputLabel value="Alamat" />
                    <TextInput v-model="form.address" />
                    <InputError :message="form.errors.address" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel value="Kota" />
                        <TextInput v-model="form.city" />
                        <InputError :message="form.errors.city" />
                    </div>
                    <div>
                        <InputLabel value="Telepon" />
                        <TextInput v-model="form.phone" />
                        <InputError :message="form.errors.phone" />
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel value="Timezone (opsional)" />
                        <TextInput v-model="form.timezone" placeholder="Ikuti perusahaan" />
                        <InputError :message="form.errors.timezone" />
                    </div>
                    <div>
                        <InputLabel value="Status" required />
                        <SelectInput v-model="form.status">
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </SelectInput>
                        <InputError :message="form.errors.status" />
                    </div>
                </div>
                <button
                    type="submit"
                    class="w-full rounded-lg bg-primary-600 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 disabled:opacity-60"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
                </button>
            </form>
        </Modal>
    </AppLayout>
</template>
