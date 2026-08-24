<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import GuestLayout from '@/layouts/GuestLayout.vue';
import InputLabel from '@/components/ui/InputLabel.vue';
import TextInput from '@/components/ui/TextInput.vue';
import InputError from '@/components/ui/InputError.vue';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <GuestLayout>
        <Head title="Masuk" />

        <h1 class="mb-1 text-xl font-bold text-stone-900">Selamat datang kembali</h1>
        <p class="mb-6 text-sm text-stone-500">Masuk untuk mulai bekerja.</p>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <InputLabel value="Email" required />
                <TextInput
                    v-model="form.email"
                    type="email"
                    placeholder="nama@perusahaan.com"
                    autocomplete="username"
                />
                <InputError :message="form.errors.email" />
            </div>

            <div>
                <InputLabel value="Kata Sandi" required />
                <TextInput
                    v-model="form.password"
                    type="password"
                    placeholder="••••••••"
                    autocomplete="current-password"
                />
                <InputError :message="form.errors.password" />
            </div>

            <label class="flex items-center gap-2 text-sm text-stone-600">
                <input
                    v-model="form.remember"
                    type="checkbox"
                    class="size-4 rounded border-stone-300 text-primary-600 focus:ring-primary-600"
                />
                Ingat saya
            </label>

            <button
                type="submit"
                class="w-full rounded-lg bg-primary-600 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primary-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 disabled:opacity-60"
                :disabled="form.processing"
            >
                {{ form.processing ? 'Memproses...' : 'Masuk' }}
            </button>
        </form>
    </GuestLayout>
</template>
