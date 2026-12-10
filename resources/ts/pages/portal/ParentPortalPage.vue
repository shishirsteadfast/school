<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface ChildSummary {
    id: number;
    student_id_code: string;
    name: string;
    name_bn?: string | null;
}

interface ChildOverview {
    student: ChildSummary;
    active_enrollment?: { class_roll?: number | null; school_class?: { name: string; name_bn?: string | null } } | null;
    attendance: { total_days: number; present_days: number; percentage: number };
    finance: {
        total_due: string;
        invoices: Array<{ id: number; invoice_number: string; total_payable: string; status: string }>;
        payments: Array<{ id: number; amount: string; receipt?: { id: number; receipt_number: string } | null }>;
    };
    routine?: {
        id: number;
        entries: Array<{ id: number; day?: { name: string }; period?: { name: string }; subject?: { name: string } }>;
    } | null;
    results: Array<{ id: number; exam_id: number; gpa: string; letter_grade: string; exam?: { name: string } }>;
    notices: Array<{ id: number; title: string; title_bn?: string | null; body: string }>;
}

const { t, locale, formatBdt } = useI18n();
const children = ref<ChildSummary[]>([]);
const selectedChildId = ref('');
const overview = ref<ChildOverview | null>(null);
const homeworks = ref<Array<{ id: number; title: string; due_date: string; subject?: { name: string }; completions?: Array<{ status: string; teacher_feedback?: string | null }> }>>([]);
const loading = ref(true);

async function loadChildren(): Promise<void> {
    loading.value = true;
    try {
        const res = await http.get<ApiSuccessResponse<{ children: ChildSummary[] }>>('/portal/guardian/children');
        children.value = res.data.data.children;
        if (children.value.length > 0) selectedChildId.value = String(children.value[0].id);
    } finally {
        loading.value = false;
    }
}

async function loadChildOverview(childId: string): Promise<void> {
    if (!childId) {
        overview.value = null;
        return;
    }
    const [ovRes, hwRes] = await Promise.all([
        http.get<ApiSuccessResponse<ChildOverview>>(`/portal/guardian/children/${childId}`),
        http.get<ApiSuccessResponse<{ data: typeof homeworks.value } | typeof homeworks.value>>('/homework', { params: { student_id: childId } }),
    ]);
    overview.value = ovRes.data.data;
    homeworks.value = Array.isArray(hwRes.data.data) ? hwRes.data.data : (hwRes.data.data.data ?? []);
}

watch(selectedChildId, (id) => {
    if (id) void loadChildOverview(id);
});

onMounted(loadChildren);
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.parentPortal') }}</h1>
                <div class="w-full max-w-xs">
                    <AppSelect v-model="selectedChildId" :label="locale === 'bn' ? 'সন্তান নির্বাচন করুন' : 'Select Linked Child'" :options="children.map((c) => ({ value: c.id, label: `${locale === 'bn' && c.name_bn ? c.name_bn : c.name} (${c.student_id_code})` }))" />
                </div>
            </div>

            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <p v-else-if="children.length === 0" class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500">{{ t('common.noData') }}</p>

            <template v-else-if="overview">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'শ্রেণি ও রোল' : 'Class & Roll' }}</p>
                        <p class="mt-1 text-lg font-bold text-slate-900">{{ overview.active_enrollment?.school_class?.name || '-' }}</p>
                        <p class="text-xs text-slate-500">Roll #{{ overview.active_enrollment?.class_roll ?? '-' }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'উপস্থিতি' : 'Attendance' }}</p>
                        <p class="mt-1 text-2xl font-bold text-primary-700">{{ overview.attendance.percentage }}%</p>
                        <p class="text-xs text-slate-500">{{ overview.attendance.present_days }} / {{ overview.attendance.total_days }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'বকেয়া ফি' : 'Outstanding Fee Due' }}</p>
                        <p class="mt-1 text-2xl font-bold text-rose-700">{{ formatBdt(overview.finance.total_due) }}</p>
                    </div>
                </div>

                <div class="grid gap-6 lg:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'ফলাফল' : 'Published Results' }}</h2>
                        <div class="mt-3 divide-y divide-slate-100 text-sm">
                            <div v-for="r in overview.results" :key="r.id" class="flex items-center justify-between py-2.5">
                                <span>{{ r.exam?.name }} — GPA {{ r.gpa }} ({{ r.letter_grade }})</span>
                                <a :href="`/api/v1/exams/${r.exam_id}/students/${overview.student.id}/marksheet/pdf`" target="_blank" rel="noopener" class="text-xs font-semibold text-primary-700 hover:underline">Marksheet PDF</a>
                            </div>
                            <p v-if="overview.results.length === 0" class="py-4 text-slate-500">{{ t('common.noData') }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' ? 'ফি ও রশিদ' : 'Invoices & Receipts' }}</h2>
                        <div class="mt-3 divide-y divide-slate-100 text-sm">
                            <div v-for="inv in overview.finance.invoices" :key="inv.id" class="flex items-center justify-between py-2">
                                <span>{{ inv.invoice_number }} ({{ formatBdt(inv.total_payable) }})</span>
                                <AppBadge :tone="inv.status === 'paid' ? 'success' : 'warning'">{{ inv.status }}</AppBadge>
                            </div>
                            <div v-for="p in overview.finance.payments" :key="p.id" class="flex items-center justify-between py-2 text-xs text-slate-600">
                                <span>Paid {{ formatBdt(p.amount) }}</span>
                                <a v-if="p.receipt" :href="`/api/v1/receipts/${p.receipt.id}/pdf`" target="_blank" rel="noopener" class="font-semibold text-primary-700 hover:underline">Receipt {{ p.receipt.receipt_number }} PDF</a>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-white p-5">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-bold text-slate-900">{{ t('nav.routine') }}</h2>
                            <a v-if="overview.routine" :href="`/api/v1/public/routines/${overview.routine.id}/pdf`" target="_blank" class="text-xs font-semibold text-primary-700 hover:underline">Routine PDF</a>
                        </div>
                        <div v-if="overview.routine?.entries?.length" class="mt-3 divide-y divide-slate-100 text-xs">
                            <div v-for="e in overview.routine.entries" :key="e.id" class="flex justify-between py-2">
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
                                <p v-if="hw.completions?.length" class="text-xs text-primary-700">Status: {{ hw.completions[0].status }}</p>
                            </div>
                            <p v-if="homeworks.length === 0" class="py-3 text-slate-500">{{ t('common.noData') }}</p>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </PortalLayout>
</template>
