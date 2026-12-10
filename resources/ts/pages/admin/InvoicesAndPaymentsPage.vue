<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { Banknote, FileText, Plus, RotateCcw, XCircle } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppDataTable, { type TableColumn } from '@/components/ui/AppDataTable.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse, PaginatedResponse, PaginationMeta } from '@/types/api';

interface InvoiceRow {
    id: number;
    invoice_number: string;
    student_id: number;
    subtotal: string;
    discount_total: string;
    total_payable: string;
    amount_paid: string;
    balance_due: string;
    status: string;
    student?: { id: number; student_id_code: string; name: string; name_bn?: string | null };
}

interface PaymentRow {
    id: number;
    payment_reference: string;
    amount: string;
    paid_at: string;
    status: string;
    student?: { student_id_code: string; name: string; name_bn?: string | null };
    payment_method?: { name: string };
    receipt?: { id: number; receipt_number: string } | null;
}

const { t, formatBdt } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const tab = ref<'invoices' | 'payments'>('invoices');

const columns: TableColumn[] = [
    { key: 'invoice_number', label: 'Invoice No' },
    { key: 'student', label: 'Student' },
    { key: 'total_payable', label: 'Payable', align: 'right' },
    { key: 'balance_due', label: 'Due', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const rows = ref<InvoiceRow[]>([]);
const payments = ref<PaymentRow[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const search = ref('');

const sessions = ref<Array<{ id: number; name: string; is_current: boolean }>>([]);
const students = ref<Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }>>([]);
const feeTypes = ref<Array<{ id: number; name: string; name_bn?: string | null; default_amount: string | null }>>([]);
const paymentMethods = ref<Array<{ id: number; name: string; name_bn?: string | null; is_default: boolean; is_active: boolean }>>([]);

const createModalOpen = ref(false);
const createForm = reactive({ student_id: '', academic_session_id: '', fee_type_id: '', period_key: '2026-01', amount: '' });

const payTarget = ref<InvoiceRow | null>(null);
const payForm = reactive({ payment_method_id: '', amount: '', payer_name: '', remarks: '' });
const paying = ref(false);

const cancelTarget = ref<InvoiceRow | null>(null);
const cancelReason = ref('');

const reverseTarget = ref<PaymentRow | null>(null);
const reverseReason = ref('');

async function fetchInvoices(page = 1): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<PaginatedResponse<InvoiceRow>>('/invoices', { params: { page, search: search.value || undefined } });
        rows.value = res.data.data;
        meta.value = res.data.meta;
    } catch (err) {
        error.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
    }
}

async function fetchPayments(): Promise<void> {
    try {
        const res = await http.get<ApiSuccessResponse<{ data: PaymentRow[] }>>('/payments');
        payments.value = res.data.data.data ?? [];
    } catch {
        payments.value = [];
    }
}

async function fetchLookups(): Promise<void> {
    try {
        const [sesRes, stRes, ftRes, pmRes] = await Promise.all([
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_current: boolean }>>>('/academic-sessions'),
            http.get<{ data: Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }> }>('/students', { params: { per_page: 50 } }),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null; default_amount: string | null }>>>('/fee-types', { params: { only_active: 1 } }),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null; is_default: boolean; is_active: boolean }>>>('/payment-methods'),
        ]);
        sessions.value = sesRes.data.data;
        students.value = stRes.data.data;
        feeTypes.value = ftRes.data.data;
        paymentMethods.value = pmRes.data.data.filter((m) => m.is_active);
        const current = sessions.value.find((s) => s.is_current);
        if (current) createForm.academic_session_id = String(current.id);
        const defMethod = paymentMethods.value.find((m) => m.is_default) ?? paymentMethods.value[0];
        if (defMethod) payForm.payment_method_id = String(defMethod.id);
    } catch {
        // Ignore restricted lookups
    }
}

