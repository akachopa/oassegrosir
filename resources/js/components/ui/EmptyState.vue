<script setup lang="ts">
import Icon from '@/components/ui/Icon.vue';

defineProps<{ title: string; description?: string; icon?: string }>();
</script>

<template>
    <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
        <div class="mb-3 flex size-12 items-center justify-center rounded-full bg-stone-100 text-stone-400">
            <Icon :name="icon ?? 'clipboard'" class="size-6" />
        </div>
        <h3 class="text-sm font-semibold text-stone-900">{{ title }}</h3>
        <p v-if="description" class="mt-1 max-w-sm text-sm text-stone-500">{{ description }}</p>
        <slot />
    </div>
</template>
