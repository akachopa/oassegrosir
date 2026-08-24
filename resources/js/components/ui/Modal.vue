<script setup lang="ts">
import Icon from '@/components/ui/Icon.vue';

defineProps<{ show: boolean; title: string; maxWidth?: string }>();

const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="duration-150 ease-out"
            enter-from-class="opacity-0"
            leave-active-class="duration-100 ease-in"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto">
                <div class="fixed inset-0 bg-stone-900/50" @click="emit('close')" />
                <div class="flex min-h-full items-end justify-center p-0 sm:items-center sm:p-4">
                    <div
                        class="relative w-full rounded-t-2xl bg-white shadow-xl sm:rounded-2xl"
                        :class="maxWidth ?? 'sm:max-w-lg'"
                    >
                        <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                            <h2 class="text-base font-semibold text-stone-900">{{ title }}</h2>
                            <button
                                type="button"
                                class="rounded-md p-1 text-stone-400 hover:bg-stone-100 hover:text-stone-600"
                                aria-label="Tutup"
                                @click="emit('close')"
                            >
                                <Icon name="x" class="size-5" />
                            </button>
                        </div>
                        <div class="px-5 py-4">
                            <slot />
                        </div>
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
