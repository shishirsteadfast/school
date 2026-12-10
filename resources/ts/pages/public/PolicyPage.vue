<script setup lang="ts">
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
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

const route = useRoute();
const { t, locale } = useI18n();
const page = ref<CmsPageItem | null>(null);
const loading = ref(true);

async function load(slug: string): Promise<void> {
    loading.value = true;
    page.value = null;
    try {
        const res = await http.get<ApiSuccessResponse<CmsPageItem>>(`/public/pages/${slug}`);
        page.value = res.data.data;
    } finally {
        loading.value = false;
    }
}

watch(() => route.params.slug, (val) => load(String(val || 'privacy-policy')), { immediate: true });
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div v-else-if="page" class="rounded-xl border border-slate-200 bg-white p-8 shadow-2xs">
                <h1 class="text-3xl font-bold text-slate-900">{{ locale === 'bn' && page.title_bn ? page.title_bn : page.title }}</h1>
                <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                    {{ locale === 'bn' && page.body_bn ? page.body_bn : page.body }}
                </p>
            </div>
            <p v-else class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
        </div>
    </PublicLayout>
</template>
