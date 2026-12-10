<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        tone?: 'neutral' | 'success' | 'warning' | 'danger' | 'info';
    }>(),
    {
        tone: 'neutral',
    },
);

const toneClasses = computed(() => {
    switch (props.tone) {
        case 'success':
            return 'bg-secondary-50 text-secondary-700 ring-secondary-200';
        case 'warning':
            return 'bg-amber-50 text-amber-800 ring-amber-200';
        case 'danger':
            return 'bg-rose-50 text-rose-700 ring-rose-200';
        case 'info':
            return 'bg-sky-50 text-sky-700 ring-sky-200';
        case 'neutral':
        default:
            return 'bg-slate-100 text-slate-700 ring-slate-200';
    }
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset"
        :class="toneClasses"
    >
        <slot />
    </span>
</template>
