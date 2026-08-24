<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import PageHeader from '@/components/PageHeader.vue';
import InputLabel from '@/components/ui/InputLabel.vue';
import TextInput from '@/components/ui/TextInput.vue';
import InputError from '@/components/ui/InputError.vue';
import { useAuth } from '@/composables/useAuth';

interface CompanyData {
    id: string;
    name: string;
    legal_name: string | null;
    tax_id: string | null;
    timezone: string;
    currency: string;
    address: string | null;
    phone: string | null;
    email: string | null;
}

const props = defineProps<{ company: CompanyData }>();

const { can } = useAuth();

const form = useForm({
    name: props.company.name,
    legal_name: props.company.legal_name ?? '',
    tax_id: props.company.tax_id ?? '',
    timezone: props.company.timezone,
    currency: props.company.currency,
    address: props.company.address ?? '',
    phone: props.company.phone ?? '',
    email: props.company.email ?? '',
});

function submit() {
    form.put('/settings/company', { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <Head title="Profil Perusahaan" />

        <PageHeader title="Profil Perusahaan" description="Identitas, zona waktu, dan mata uang perusahaan." />

        <form class="max-w-2xl space-y-6" @submit.prevent="submit">
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <InputLabel value="Nama Perusahaan" required />
                        <TextInput v-model="form.name" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.name" />
                    </div>
                    <div>
                        <InputLabel value="Nama Legal" />
                        <TextInput v-model="form.legal_name" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.legal_name" />
                    </div>
                    <div>
                        <InputLabel value="NPWP / Tax ID" />
                        <TextInput v-model="form.tax_id" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.tax_id" />
                    </div>
                    <div>
                        <InputLabel value="Email" />
                        <TextInput v-model="form.email" type="email" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.email" />
                    </div>
                    <div>
                        <InputLabel value="Timezone" required />
                        <TextInput v-model="form.timezone" placeholder="Asia/Jakarta" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.timezone" />
                    </div>
                    <div>
                        <InputLabel value="Mata Uang" required />
                        <TextInput v-model="form.currency" placeholder="IDR" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.currency" />
                    </div>
                    <div>
                        <InputLabel value="Telepon" />
                        <TextInput v-model="form.phone" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.phone" />
                    </div>
                    <div>
                        <InputLabel value="Alamat" />
                        <TextInput v-model="form.address" :disabled="!can('settings.company.update')" />
                        <InputError :message="form.errors.address" />
                    </div>
                </div>
            </div>

            <button
                v-if="can('settings.company.update')"
                type="submit"
                class="rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
            </button>
        </form>
    </AppLayout>
</template>
