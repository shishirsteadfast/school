<script setup lang="ts">
import { computed } from 'vue';
import { Loader2 } from '@lucide/vue';

const props = withDefaults(
    defineProps<{
        type?: 'button' | 'submit' | 'reset';
        variant?: 'primary' | 'secondary' | 'danger' | 'ghost' | 'outline';
        size?: 'sm' | 'md' | 'lg';
        loading?: boolean;
        disabled?: boolean;
    }>(),
    {
        type: 'button',
        variant: 'primary',
        size: 'md',
        loading: false,
        disabled: false,
    },
);

const variantClasses = computed(() => {
    switch (props.variant) {
        case 'secondary':
            return 'bg-slate-800 text-white hover:bg-slate-900 border border-transparent';
        case 'danger':
            return 'bg-rose-600 text-white hover:bg-rose-700 border border-transparent';
        case 'outline':
            return 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50';
        case 'ghost':
            return 'bg-transparent text-slate-700 border border-transparent hover:bg-slate-100';
        case 'primary':
        default:
            return 'bg-primary-600 text-white hover:bg-primary-700 border border-transparent';
    }
});

const sizeClasses = computed(() => {
    switch (props.size) {
        case 'sm':
            return 'px-3 py-1.5 text-xs min-h-[36px]';
        case 'lg':
            return 'px-5 py-3 text-base min-h-[48px]';
        case 'md':
        default:
            return 'px-4 py-2 text-sm min-h-[42px]';
    }
});
</script>

<template>
    <button
        :type="type"
        :disabled="disabled || loading"
        class="inline-flex items-center justify-center gap-2 rounded-lg font-medium shadow-xs transition-all duration-150 ease-out active:scale-[0.98] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-55"
        :class="[variantClasses, sizeClasses]"
    >
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot />
    </button>
</template>
