<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface EventItem {
    id: number;
    title: string;
    title_bn?: string | null;
    event_type: string;
    start_date: string;
    end_date?: string | null;
    description?: string | null;
    description_bn?: string | null;
}

const { t, locale } = useI18n();
const events = ref<EventItem[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<{ data: EventItem[] }>>('/public/events');
        events.value = res.data.data.data ?? [];
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.events') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div class="grid gap-4 md:grid-cols-2">
                <div v-for="ev in events" :key="ev.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-bold text-slate-900">{{ locale === 'bn' && ev.title_bn ? ev.title_bn : ev.title }}</h2>
                        <AppBadge tone="info">{{ ev.event_type }}</AppBadge>
                    </div>
                    <p class="mt-1 text-xs font-medium text-primary-700">{{ ev.start_date }}{{ ev.end_date ? ` → ${ev.end_date}` : '' }}</p>
                    <p v-if="ev.description || ev.description_bn" class="mt-2 text-sm text-slate-600">
                        {{ locale === 'bn' && ev.description_bn ? ev.description_bn : ev.description }}
                    </p>
                </div>
            </div>
            <p v-if="!loading && events.length === 0" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
        </div>
    </PublicLayout>
</template>
