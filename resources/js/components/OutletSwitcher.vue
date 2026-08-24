<script setup lang="ts">
import { ref, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import Icon from '@/components/ui/Icon.vue';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();
const open = ref(false);

const outlet = computed(() => page.props.context.outlet);
const outlets = computed(() => page.props.context.outlets ?? []);

function switchOutlet(outletId: string) {
    open.value = false;

    if (outletId === outlet.value?.id) return;

    router.post('/context/outlet', { outlet_id: outletId }, { preserveScroll: true });
}
</script>

<template>
    <div v-if="outlet" class="relative">
        <button
            type="button"
            class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-sm font-medium text-stone-700 ring-1 ring-inset ring-stone-300 hover:bg-stone-50"
            @click="open = !open"
        >
            <Icon name="store" class="size-4 text-primary-600" />
            <span class="max-w-40 truncate">{{ outlet.name }}</span>
            <Icon name="chevron-down" class="size-3.5 text-stone-400" />
        </button>

        <div v-if="open" class="fixed inset-0 z-30" @click="open = false" />

        <Transition
            enter-active-class="duration-100 ease-out"
            enter-from-class="scale-95 opacity-0"
            leave-active-class="duration-75 ease-in"
            leave-to-class="scale-95 opacity-0"
        >
            <div
                v-if="open"
                class="absolute right-0 z-40 mt-2 w-64 origin-top-right rounded-xl bg-white p-1 shadow-lg ring-1 ring-stone-200"
            >
                <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-wide text-stone-400">
                    Pilih Outlet
                </p>
                <button
                    v-for="option in outlets"
                    :key="option.id"
                    type="button"
                    class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-sm hover:bg-stone-50"
                    :class="option.id === outlet.id ? 'font-semibold text-primary-700' : 'text-stone-700'"
                    @click="switchOutlet(option.id)"
                >
                    <span class="truncate">{{ option.name }}</span>
                    <Icon v-if="option.id === outlet.id" name="check" class="size-4 shrink-0" />
                </button>
            </div>
        </Transition>
    </div>
</template>
