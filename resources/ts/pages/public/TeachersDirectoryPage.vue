<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { BookOpen } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface TeacherCard {
    id: number;
    employee_code: string | null;
    name: string;
    name_bn?: string | null;
    designation?: string | null;
    designation_bn?: string | null;
    qualification?: string | null;
    specialization?: string | null;
    bio?: string | null;
    bio_bn?: string | null;
    photo_url?: string | null;
    assignments: Array<{ subject?: string | null; subject_bn?: string | null; class?: string | null; class_bn?: string | null }>;
}

const { t, locale } = useI18n();
const teachers = ref<TeacherCard[]>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<TeacherCard[]>>('/public/teachers');
        teachers.value = res.data.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.teachers') }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ locale === 'bn' ? 'বিদ্যালয়ের নিবেদিত শিক্ষকমণ্ডলীর পরিচিতি' : 'Meet our dedicated academic faculty' }}</p>
            </div>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="teacher in teachers" :key="teacher.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex items-start gap-4">
                        <img v-if="teacher.photo_url" :src="teacher.photo_url" :alt="teacher.name" class="h-14 w-14 rounded-xl object-cover" />
                        <div v-else class="flex h-14 w-14 shrink-0 items-center justify-center rounded-xl bg-primary-100 text-lg font-bold text-primary-800">
                            {{ (teacher.name || 'T').charAt(0) }}
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' && teacher.name_bn ? teacher.name_bn : teacher.name }}</h2>
                            <p class="text-xs font-medium text-primary-700">{{ locale === 'bn' && teacher.designation_bn ? teacher.designation_bn : teacher.designation || 'Teacher' }}</p>
                            <p v-if="teacher.qualification" class="mt-0.5 text-xs text-slate-500">{{ teacher.qualification }}</p>
                        </div>
                    </div>
                    <p v-if="teacher.bio || teacher.bio_bn" class="mt-3 text-xs leading-relaxed text-slate-600">
                        {{ locale === 'bn' && teacher.bio_bn ? teacher.bio_bn : teacher.bio }}
                    </p>
                    <div v-if="teacher.assignments.length" class="mt-3 flex flex-wrap gap-1.5">
                        <AppBadge v-for="(a, idx) in teacher.assignments" :key="idx" tone="info">
                            <BookOpen class="h-3 w-3" />
                            {{ locale === 'bn' && a.class_bn ? a.class_bn : a.class }} - {{ locale === 'bn' && a.subject_bn ? a.subject_bn : a.subject }}
                        </AppBadge>
                    </div>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
