<script setup lang="ts">
import { onMounted, ref } from 'vue';
import LocaleSwitcher from '@/components/ui/LocaleSwitcher.vue';
import { useI18n } from '@/composables/useI18n';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

const { t } = useI18n();
const logoUrl = ref('/images/school-logo.jpg');
const schoolName = ref('');

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<Record<string, unknown>>>('/public/settings');
        if (typeof res.data.data['school.logo_url'] === 'string' && res.data.data['school.logo_url']) {
            logoUrl.value = res.data.data['school.logo_url'];
        }
        if (typeof res.data.data['school.name_bn'] === 'string') {
            schoolName.value = res.data.data['school.name_bn'];
        }
    } catch {
        // Fallback to local logo asset
    }
});
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-gradient-to-br from-primary-50 via-slate-50 to-secondary-50 px-4 py-10">
        <div class="mb-6 flex w-full max-w-md items-center justify-between">
            <RouterLink to="/" class="flex items-center gap-3">
                <img :src="logoUrl" :alt="schoolName || t('app.name')" class="h-11 w-11 rounded-full border-2 border-primary-600 bg-white object-cover shadow-xs" />
                <div>
                    <span class="block text-base font-bold text-primary-950">{{ schoolName || t('app.name') }}</span>
                    <span class="block text-xs text-slate-600">{{ t('app.shortName') }}</span>
                </div>
            </RouterLink>
            <LocaleSwitcher />
        </div>

        <div class="w-full max-w-md rounded-2xl border border-primary-100 bg-white p-6 shadow-md sm:p-8">
            <slot />
        </div>
    </div>
</template>
