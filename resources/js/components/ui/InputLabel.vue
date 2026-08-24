<script setup lang="ts">
defineProps<{ value: string; required?: boolean }>();
</script>

<template>
    <label class="block text-sm font-medium text-stone-700">
        {{ value }}
        <span v-if="required" class="text-red-500">*</span>
    </label>
</template>
