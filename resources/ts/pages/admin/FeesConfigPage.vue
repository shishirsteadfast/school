<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Plus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface FeeTypeItem {
    id: number;
    name: string;
    name_bn: string | null;
    code: string;
    category: string;
    collection_frequency: string;
    default_amount: string | null;
    is_discount_eligible: boolean;
    is_active: boolean;
}

interface FeeSchemeItem {
    id: number;
    name: string;
    name_bn: string | null;
    code: string;
    benefit_type: string;
    priority: number;
    is_active: boolean;
    rules: Array<{ id: number; fee_type_id: number | null; discount_type: string; discount_value: string }>;
}

interface PaymentMethodItem {
    id: number;
    name: string;
    name_bn: string | null;
    code: string;
    is_default: boolean;
    is_active: boolean;
}

const { t, formatBdt } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const tab = ref<'types' | 'schemes' | 'methods'>('types');
const feeTypes = ref<FeeTypeItem[]>([]);
const schemes = ref<FeeSchemeItem[]>([]);
const methods = ref<PaymentMethodItem[]>([]);
const students = ref<Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }>>([]);

const typeModalOpen = ref(false);
const typeErrors = ref<Record<string, string[]>>({});
const typeForm = reactive({
    name: '',
    name_bn: '',
    code: '',
    category: 'other',
    collection_frequency: 'one_time',
    default_amount: '',
    is_discount_eligible: true,
});

const schemeModalOpen = ref(false);
const schemeErrors = ref<Record<string, string[]>>({});
const schemeForm = reactive({
    name: '',
    name_bn: '',
    code: '',
    benefit_type: 'percentage',
    priority: '20',
    fee_type_id: '',
    discount_type: 'percentage',
    discount_value: '25',
});

const assignSchemeModalOpen = ref(false);
const assignSchemeForm = reactive({
    student_id: '',
    fee_scheme_id: '',
    reason: '',
});

