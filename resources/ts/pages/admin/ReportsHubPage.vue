<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { Download, Printer } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { ApiSuccessResponse } from '@/types/api';

const { t, locale } = useI18n();
const auth = useAuthStore();

const families = [
    { value: 'students', label: '1. Student List / শিক্ষার্থী তালিকা' },
    { value: 'admissions', label: '2. Admission Applications / ভর্তি আবেদন' },
    { value: 'roster', label: '3. Class & Section Roster / শ্রেণিভিত্তিক রোস্টার' },
    { value: 'attendance', label: '4. Attendance Register / উপস্থিতি প্রতিবেদন' },
    { value: 'finance-collection', label: '5. Fees & Collection / ফি আদায়' },
    { value: 'finance-due', label: '6. Due & Overdue / বকেয়া ফি' },
    { value: 'results', label: '7. Result & Merit List / ফলাফল ও মেধাতালিকা' },
    { value: 'promotions', label: '8. Promotion History / পদোন্নতি' },
    { value: 'teacher-assignments', label: '9. Teacher Assignments / শিক্ষক দায়িত্ব' },
    { value: 'library', label: '10. Library Circulation / লাইব্রেরি' },
    { value: 'audit-activity', label: '11. Audit Activity / সিস্টেম অডিট লগ' },
];

const family = ref('students');
const columns = ref<string[]>([]);
const rows = ref<Array<Array<string | number>>>([]);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);
const loading = ref(false);

const filters = reactive({
    from_date: '',
    to_date: '',
    status: '',
});

const csvExportUrl = computed(() => {
    const qs = new URLSearchParams({ export: 'csv' });
    if (filters.from_date) qs.set('from_date', filters.from_date);
    if (filters.to_date) qs.set('to_date', filters.to_date);
    if (filters.status) qs.set('status', filters.status);
    return `/api/v1/reports/${family.value}?${qs.toString()}`;
});

async function loadReport(nextPage = 1): Promise<void> {
    loading.value = true;
    page.value = nextPage;
    try {
        const res = await http.get<
            ApiSuccessResponse<{
                columns: string[];
                rows: { data: Array<Array<string | number>>; current_page: number; last_page: number; total: number };
            }>
        >(`/reports/${family.value}`, {
            params: {
                page: nextPage,
                from_date: filters.from_date || undefined,
                to_date: filters.to_date || undefined,
                status: filters.status || undefined,
            },
        });
        columns.value = res.data.data.columns;
        rows.value = res.data.data.rows.data ?? [];
        page.value = res.data.data.rows.current_page ?? 1;
        lastPage.value = res.data.data.rows.last_page ?? 1;
        total.value = res.data.data.rows.total ?? 0;
    } finally {
        loading.value = false;
    }
}

function triggerPrint(): void {
    window.print();
}

watch(family, () => void loadReport(1));
onMounted(() => void loadReport(1));
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.reportsHub') }}</h1>
                <div class="flex items-center gap-2">
                    <a v-if="auth.can('reports.export')" :href="csvExportUrl" class="inline-flex items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700">
                        <Download class="h-4 w-4" /> Export CSV
                    </a>
                    <AppButton variant="outline" size="sm" @click="triggerPrint"><Printer class="h-4 w-4" /> Print</AppButton>
                </div>
            </div>

            <div class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
                <AppSelect v-model="family" :label="locale === 'bn' ? 'প্রতিবেদনের ধরন (১১টি পরিবার)' : 'Report Family (SRS §19.2)'" :options="families" />
                <div>
                    <label class="block text-xs font-medium text-slate-600">From Date</label>
                    <input v-model="filters.from_date" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" />
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600">To Date</label>
                    <input v-model="filters.to_date" type="date" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" />
                </div>
                <div class="flex items-end gap-2">
                    <input v-model="filters.status" placeholder="Status filter" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs" />
                    <AppButton size="sm" :loading="loading" @click="loadReport(1)">Filter</AppButton>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
                            <tr><th v-for="(col, idx) in columns" :key="idx" class="px-4 py-3">{{ col }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(row, rIdx) in rows" :key="rIdx" class="hover:bg-slate-50/70">
                                <td v-for="(cell, cIdx) in row" :key="cIdx" class="px-4 py-2.5 text-slate-700">{{ cell }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="!loading && rows.length === 0" class="p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
                <div v-if="total > 0" class="flex items-center justify-between border-t border-slate-200 px-4 py-3 text-xs text-slate-600">
                    <span>Page {{ page }} / {{ lastPage }} ({{ total }} {{ t('common.records') }})</span>
                    <div class="flex gap-2">
                        <AppButton size="sm" variant="outline" :disabled="page <= 1" @click="loadReport(page - 1)">{{ t('common.previous') }}</AppButton>
                        <AppButton size="sm" variant="outline" :disabled="page >= lastPage" @click="loadReport(page + 1)">{{ t('common.next') }}</AppButton>
                    </div>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
