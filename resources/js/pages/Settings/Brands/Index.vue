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

interface BrandRow {
    id: string;
    name: string;
    code: string;
    description: string | null;
    status: string;
    outlets_count: number;
}

const props = defineProps<{
    brands: Paginated<BrandRow>;
    filters: { search?: string };
}>();

const { can } = useAuth();

const search = ref(props.filters.search ?? '');

watch(search, (value) => {
    router.get(
        '/settings/brands',
        { search: value || undefined },
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const modalOpen = ref(false);
const editing = ref<BrandRow | null>(null);

const form = useForm({
    name: '',
    code: '',
    description: '',
    status: 'active',
});

function openCreate() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    modalOpen.value = true;
}

function openEdit(brand: BrandRow) {
    editing.value = brand;
    form.name = brand.name;
    form.code = brand.code;
    form.description = brand.description ?? '';
    form.status = brand.status;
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

    if (editing.value) {
        form.put(`/settings/brands/${editing.value.id}`, options);
    } else {
        form.post('/settings/brands', options);
    }
}

function destroy(brand: BrandRow) {
    if (confirm(`Hapus brand ${brand.name}?`)) {
        router.delete(`/settings/brands/${brand.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout>
        <Head title="Brand" />

        <PageHeader title="Brand" description="Brand di bawah perusahaan Anda.">
            <template #actions>
                <button
                    v-if="can('settings.brands.manage')"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-3.5 py-2 text-sm font-semibold text-white shadow-sm hover:bg-primary-700"
                    @click="openCreate"
                >
                    <Icon name="plus" class="size-4" />
                    Tambah Brand
                </button>
            </template>
        </PageHeader>

        <div class="rounded-xl bg-white shadow-sm ring-1 ring-stone-200">
            <div class="border-b border-stone-200 p-4">
                <SearchInput v-model="search" placeholder="Cari nama atau kode brand..." />
            </div>

            <div v-if="props.brands.data.length > 0" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 text-sm">
                    <thead>
                        <tr class="text-left text-xs font-semibold uppercase tracking-wide text-stone-500">
                            <th class="px-4 py-3">No.</th>
                            <th class="px-4 py-3">Brand</th>
                            <th class="hidden px-4 py-3 sm:table-cell">Kode</th>
                            <th class="hidden px-4 py-3 md:table-cell">Outlet</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        <tr v-for="(brand, index) in props.brands.data" :key="brand.id" class="hover:bg-stone-50">
                            <td class="px-4 py-3 text-stone-500">
                                {{ (props.brands.from ?? 1) + index }}
                            </td>
                            <td class="px-4 py-3">
                                <p class="font-medium text-stone-900">{{ brand.name }}</p>
                                <p v-if="brand.description" class="text-xs text-stone-500">
                                    {{ brand.description }}
                                </p>
                            </td>
                            <td class="hidden px-4 py-3 text-stone-500 sm:table-cell">{{ brand.code }}</td>
                            <td class="hidden px-4 py-3 text-stone-500 md:table-cell">
                                {{ brand.outlets_count }} outlet
                            </td>
                            <td class="px-4 py-3">
                                <StatusBadge :status="brand.status" />
                            </td>
                            <td class="px-4 py-3">
                                <div v-if="can('settings.brands.manage')" class="flex justify-end gap-1">
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-stone-400 hover:bg-stone-100 hover:text-primary-600"
                                        title="Ubah"
                                        @click="openEdit(brand)"
                                    >
                                        <Icon name="pencil" class="size-4" />
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-md p-1.5 text-stone-400 hover:bg-red-50 hover:text-red-600"
                                        title="Hapus"
                                        @click="destroy(brand)"
                                    >
                                        <Icon name="trash" class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <EmptyState v-else icon="tag" title="Belum ada brand" />

            <Pagination :paginator="props.brands" />
        </div>

        <Modal :show="modalOpen" :title="editing ? 'Ubah Brand' : 'Tambah Brand'" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <InputLabel value="Nama Brand" required />
                    <TextInput v-model="form.name" placeholder="cth. Resto Nusantara" />
                    <InputError :message="form.errors.name" />
                </div>
                <div>
                    <InputLabel value="Kode" required />
                    <TextInput v-model="form.code" placeholder="cth. RNUS" />
                    <InputError :message="form.errors.code" />
                </div>
                <div>
                    <InputLabel value="Deskripsi" />
                    <TextInput v-model="form.description" />
                    <InputError :message="form.errors.description" />
                </div>
                <div>
                    <InputLabel value="Status" required />
                    <SelectInput v-model="form.status">
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </SelectInput>
                    <InputError :message="form.errors.status" />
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
