<script setup lang="ts">
import { ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from '@/components/ui/Icon.vue';
import type { SharedProps } from '@/types';

const page = usePage<SharedProps>();

const visible = ref(false);
const message = ref('');
const type = ref<'success' | 'error'>('success');
let timer: ReturnType<typeof setTimeout> | null = null;

watch(
    () => page.props.flash,
    (flash) => {
        const text = flash.success ?? flash.error;

        if (!text) return;

        message.value = text;
        type.value = flash.success ? 'success' : 'error';
        visible.value = true;

        if (timer) clearTimeout(timer);
        timer = setTimeout(() => (visible.value = false), 4000);
    },
    { deep: true, immediate: true },
);
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="duration-200 ease-out"
            enter-from-class="translate-y-2 opacity-0"
            leave-active-class="duration-150 ease-in"
            leave-to-class="opacity-0"
        >
            <div
                v-if="visible"
                class="fixed bottom-20 left-1/2 z-[60] -translate-x-1/2 lg:bottom-6"
                role="status"
            >
                <div
                    class="flex items-center gap-2 rounded-full py-2 pl-3 pr-4 text-sm font-medium text-white shadow-lg"
                    :class="type === 'success' ? 'bg-stone-900' : 'bg-red-600'"
                >
                    <Icon :name="type === 'success' ? 'check' : 'warning'" class="size-4 shrink-0" />
                    {{ message }}
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
