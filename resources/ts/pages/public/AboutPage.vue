<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface CmsPageItem {
    slug: string;
    title: string;
    title_bn?: string | null;
    body: string;
    body_bn?: string | null;
}

const { t, locale } = useI18n();
const pages = ref<CmsPageItem[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const slugs = ['about', 'history-mission', 'principal-message', 'admission-info'];
        const results = await Promise.allSettled(slugs.map((s) => http.get<ApiSuccessResponse<CmsPageItem>>(`/public/pages/${s}`)));
        const loaded: CmsPageItem[] = [];
        for (const r of results) {
            if (r.status === 'fulfilled') {
                loaded.push(r.value.data.data);
            }
        }
        pages.value = loaded;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.about') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div v-for="page in pages" :key="page.slug" class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <h2 class="text-xl font-bold text-primary-900">{{ locale === 'bn' && page.title_bn ? page.title_bn : page.title }}</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                    {{ locale === 'bn' && page.body_bn ? page.body_bn : page.body }}
                </p>
            </div>
        </div>
    </PublicLayout>
</template>
