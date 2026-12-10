<script setup lang="ts">
import { ServerCrash } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { useI18n } from '@/composables/useI18n';

const { t } = useI18n();
</script>

<template>
    <PublicLayout>
        <div class="mx-auto flex max-w-lg flex-col items-center justify-center px-4 py-24 text-center">
            <div class="mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-slate-100 text-slate-700">
                <ServerCrash class="h-8 w-8" />
            </div>
            <h1 class="text-2xl font-bold text-slate-900">{{ t('errors.serverErrorTitle') }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ t('errors.serverErrorDesc') }}</p>
            <RouterLink to="/" class="mt-6">
                <AppButton>{{ t('errors.backHome') }}</AppButton>
            </RouterLink>
        </div>
    </PublicLayout>
</template>
