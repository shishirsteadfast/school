<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface Album {
    id: number;
    title: string;
    title_bn?: string | null;
    description?: string | null;
    description_bn?: string | null;
    event_date?: string | null;
    images: Array<{ id: number; caption?: string | null; caption_bn?: string | null; image_url: string }>;
}

const { t, locale } = useI18n();
const albums = ref<Album[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<Album[]>>('/public/gallery');
        albums.value = res.data.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-7xl space-y-8 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.gallery') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div v-for="album in albums" :key="album.id" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ locale === 'bn' && album.title_bn ? album.title_bn : album.title }}</h2>
                    <p v-if="album.event_date" class="text-xs text-slate-500">{{ album.event_date }}</p>
                    <p v-if="album.description || album.description_bn" class="mt-2 text-sm text-slate-600">
                        {{ locale === 'bn' && album.description_bn ? album.description_bn : album.description }}
                    </p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <figure v-for="img in album.images" :key="img.id" class="overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                        <img :src="img.image_url" :alt="img.caption || album.title" class="h-44 w-full object-cover" />
                        <figcaption v-if="img.caption || img.caption_bn" class="p-2 text-xs text-slate-700">
                            {{ locale === 'bn' && img.caption_bn ? img.caption_bn : img.caption }}
                        </figcaption>
                    </figure>
                </div>
            </div>
            <p v-if="!loading && albums.length === 0" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
        </div>
    </PublicLayout>
</template>
