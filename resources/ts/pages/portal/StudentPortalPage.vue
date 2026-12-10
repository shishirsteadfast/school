<script setup lang="ts">
import { onMounted, ref } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface StudentOverview {
    student: { id: number; student_id_code: string; name: string; name_bn?: string | null; status: string };
    active_enrollment?: { class_roll?: number | null; school_class?: { name: string; name_bn?: string | null }; section?: { name: string } | null; academic_session?: { name: string } } | null;
    attendance: { total_days: number; present_days: number; percentage: number; recent: Array<{ id: number; attendance_date: string; status_code: string }> };
    finance: {
        total_due: string;
        invoices: Array<{ id: number; invoice_number: string; total_payable: string; balance_due: string; status: string }>;
        payments: Array<{ id: number; amount: string; paid_at: string; receipt?: { id: number; receipt_number: string } | null }>;
    };
    routine?: {
        id: number;
        entries: Array<{ id: number; day?: { name: string }; period?: { name: string; start_time: string }; subject?: { name: string } }>;
    } | null;
    results: Array<{
        id: number;
        exam_id: number;
        gpa: string;
        letter_grade: string;
        result_status: string;
        merit_position: number | null;
        exam?: { name: string; academic_session?: { name: string }; school_class?: { name: string } };
    }>;
    notices: Array<{ id: number; title: string; title_bn?: string | null; body: string }>;
}

const { t, locale, formatBdt } = useI18n();
const data = ref<StudentOverview | null>(null);
const homeworks = ref<Array<{ id: number; title: string; due_date: string; subject?: { name: string }; completions?: Array<{ status: string; teacher_feedback?: string | null }> }>>([]);
const loading = ref(true);

onMounted(async () => {
    try {
        const [ovRes, hwRes] = await Promise.all([
            http.get<ApiSuccessResponse<StudentOverview>>('/portal/student'),
            http.get<ApiSuccessResponse<{ data: typeof homeworks.value } | typeof homeworks.value>>('/homework'),
        ]);
        data.value = ovRes.data.data;
        homeworks.value = Array.isArray(hwRes.data.data) ? hwRes.data.data : (hwRes.data.data.data ?? []);
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.studentPortal') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>

            <template v-else-if="data">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'শিক্ষার্থী' : 'Student Profile' }}</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ locale === 'bn' && data.student.name_bn ? data.student.name_bn : data.student.name }}</p>
                        <p class="text-xs text-slate-600">{{ data.student.student_id_code }} &bull; {{ data.active_enrollment?.school_class?.name }} (Roll #{{ data.active_enrollment?.class_roll ?? '-' }})</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'উপস্থিতির হার' : 'Attendance Rate' }}</p>
                        <p class="mt-1 text-2xl font-bold text-primary-700">{{ data.attendance.percentage }}%</p>
                        <p class="text-xs text-slate-500">{{ data.attendance.present_days }} / {{ data.attendance.total_days }} days</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'মোট বকেয়া ফি' : 'Total Fee Due' }}</p>
                        <p class="mt-1 text-2xl font-bold text-rose-700">{{ formatBdt(data.finance.total_due) }}</p>
                    </div>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'প্রকাশিত ফলাফল' : 'Published Results Archive' }}</h2>
                        <div class="mt-3 divide-y divide-slate-100 text-sm">
                            <div v-for="r in data.results" :key="r.id" class="flex items-center justify-between py-2.5">
                                <div>
                                    <p class="font-medium text-slate-900">{{ r.exam?.name }} ({{ r.exam?.academic_session?.name }})</p>
                                    <p class="text-xs text-slate-500">GPA {{ r.gpa }} ({{ r.letter_grade }}) &bull; Rank #{{ r.merit_position ?? '-' }}</p>
                                </div>
                                <a :href="`/api/v1/exams/${r.exam_id}/students/${data.student.id}/marksheet/pdf`" target="_blank" rel="noopener" class="text-xs font-semibold text-primary-700 hover:underline">Marksheet PDF</a>
                            </div>
                            <p v-if="data.results.length === 0" class="py-4 text-slate-500">{{ t('common.noData') }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'ইনভয়েস ও রশিদ' : 'Invoices & Receipts' }}</h2>
                        <div class="mt-3 divide-y divide-slate-100 text-sm">
                            <div v-for="inv in data.finance.invoices" :key="inv.id" class="flex items-center justify-between py-2">
                                <span>{{ inv.invoice_number }} ({{ formatBdt(inv.total_payable) }})</span>
                                <AppBadge :tone="inv.status === 'paid' ? 'success' : 'warning'">{{ inv.status }}</AppBadge>
                            </div>
                            <div v-for="p in data.finance.payments" :key="p.id" class="flex items-center justify-between py-2 text-xs text-slate-600">
                                <span>Paid {{ formatBdt(p.amount) }}</span>
                                <a v-if="p.receipt" :href="`/api/v1/receipts/${p.receipt.id}/pdf`" target="_blank" rel="noopener" class="font-semibold text-primary-700 hover:underline">Receipt {{ p.receipt.receipt_number }} PDF</a>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-slate-900">{{ t('nav.routine') }}</h2>
                            <a v-if="data.routine" :href="`/api/v1/public/routines/${data.routine.id}/pdf`" target="_blank" class="text-xs font-semibold text-primary-700 hover:underline">Routine PDF</a>
                        </div>
                        <div v-if="data.routine?.entries?.length" class="mt-3 divide-y divide-slate-100 text-xs">
                            <div v-for="e in data.routine.entries" :key="e.id" class="flex justify-between py-2">
                                <span>{{ e.day?.name }} &bull; {{ e.period?.name }}</span>
                                <span class="font-semibold">{{ e.subject?.name }}</span>
                            </div>
                        </div>
                        <p v-else class="mt-3 text-sm text-slate-500">{{ t('common.noData') }}</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="text-base font-bold text-slate-900">{{ t('nav.homework') }}</h2>
                        <div class="mt-3 divide-y divide-slate-100 text-sm">
                            <div v-for="hw in homeworks" :key="hw.id" class="py-2">
                                <div class="flex justify-between">
                                    <span class="font-medium">{{ hw.title }} ({{ hw.subject?.name }})</span>
                                    <span class="text-xs text-slate-500">Due: {{ hw.due_date }}</span>
                                </div>
                                <p v-if="hw.completions?.length" class="text-xs text-primary-700">
                                    Status: {{ hw.completions[0].status }} {{ hw.completions[0].teacher_feedback ? `— ${hw.completions[0].teacher_feedback}` : '' }}
                                </p>
                            </div>
                            <p v-if="homeworks.length === 0" class="py-3 text-slate-500">{{ t('common.noData') }}</p>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </PortalLayout>
</template>
