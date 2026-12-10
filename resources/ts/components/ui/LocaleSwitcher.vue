<script setup lang="ts">
import { Languages } from '@lucide/vue';
import { useI18n } from '@/composables/useI18n';

const { locale, setLocale } = useI18n();
</script>

<template>
    <div
        class="inline-flex shrink-0 items-center whitespace-nowrap rounded-lg border border-slate-200 bg-white p-0.5 text-xs font-semibold shadow-2xs"
        role="group"
        aria-label="Language switcher"
    >
        <Languages class="mx-1.5 hidden h-3.5 w-3.5 shrink-0 text-slate-500 sm:block" aria-hidden="true" />
        <button
            type="button"
            class="cursor-pointer whitespace-nowrap rounded-md px-1.5 py-1 text-[11px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:px-2.5 sm:text-xs"
            :class="locale === 'bn' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
            @click="setLocale('bn')"
        >
            বাংলা
        </button>
        <button
            type="button"
            class="cursor-pointer whitespace-nowrap rounded-md px-1.5 py-1 text-[11px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 sm:px-2.5 sm:text-xs"
            :class="locale === 'en' ? 'bg-primary-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
            @click="setLocale('en')"
        >
            EN
        </button>
    </div>
</template>
