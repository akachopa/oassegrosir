<script setup lang="ts">
import { ref, watch, onBeforeUnmount } from 'vue';
import Icon from '@/components/ui/Icon.vue';

const props = defineProps<{ modelValue?: string; placeholder?: string }>();

const emit = defineEmits<{ 'update:modelValue': [value: string] }>();

const value = ref(props.modelValue ?? '');
let timer: ReturnType<typeof setTimeout> | null = null;

watch(value, (newValue) => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => emit('update:modelValue', newValue), 350);
});

onBeforeUnmount(() => {
    if (timer) clearTimeout(timer);
});
</script>

<template>
    <div class="relative">
        <Icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-stone-400" />
        <input
            v-model="value"
            type="search"
            :placeholder="placeholder ?? 'Cari...'"
            class="block w-full rounded-lg border-0 py-2 pl-9 pr-3 text-sm text-stone-900 ring-1 ring-inset ring-stone-300 placeholder:text-stone-400 focus:ring-2 focus:ring-inset focus:ring-primary-600"
        />
    </div>
</template>
