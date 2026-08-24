<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Paginated } from '@/types';

defineProps<{ paginator: Paginated<unknown> }>();
</script>

<template>
    <div
        v-if="paginator.total > 0"
        class="flex flex-col items-center justify-between gap-3 border-t border-stone-200 px-4 py-3 sm:flex-row"
    >
        <p class="text-sm text-stone-500">
            Menampilkan {{ paginator.from }}–{{ paginator.to }} dari {{ paginator.total }} data
        </p>
        <nav v-if="paginator.last_page > 1" class="flex flex-wrap items-center gap-1">
            <template v-for="(link, index) in paginator.links" :key="index">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    preserve-scroll
                    preserve-state
                    class="rounded-md px-3 py-1.5 text-sm"
                    :class="
                        link.active
                            ? 'bg-primary-600 font-semibold text-white'
                            : 'text-stone-600 hover:bg-stone-100'
                    "
                    v-html="link.label"
                />
                <span
                    v-else
                    class="rounded-md px-3 py-1.5 text-sm text-stone-300"
                    v-html="link.label"
                />
            </template>
        </nav>
    </div>
</template>
