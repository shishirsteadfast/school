<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Download } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface NoticeItem {
    id: number;
    title: string;
    title_bn?: string | null;
    body: string;
    body_bn?: string | null;
    category: string;
    published_at?: string | null;
    attachment_url?: string | null;
}

const { t, locale } = useI18n();
const notices = ref<NoticeItem[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<{ data: NoticeItem[] }>>('/public/notices');
        notices.value = res.data.data.data ?? [];
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.notices') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div class="space-y-4">
                <article v-for="notice in notices" :key="notice.id" class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-bold text-slate-900">{{ locale === 'bn' && notice.title_bn ? notice.title_bn : notice.title }}</h2>
                        <AppBadge tone="info">{{ notice.category }}</AppBadge>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ notice.published_at }}</p>
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700">
                        {{ locale === 'bn' && notice.body_bn ? notice.body_bn : notice.body }}
                    </p>
                    <a
                        v-if="notice.attachment_url"
                        :href="notice.attachment_url"
                        target="_blank"
                        rel="noopener"
                        class="mt-3 inline-flex items-center gap-1.5 text-xs font-semibold text-primary-700 hover:underline"
                    >
                        <Download class="h-3.5 w-3.5" />
                        {{ locale === 'bn' ? 'সংযুক্ত ফাইল ডাউনলোড' : 'Download Attachment' }}
                    </a>
                </article>
                <p v-if="!loading && notices.length === 0" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                    {{ t('common.noData') }}
                </p>
            </div>
        </div>
    </PublicLayout>
</template>
