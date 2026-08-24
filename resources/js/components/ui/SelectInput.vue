<script setup lang="ts">
const model = defineModel<string | number | null>();

defineProps<{ disabled?: boolean }>();
</script>

<template>
    <select
        v-model="model"
        :disabled="disabled"
        class="mt-1 block w-full rounded-lg border-0 py-2 px-3 text-stone-900 ring-1 ring-inset ring-stone-300 focus:ring-2 focus:ring-inset focus:ring-primary-600 disabled:bg-stone-100 sm:text-sm"
    >
        <slot />
    </select>
</template>
