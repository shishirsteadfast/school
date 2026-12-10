<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface TeacherPayload {
    profile: { employee_code?: string | null; designation?: string | null; designation_bn?: string | null } | null;
    assignments: Array<{
        id: number;
        is_class_teacher: boolean;
        school_class?: { name: string; name_bn?: string | null };
        section?: { name: string; name_bn?: string | null } | null;
        subject?: { name: string; name_bn?: string | null } | null;
    }>;
    routines: Array<{
        id: number;
        school_class?: { name: string; name_bn?: string | null };
        entries: Array<{ id: number; room_number?: string | null; day?: { name: string; name_bn?: string | null }; period?: { name: string; start_time: string }; subject?: { name: string; name_bn?: string | null } }>;
    }>;
    exam_subjects: Array<{
        id: number;
        marks_status: string;
        exam?: { name: string; school_class?: { name: string } };
        subject?: { name: string };
    }>;
    notices: Array<{ id: number; title: string; title_bn?: string | null; body: string; body_bn?: string | null; category: string }>;
}

const { t, locale } = useI18n();
const data = ref<TeacherPayload | null>(null);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<TeacherPayload>>('/portal/teacher');
        data.value = res.data.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.teacherPortal') }}</h1>
                    <p v-if="data?.profile" class="mt-1 text-sm text-slate-600">
                        {{ locale === 'bn' && data.profile.designation_bn ? data.profile.designation_bn : data.profile.designation }}
                        <span v-if="data.profile.employee_code">({{ data.profile.employee_code }})</span>
                    </p>
                </div>
                <div class="flex gap-2 text-xs font-semibold">
                    <RouterLink to="/admin/attendance" class="rounded-lg bg-primary-50 px-3 py-2 text-primary-800 hover:bg-primary-100">{{ t('nav.attendance') }}</RouterLink>
                    <RouterLink to="/admin/homework" class="rounded-lg bg-primary-50 px-3 py-2 text-primary-800 hover:bg-primary-100">{{ t('nav.homework') }}</RouterLink>
                </div>
            </div>

            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>

            <div v-else-if="data" class="grid gap-6 lg:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'নির্ধারিত শ্রেণি ও বিষয়' : 'Assigned Classes & Subjects' }}</h2>
                    <div class="mt-3 divide-y divide-slate-100 text-sm">
                        <div v-for="a in data.assignments" :key="a.id" class="flex items-center justify-between py-2.5">
                            <span>
                                {{ locale === 'bn' && a.school_class?.name_bn ? a.school_class.name_bn : a.school_class?.name }}
                                <span v-if="a.section">({{ a.section.name }})</span> —
                                {{ a.subject ? (locale === 'bn' && a.subject.name_bn ? a.subject.name_bn : a.subject.name) : 'Class Teacher' }}
                            </span>
                            <AppBadge v-if="a.is_class_teacher" tone="success">Class Teacher</AppBadge>
                        </div>
                        <p v-if="data.assignments.length === 0" class="py-4 text-slate-500">{{ t('common.noData') }}</p>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'নম্বর এন্ট্রি তালিকা' : 'Marks Entry Queue' }}</h2>
                        <RouterLink to="/admin/exams" class="text-xs font-semibold text-primary-700 hover:underline">{{ t('nav.examsResults') }} &rarr;</RouterLink>
                    </div>
                    <div class="mt-3 divide-y divide-slate-100 text-sm">
                        <div v-for="es in data.exam_subjects" :key="es.id" class="flex items-center justify-between py-2.5">
                            <span>{{ es.exam?.school_class?.name }} — {{ es.subject?.name }} ({{ es.exam?.name }})</span>
                            <AppBadge :tone="es.marks_status === 'verified' ? 'success' : 'warning'">{{ es.marks_status }}</AppBadge>
                        </div>
                        <p v-if="data.exam_subjects.length === 0" class="py-4 text-slate-500">{{ t('common.noData') }}</p>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'আমার ক্লাস রুটিন' : 'My Published Class Routine' }}</h2>
                    <div class="mt-3 space-y-3 text-sm">
                        <div v-for="rt in data.routines" :key="rt.id" class="space-y-1">
                            <p class="font-semibold text-primary-800">{{ rt.school_class?.name }}</p>
                            <div v-for="e in rt.entries" :key="e.id" class="flex justify-between rounded bg-slate-50 px-3 py-1.5 text-xs">
                                <span>{{ e.day?.name }} &bull; {{ e.period?.name }} ({{ e.period?.start_time?.slice(0, 5) }})</span>
                                <span class="font-medium">{{ e.subject?.name }} {{ e.room_number ? `(Room ${e.room_number})` : '' }}</span>
                            </div>
                        </div>
                        <p v-if="data.routines.length === 0" class="py-4 text-slate-500">{{ t('common.noData') }}</p>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <h2 class="text-base font-bold text-slate-900">{{ t('nav.notices') }}</h2>
                    <div class="mt-3 divide-y divide-slate-100 text-sm">
                        <div v-for="n in data.notices" :key="n.id" class="py-2.5">
                            <p class="font-semibold text-slate-900">{{ locale === 'bn' && n.title_bn ? n.title_bn : n.title }}</p>
                            <p class="mt-0.5 text-xs text-slate-600">{{ locale === 'bn' && n.body_bn ? n.body_bn : n.body }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