async function load(): Promise<void> {
    try {
        const [ftRes, fsRes, pmRes] = await Promise.all([
            http.get<ApiSuccessResponse<FeeTypeItem[]>>('/fee-types'),
            http.get<ApiSuccessResponse<FeeSchemeItem[]>>('/fee-schemes'),
            http.get<ApiSuccessResponse<PaymentMethodItem[]>>('/payment-methods'),
        ]);
        feeTypes.value = ftRes.data.data;
        schemes.value = fsRes.data.data;
        methods.value = pmRes.data.data;

        if (auth.can('students.view')) {
            const stRes = await http.get<{ data: Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }> }>('/students', {
                params: { per_page: 50 },
            });
            students.value = stRes.data.data;
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createFeeType(): Promise<void> {
    typeErrors.value = {};
    try {
        await http.post('/fee-types', {
            ...typeForm,
            default_amount: typeForm.default_amount ? Number(typeForm.default_amount) : null,
        });
        toast.success(t('common.savedSuccess'));
        typeModalOpen.value = false;
        typeForm.name = '';
        typeForm.name_bn = '';
        typeForm.code = '';
        typeForm.default_amount = '';
        await load();
    } catch (err) {
        typeErrors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createScheme(): Promise<void> {
    schemeErrors.value = {};
    try {
        await http.post('/fee-schemes', {
            name: schemeForm.name,
            name_bn: schemeForm.name_bn || null,
            code: schemeForm.code,
            benefit_type: schemeForm.benefit_type,
            priority: Number(schemeForm.priority || 50),
            rules: [
                {
                    fee_type_id: schemeForm.fee_type_id ? Number(schemeForm.fee_type_id) : null,
                    discount_type: schemeForm.discount_type,
                    discount_value: Number(schemeForm.discount_value || 0),
                },
            ],
        });
        toast.success(t('common.savedSuccess'));
        schemeModalOpen.value = false;
        await load();
    } catch (err) {
        schemeErrors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function assignScheme(): Promise<void> {
    try {
        await http.post(`/students/${assignSchemeForm.student_id}/fee-schemes`, {
            fee_scheme_id: Number(assignSchemeForm.fee_scheme_id),
            reason: assignSchemeForm.reason || null,
        });
        toast.success(t('common.savedSuccess'));
        assignSchemeModalOpen.value = false;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function toggleMethod(method: PaymentMethodItem): Promise<void> {
    try {
        await http.put(`/payment-methods/${method.id}`, { is_active: !method.is_active });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.feesConfig') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <AppButton :variant="tab === 'types' ? 'primary' : 'outline'" size="sm" @click="tab = 'types'">
                        Fee Types
                    </AppButton>
                    <AppButton :variant="tab === 'schemes' ? 'primary' : 'outline'" size="sm" @click="tab = 'schemes'">
                        Concession Schemes
                    </AppButton>
                    <AppButton :variant="tab === 'methods' ? 'primary' : 'outline'" size="sm" @click="tab = 'methods'">
                        Manual Payment Methods
                    </AppButton>
                </div>

                <div class="flex gap-2">
                    <AppButton v-if="tab === 'types' && auth.can('fees.configure')" size="sm" @click="typeModalOpen = true">
                        <Plus class="h-4 w-4" /> New Fee Type
                    </AppButton>
                    <AppButton v-if="tab === 'schemes' && auth.can('fees.assign')" size="sm" variant="outline" @click="assignSchemeModalOpen = true">
                        Assign Scheme to Student
                    </AppButton>
                    <AppButton v-if="tab === 'schemes' && auth.can('fees.configure')" size="sm" @click="schemeModalOpen = true">
                        <Plus class="h-4 w-4" /> New Scheme
                    </AppButton>
                </div>
            </div>

            <div v-if="tab === 'types'" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="ft in feeTypes" :key="ft.id" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="font-bold text-slate-900">{{ ft.name_bn || ft.name }}</p>
                            <p class="text-xs text-slate-500">{{ ft.name }} ({{ ft.code }}) &bull; {{ ft.collection_frequency }}</p>
                        </div>
                        <AppBadge :tone="ft.is_active ? 'success' : 'danger'">{{ ft.is_active ? t('common.active') : t('common.inactive') }}</AppBadge>
                    </div>
                    <p class="mt-3 text-sm font-semibold text-primary-700">
                        {{ ft.default_amount ? formatBdt(ft.default_amount) : 'Structure-based' }}
                    </p>
                </div>
            </div>

            <div v-else-if="tab === 'schemes'" class="grid gap-3 md:grid-cols-2">
                <div v-for="sc in schemes" :key="sc.id" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="font-bold text-slate-900">{{ sc.name_bn || sc.name }}</p>
                            <p class="text-xs text-slate-500">{{ sc.code }} &bull; Priority {{ sc.priority }}</p>
                        </div>
                        <AppBadge tone="info">{{ sc.benefit_type }}</AppBadge>
                    </div>
                    <ul class="mt-3 space-y-1 text-xs text-slate-600">
                        <li v-for="r in sc.rules" :key="r.id">
                            {{ r.discount_type }} ({{ r.discount_value }})
                        </li>
                    </ul>
                </div>
            </div>

            <div v-else class="grid gap-3 sm:grid-cols-2">
                <div v-for="pm in methods" :key="pm.id" class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <div>
                        <p class="font-bold text-slate-900">{{ pm.name_bn || pm.name }}</p>
                        <p class="text-xs text-slate-500">{{ pm.code }} {{ pm.is_default ? '(Default)' : '' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <AppBadge :tone="pm.is_active ? 'success' : 'neutral'">
                            {{ pm.is_active ? t('common.active') : t('common.inactive') }}
                        </AppBadge>
                        <AppButton v-if="auth.can('fees.configure') && !pm.is_default" size="sm" variant="outline" @click="toggleMethod(pm)">
                            {{ pm.is_active ? t('common.deactivate') : t('common.activate') }}
                        </AppButton>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="typeModalOpen" title="Create Fee Type" size="md" @close="typeModalOpen = false">
            <form class="space-y-4" @submit.prevent="createFeeType">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput v-model="typeForm.name" :label="t('common.nameEn')" :error="typeErrors.name" required />
                    <AppInput v-model="typeForm.name_bn" :label="t('common.nameBn')" />
                    <AppInput v-model="typeForm.code" :label="t('common.code')" :error="typeErrors.code" required />
                    <AppSelect
                        v-model="typeForm.collection_frequency"
                        label="Frequency"
                        :options="[
                            { value: 'one_time', label: 'One-time' },
                            { value: 'monthly', label: 'Monthly' },
                            { value: 'yearly', label: 'Yearly' },
                            { value: 'exam_event', label: 'Exam / Event' },
                        ]"
                    />
                    <AppInput v-model="typeForm.default_amount" type="number" label="Default Amount (BDT)" />
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="typeModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="schemeModalOpen" title="Create Fee Concession Scheme" size="md" @close="schemeModalOpen = false">
            <form class="space-y-4" @submit.prevent="createScheme">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput v-model="schemeForm.name" :label="t('common.nameEn')" :error="schemeErrors.name" required />
                    <AppInput v-model="schemeForm.name_bn" :label="t('common.nameBn')" />
                    <AppInput v-model="schemeForm.code" :label="t('common.code')" :error="schemeErrors.code" required />
                    <AppInput v-model="schemeForm.priority" type="number" label="Priority (lower = first)" />
                    <AppSelect
                        v-model="schemeForm.fee_type_id"
                        label="Fee Type (blank = all eligible)"
                        placeholder="All eligible fees"
                        :options="feeTypes.map((ft) => ({ value: ft.id, label: ft.name_bn || ft.name }))"
                    />
                    <AppSelect
                        v-model="schemeForm.discount_type"
                        label="Discount Type"
                        :options="[
                            { value: 'percentage', label: 'Percentage (%)' },
                            { value: 'fixed', label: 'Fixed Amount (৳)' },
                            { value: 'full_waiver', label: '100% Waiver' },
                        ]"
                    />
                    <AppInput v-model="schemeForm.discount_value" type="number" label="Discount Value" />
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="schemeModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="assignSchemeModalOpen" title="Assign Concession Scheme" size="sm" @close="assignSchemeModalOpen = false">
            <form class="space-y-4" @submit.prevent="assignScheme">
                <AppSelect
                    v-model="assignSchemeForm.student_id"
                    label="Student"
                    placeholder="Select student"
                    :options="students.map((s) => ({ value: s.id, label: `${s.student_id_code} — ${s.name_bn || s.name}` }))"
                    required
                />
                <AppSelect
                    v-model="assignSchemeForm.fee_scheme_id"
                    label="Concession Scheme"
                    placeholder="Select scheme"
                    :options="schemes.map((s) => ({ value: s.id, label: s.name_bn || s.name }))"
                    required
                />
                <AppInput v-model="assignSchemeForm.reason" label="Reason" />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="assignSchemeModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
