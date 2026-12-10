<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Download } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface DownloadEntry {
    id: number;
    title: string;
    title_bn?: string | null;
    category: string;
    description?: string | null;
    file_url: string;
    file_size: number;
}

const { t, locale } = useI18n();
const items = ref<DownloadEntry[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<DownloadEntry[]>>('/public/downloads');
        items.value = res.data.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.downloads') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div class="divide-y divide-slate-200 rounded-xl border border-slate-200 bg-white shadow-2xs">
                <div v-for="item in items" :key="item.id" class="flex flex-wrap items-center justify-between gap-4 p-5">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="font-semibold text-slate-900">{{ locale === 'bn' && item.title_bn ? item.title_bn : item.title }}</h2>
                            <AppBadge tone="neutral">{{ item.category }}</AppBadge>
                        </div>
                        <p v-if="item.description" class="mt-1 text-xs text-slate-500">{{ item.description }}</p>
                    </div>
                    <a :href="item.file_url" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700">
                        <Download class="h-4 w-4" />
                        {{ t('nav.downloads') }}
                    </a>
                </div>
                <p v-if="!loading && items.length === 0" class="p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
            </div>
        </div>
    </PublicLayout>
</template>
