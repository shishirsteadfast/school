<script setup lang="ts">
import { AlertCircle, CheckCircle2, Info, X } from '@lucide/vue';
import { useToastStore } from '@/stores/toast';

const toast = useToastStore();

const styleMap = {
    success: 'border-primary-200 bg-primary-50 text-primary-900',
    error: 'border-rose-200 bg-rose-50 text-rose-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    info: 'border-sky-200 bg-sky-50 text-sky-900',
};
</script>

<template>
    <div class="pointer-events-none fixed right-4 top-4 z-50 flex w-full max-w-sm flex-col gap-2" aria-live="polite">
        <div
            v-for="item in toast.items"
            :key="item.id"
            class="pointer-events-auto flex items-start gap-3 rounded-xl border p-3.5 shadow-lg"
            :class="styleMap[item.type]"
        >
            <CheckCircle2 v-if="item.type === 'success'" class="mt-0.5 h-5 w-5 shrink-0 text-primary-600" />
            <AlertCircle v-else-if="item.type === 'error' || item.type === 'warning'" class="mt-0.5 h-5 w-5 shrink-0" />
            <Info v-else class="mt-0.5 h-5 w-5 shrink-0 text-sky-600" />
            <p class="flex-1 text-sm font-medium">{{ item.message }}</p>
            <button
                type="button"
                class="rounded p-1 opacity-70 hover:opacity-100"
                aria-label="Dismiss notification"
                @click="toast.remove(item.id)"
            >
                <X class="h-4 w-4" />
            </button>
        </div>
    </div>
</template>
