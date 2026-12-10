<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Printer } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

const { t, formatBdt } = useI18n();
const toast = useToastStore();

const reportType = ref<'collection' | 'monthly' | 'class_wise' | 'fee_types' | 'due' | 'overdue' | 'discounts' | 'cashiers' | 'cancelled'>('collection');
const fromDate = ref(new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().slice(0, 10));
const toDate = ref(new Date().toISOString().slice(0, 10));
const year = ref(String(new Date().getFullYear()));
const loading = ref(false);
const rows = ref<Array<Record<string, unknown>>>([]);
const grandTotal = ref<string | null>(null);
const cancelledData = ref<{ cancelled_invoices: Array<Record<string, unknown>>; reversed_payments: Array<Record<string, unknown>> } | null>(null);

async function load(): Promise<void> {
    loading.value = true;
    rows.value = [];
    grandTotal.value = null;
    cancelledData.value = null;
    try {
        if (reportType.value === 'collection') {
            const res = await http.get<ApiSuccessResponse<{ grand_total: string; rows: Array<Record<string, unknown>> }>>('/reports/finance/collection', { params: { from_date: fromDate.value, to_date: toDate.value } });
            rows.value = res.data.data.rows;
            grandTotal.value = res.data.data.grand_total;
        } else if (reportType.value === 'monthly') {
            const res = await http.get<ApiSuccessResponse<{ grand_total: string; rows: Array<Record<string, unknown>> }>>('/reports/finance/monthly', { params: { year: year.value } });
            rows.value = res.data.data.rows;
            grandTotal.value = res.data.data.grand_total;
        } else if (reportType.value === 'class_wise') {
            const res = await http.get<ApiSuccessResponse<Array<Record<string, unknown>>>>('/reports/finance/class-wise', { params: { from_date: fromDate.value, to_date: toDate.value } });
            rows.value = res.data.data;
        } else if (reportType.value === 'fee_types') {
            const res = await http.get<ApiSuccessResponse<Array<Record<string, unknown>>>>('/reports/finance/fee-types');
            rows.value = res.data.data;
        } else if (reportType.value === 'due' || reportType.value === 'overdue') {
            const res = await http.get<ApiSuccessResponse<{ data: Array<Record<string, unknown>> }>>('/reports/finance/due', { params: { overdue_only: reportType.value === 'overdue' ? 1 : 0 } });
            rows.value = res.data.data.data ?? [];
        } else if (reportType.value === 'discounts') {
            const res = await http.get<ApiSuccessResponse<Array<Record<string, unknown>>>>('/reports/finance/discounts');
            rows.value = res.data.data;
        } else if (reportType.value === 'cashiers') {
            const res = await http.get<ApiSuccessResponse<Array<Record<string, unknown>>>>('/reports/finance/cashiers', { params: { from_date: fromDate.value, to_date: toDate.value } });
            rows.value = res.data.data;
        } else {
            const res = await http.get<ApiSuccessResponse<{ cancelled_invoices: Array<Record<string, unknown>>; reversed_payments: Array<Record<string, unknown>> }>>('/reports/finance/cancelled-reversed');
            cancelledData.value = res.data.data;
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

function triggerPrint(): void {
    window.print();
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.financeReports') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <AppButton v-for="item in [
                        ['collection', 'Daily/Date'],
                        ['monthly', 'Monthly'],
                        ['class_wise', 'Class-Wise'],
                        ['fee_types', 'Fee Types'],
                        ['due', 'Outstanding Due'],
                        ['overdue', 'Overdue'],
                        ['discounts', 'Discounts'],
                        ['cashiers', 'Cashiers'],
                        ['cancelled', 'Cancelled/Reversed'],
                    ]" :key="item[0]" :variant="reportType === item[0] ? 'primary' : 'outline'" size="sm" @click="reportType = item[0] as typeof reportType; load()">
                        {{ item[1] }}
                    </AppButton>
                </div>
                <AppButton variant="outline" size="sm" @click="triggerPrint"><Printer class="h-4 w-4" /> Print</AppButton>
            </div>

            <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <div v-if="['collection', 'class_wise', 'cashiers'].includes(reportType)">
                    <label class="block text-xs font-medium text-slate-600">From</label>
                    <input v-model="fromDate" type="date" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
                </div>
                <div v-if="['collection', 'class_wise', 'cashiers'].includes(reportType)">
                    <label class="block text-xs font-medium text-slate-600">To</label>
                    <input v-model="toDate" type="date" class="mt-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
                </div>
                <div v-if="reportType === 'monthly'">
                    <label class="block text-xs font-medium text-slate-600">Year</label>
                    <input v-model="year" type="number" class="mt-1 w-28 rounded-lg border border-slate-300 px-3 py-1.5 text-sm" />
                </div>
                <AppButton size="sm" :loading="loading" @click="load">Apply Filter</AppButton>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p v-if="grandTotal !== null" class="mb-3 text-lg font-bold text-primary-700">Grand Total: {{ formatBdt(grandTotal) }}</p>
                <div v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</div>
                <div v-else-if="cancelledData" class="grid gap-4 md:grid-cols-2 text-sm">
                    <div>
                        <h3 class="mb-2 font-bold text-slate-800">Cancelled Invoices ({{ cancelledData.cancelled_invoices.length }})</h3>
                        <ul class="divide-y divide-slate-100 text-xs">
                            <li v-for="(inv, idx) in cancelledData.cancelled_invoices" :key="idx" class="py-2">{{ inv.invoice_number }} &bull; {{ inv.cancellation_reason }}</li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="mb-2 font-bold text-slate-800">Reversed Payments ({{ cancelledData.reversed_payments.length }})</h3>
                        <ul class="divide-y divide-slate-100 text-xs">
                            <li v-for="(p, idx) in cancelledData.reversed_payments" :key="idx" class="py-2">{{ p.payment_reference }} &bull; {{ formatBdt(String(p.amount)) }} &bull; {{ p.reversal_reason }}</li>
                        </ul>
                    </div>
                </div>
                <div v-else class="overflow-x-auto">
                    <table v-if="rows.length" class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
                            <tr><th v-for="col in Object.keys(rows[0]).filter((k) => typeof rows[0][k] !== 'object')" :key="col" class="px-3 py-2">{{ col.replace(/_/g, ' ') }}</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(r, idx) in rows" :key="idx">
                                <td v-for="col in Object.keys(rows[0]).filter((k) => typeof rows[0][k] !== 'object')" :key="col" class="px-3 py-2 text-slate-700">{{ r[col] ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