async function generateInvoice(): Promise<void> {
    try {
        await http.post('/invoices', {
            student_id: Number(createForm.student_id),
            academic_session_id: Number(createForm.academic_session_id),
            items: [{ fee_type_id: Number(createForm.fee_type_id), period_key: createForm.period_key, amount: createForm.amount ? Number(createForm.amount) : null }],
        });
        toast.success(t('common.savedSuccess'));
        createModalOpen.value = false;
        await fetchInvoices(1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function openPay(row: InvoiceRow): void {
    payTarget.value = row;
    payForm.amount = row.balance_due;
    payForm.payer_name = row.student?.name ?? '';
    payForm.remarks = '';
}

async function submitPayment(): Promise<void> {
    if (!payTarget.value) return;
    paying.value = true;
    try {
        const res = await http.post<ApiSuccessResponse<{ receipt?: { id: number } }>>('/payments', {
            student_id: payTarget.value.student_id,
            payment_method_id: Number(payForm.payment_method_id),
            amount: Number(payForm.amount),
            payer_name: payForm.payer_name,
            remarks: payForm.remarks || null,
            allocations: [{ invoice_id: payTarget.value.id, amount: Number(payForm.amount) }],
        });
        toast.success(t('common.savedSuccess'));
        const receiptId = res.data.data.receipt?.id;
        payTarget.value = null;
        await fetchInvoices(meta.value?.current_page ?? 1);
        await fetchPayments();
        if (receiptId) window.open(`/api/v1/receipts/${receiptId}/pdf`, '_blank');
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        paying.value = false;
    }
}

async function confirmCancel(): Promise<void> {
    if (!cancelTarget.value) return;
    try {
        await http.post(`/invoices/${cancelTarget.value.id}/cancel`, { reason: cancelReason.value });
        toast.success(t('common.savedSuccess'));
        cancelTarget.value = null;
        cancelReason.value = '';
        await fetchInvoices(meta.value?.current_page ?? 1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function confirmReverse(): Promise<void> {
    if (!reverseTarget.value) return;
    try {
        await http.post(`/payments/${reverseTarget.value.id}/reverse`, { reason: reverseReason.value });
        toast.success(t('common.savedSuccess'));
        reverseTarget.value = null;
        reverseReason.value = '';
        await Promise.all([fetchPayments(), fetchInvoices(1)]);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

let timer: ReturnType<typeof setTimeout> | null = null;
watch(search, () => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => fetchInvoices(1), 250);
});

onMounted(async () => {
    await Promise.all([fetchInvoices(1), fetchLookups(), fetchPayments()]);
});
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.invoicesPayments') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <AppButton :variant="tab === 'invoices' ? 'primary' : 'outline'" size="sm" @click="tab = 'invoices'">Invoices</AppButton>
                    <AppButton :variant="tab === 'payments' ? 'primary' : 'outline'" size="sm" @click="tab = 'payments'; fetchPayments()">Cash Payments & Receipts</AppButton>
                </div>
                <AppButton v-if="auth.can('invoices.create')" @click="createModalOpen = true">
                    <Plus class="h-4 w-4" /> Generate Invoice
                </AppButton>
            </div>

            <AppDataTable
                v-if="tab === 'invoices'"
                v-model:search="search"
                :columns="columns"
                :rows="rows as unknown as Record<string, unknown>[]"
                :loading="loading"
                :error="error"
                :meta="meta"
                @page-change="fetchInvoices"
                @retry="fetchInvoices(1)"
            >
                <template #cell-student="{ row }">
                    <span class="text-xs font-medium">{{ (row as unknown as InvoiceRow).student?.student_id_code }} &mdash; {{ (row as unknown as InvoiceRow).student?.name_bn || (row as unknown as InvoiceRow).student?.name }}</span>
                </template>
                <template #cell-total_payable="{ value }">{{ formatBdt(String(value)) }}</template>
                <template #cell-balance_due="{ value }">{{ formatBdt(String(value)) }}</template>
                <template #cell-status="{ value }"><AppBadge :tone="value === 'paid' ? 'success' : value === 'cancelled' ? 'danger' : 'warning'">{{ value }}</AppBadge></template>
                <template #cell-actions="{ row }">
                    <div class="flex justify-end gap-1.5">
                        <a :href="`/api/v1/invoices/${(row as unknown as InvoiceRow).id}/pdf`" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"><FileText class="h-3.5 w-3.5" /> PDF</a>
                        <AppButton v-if="auth.can('payments.collect') && Number((row as unknown as InvoiceRow).balance_due) > 0 && (row as unknown as InvoiceRow).status !== 'cancelled'" size="sm" @click="openPay(row as unknown as InvoiceRow)"><Banknote class="h-3.5 w-3.5" /> Collect Cash</AppButton>
                        <AppButton v-if="auth.can('invoices.cancel') && Number((row as unknown as InvoiceRow).amount_paid) === 0 && (row as unknown as InvoiceRow).status !== 'cancelled'" size="sm" variant="danger" @click="cancelTarget = row as unknown as InvoiceRow"><XCircle class="h-3.5 w-3.5" /></AppButton>
                    </div>
                </template>
            </AppDataTable>

            <div v-else class="divide-y divide-slate-100 rounded-xl border border-slate-200 bg-white text-sm">
                <div v-for="p in payments" :key="p.id" class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <p class="font-semibold text-slate-900">{{ p.payment_reference }} &mdash; {{ formatBdt(p.amount) }}</p>
                        <p class="text-xs text-slate-500">{{ p.student?.student_id_code }} {{ p.student?.name }} &bull; {{ p.payment_method?.name }} &bull; {{ p.paid_at }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <AppBadge :tone="p.status === 'completed' ? 'success' : 'danger'">{{ p.status }}</AppBadge>
                        <a v-if="p.receipt" :href="`/api/v1/receipts/${p.receipt.id}/pdf`" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                            <FileText class="h-3.5 w-3.5" /> Reprint {{ p.receipt.receipt_number }}
                        </a>
                        <AppButton v-if="auth.can('payments.reverse') && p.status === 'completed'" size="sm" variant="danger" @click="reverseTarget = p">
                            <RotateCcw class="h-3.5 w-3.5" /> Reverse
                        </AppButton>
                    </div>
                </div>
                <p v-if="payments.length === 0" class="p-8 text-center text-slate-500">{{ t('common.noData') }}</p>
            </div>
        </div>

        <AppModal :open="createModalOpen" title="Generate Invoice" size="md" @close="createModalOpen = false">
            <form class="space-y-4" @submit.prevent="generateInvoice">
                <AppSelect v-model="createForm.student_id" label="Student" placeholder="Select student" :options="students.map((s) => ({ value: s.id, label: `${s.student_id_code} — ${s.name_bn || s.name}` }))" required />
                <AppSelect v-model="createForm.fee_type_id" label="Fee Type" placeholder="Select fee type" :options="feeTypes.map((ft) => ({ value: ft.id, label: ft.name_bn || ft.name }))" required />
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput v-model="createForm.period_key" label="Period / Reference" required />
                    <AppInput v-model="createForm.amount" type="number" label="Amount (blank = default)" />
                </div>
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="createModalOpen = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(payTarget)" title="Collect Cash / Manual Payment" size="sm" @close="payTarget = null">
            <form class="space-y-4" @submit.prevent="submitPayment">
                <AppSelect v-model="payForm.payment_method_id" label="Payment Method" :options="paymentMethods.map((m) => ({ value: m.id, label: m.name_bn || m.name }))" required />
                <AppInput v-model="payForm.amount" type="number" label="Amount (BDT)" required />
                <AppInput v-model="payForm.payer_name" label="Payer Name" />
                <AppInput v-model="payForm.remarks" label="Remarks" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="payTarget = null">{{ t('common.cancel') }}</AppButton><AppButton type="submit" :loading="paying">Collect & Print Receipt</AppButton></div>
            </form>
        </AppModal>

        <AppConfirmDialog :open="Boolean(cancelTarget)" title="Cancel Invoice" :message="cancelTarget ? `Cancel invoice ${cancelTarget.invoice_number}?` : ''" @cancel="cancelTarget = null" @confirm="confirmCancel">
            <div class="mt-4"><AppInput v-model="cancelReason" label="Cancellation Reason" required /></div>
        </AppConfirmDialog>

        <AppConfirmDialog :open="Boolean(reverseTarget)" title="Reverse Payment & Receipt" :message="reverseTarget ? `Reverse payment ${reverseTarget.payment_reference}?` : ''" @cancel="reverseTarget = null" @confirm="confirmReverse">
            <div class="mt-4"><AppInput v-model="reverseReason" label="Reversal Reason (Required)" required /></div>
        </AppConfirmDialog>
    </PortalLayout>
</template>
