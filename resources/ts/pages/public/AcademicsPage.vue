<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface AcademicClass {
    id: number;
    code: string;
    name: string;
    name_bn?: string | null;
    level_category?: string | null;
    sections: Array<{ id: number; name: string; name_bn?: string | null }>;
    class_subjects: Array<{ id: number; is_optional: boolean; subject?: { name: string; name_bn?: string | null; code: string } }>;
}

const { t, locale } = useI18n();
const classes = ref<AcademicClass[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<AcademicClass[]>>('/public/academics');
        classes.value = res.data.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.academics') }}</h1>
                    <p class="mt-1 text-sm text-slate-600">{{ locale === 'bn' ? 'প্লে থেকে দশম শ্রেণি পর্যন্ত শ্রেণি, শাখা ও পাঠ্যবিষয়সমূহ' : 'Classes, sections, and curriculum from Play to Class 10' }}</p>
                </div>
                <RouterLink to="/routines" class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white hover:bg-primary-700">
                    {{ t('nav.routine') }}
                </RouterLink>
            </div>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div v-for="cls in classes" :key="cls.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg font-bold text-slate-900">{{ locale === 'bn' && cls.name_bn ? cls.name_bn : cls.name }}</h2>
                        <AppBadge tone="neutral">{{ cls.level_category || cls.code }}</AppBadge>
                    </div>
                    <p class="mt-2 text-xs text-slate-500">
                        {{ locale === 'bn' ? 'শাখাসমূহ:' : 'Sections:' }}
                        {{ cls.sections.map((s) => (locale === 'bn' && s.name_bn ? s.name_bn : s.name)).join(', ') || '-' }}
                    </p>
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        <AppBadge v-for="cs in cls.class_subjects" :key="cs.id" :tone="cs.is_optional ? 'warning' : 'success'">
                            {{ locale === 'bn' && cs.subject?.name_bn ? cs.subject.name_bn : cs.subject?.name }}
                        </AppBadge>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
