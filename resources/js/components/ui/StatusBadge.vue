<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{ status: string }>();

const config = computed(() => {
    const map: Record<string, { label: string; classes: string; dot: string }> = {
        active: { label: 'Aktif', classes: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', dot: 'bg-emerald-500' },
        inactive: { label: 'Nonaktif', classes: 'bg-stone-100 text-stone-600 ring-stone-500/20', dot: 'bg-stone-400' },
        suspended: { label: 'Ditangguhkan', classes: 'bg-amber-50 text-amber-700 ring-amber-600/20', dot: 'bg-amber-500' },
    };

    return (
        map[props.status] ?? {
            label: props.status,
            classes: 'bg-stone-100 text-stone-600 ring-stone-500/20',
            dot: 'bg-stone-400',
        }
    );
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
        :class="config.classes"
    >
        <span class="size-1.5 rounded-full" :class="config.dot" />
        {{ config.label }}
    </span>
</template>
