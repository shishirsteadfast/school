<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { ArrowUpCircle, Eye, History, Plus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface SchoolClass {
    id: number;
    name: string;
    name_bn?: string | null;
}

interface AcademicSession {
    id: number;
    name: string;
    name_bn?: string | null;
    is_current: boolean;
}

interface ExamSummary {
    id: number;
    name: string;
    name_bn?: string | null;
    status: string;
    academic_session_id: number;
    school_class_id: number;
}

interface SectionItem {
    id: number;
    school_class_id: number;
    name: string;
}

interface PromotionRule {
    id: number;
    name: string;
    name_bn: string | null;
    source_class_id: number;
    destination_class_id: number | null;
    is_graduation: boolean;
    minimum_gpa: string | null;
    minimum_percentage: string | null;
    max_failed_subjects: number;
    require_all_compulsory_pass: boolean;
    allow_conditional_promotion: boolean;
    repeat_on_fail: boolean;
    require_approved_final_result: boolean;
    roll_generation_policy: string;
    version: number;
    is_active: boolean;
    source_class?: SchoolClass;
    destination_class?: SchoolClass | null;
}

interface PreviewItem {
    student_id: number;
    student_id_code: string;
    student_name: string;
    enrollment_id: number;
    current_class_roll: number | null;
    gpa: string | null;
    percentage: string | null;
    failed_subject_count: number | null;
    merit_position: number | null;
    result_status: string;
    eligible: boolean;
    recommended_decision: string;
    reasons: string[];
}

interface PromotionBatchItem {
    id: number;
    executed_at: string;
    records_count: number;
    notes: string | null;
    rule?: PromotionRule;
    source_class?: SchoolClass;
    destination_class?: SchoolClass | null;
}

interface OverrideState {
    enabled: boolean;
    decision: string;
    reason: string;
}

const { t, locale } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const rules = ref<PromotionRule[]>([]);
const sessions = ref<AcademicSession[]>([]);
const classes = ref<SchoolClass[]>([]);
const sections = ref<SectionItem[]>([]);
const exams = ref<ExamSummary[]>([]);
const batches = ref<PromotionBatchItem[]>([]);
const previewItems = ref<PreviewItem[]>([]);
const previewLoaded = ref(false);
const loading = ref(false);
const executing = ref(false);
const confirmOpen = ref(false);
const ruleModalOpen = ref(false);

const overrides = reactive<Record<number, OverrideState>>({});

const selection = reactive({
    promotion_rule_id: '',
    source_session_id: '',
    destination_session_id: '',
    destination_section_id: '',
    exam_id: '',
    notes: '',
});

const ruleForm = reactive({
    name: '',
    name_bn: '',
    source_class_id: '',
    destination_class_id: '',
    is_graduation: false,
    minimum_gpa: '1.00',
    minimum_percentage: '33',
    max_failed_subjects: '0',
    require_all_compulsory_pass: true,
    allow_conditional_promotion: false,
    repeat_on_fail: true,
    require_approved_final_result: true,
    roll_generation_policy: 'merit_order',
});

const selectedRule = computed(() => rules.value.find((r) => String(r.id) === selection.promotion_rule_id) ?? null);

const filteredExams = computed(() =>
    exams.value.filter(
        (ex) =>
            (!selection.source_session_id || String(ex.academic_session_id) === selection.source_session_id) &&
            (!selectedRule.value || ex.school_class_id === selectedRule.value.source_class_id),
    ),
);

const destinationSections = computed(() =>
    sections.value.filter((s) => selectedRule.value?.destination_class_id && s.school_class_id === selectedRule.value.destination_class_id),
);

const decisionOptions = [
    { value: 'promoted', label: 'Promoted / উত্তীর্ণ' },
    { value: 'conditional', label: 'Conditional / শর্তসাপেক্ষ' },
    { value: 'repeated', label: 'Repeated / পুনঃঅধ্যয়ন' },
    { value: 'manual_exception', label: 'Manual Exception / বিশেষ অনুমোদন' },
    { value: 'graduated', label: 'Graduated / সমাপ্তি' },
];

async function loadData(): Promise<void> {
    loading.value = true;
    try {
        const [rulesRes, sesRes, clsRes, secRes, exRes, histRes] = await Promise.all([
            http.get<ApiSuccessResponse<PromotionRule[]>>('/promotions/rules'),
            http.get<ApiSuccessResponse<AcademicSession[]>>('/academic-sessions'),
            http.get<ApiSuccessResponse<SchoolClass[]>>('/classes'),
            http.get<ApiSuccessResponse<SectionItem[]>>('/sections'),
            http.get<ApiSuccessResponse<ExamSummary[]>>('/exams'),
            http.get<ApiSuccessResponse<{ data: PromotionBatchItem[] }>>('/promotions/history'),
        ]);
        rules.value = rulesRes.data.data;
        sessions.value = sesRes.data.data;
        classes.value = clsRes.data.data;
        sections.value = secRes.data.data;
        exams.value = exRes.data.data;
        batches.value = histRes.data.data.data ?? [];

        const currentSession = sessions.value.find((s) => s.is_current) ?? sessions.value[0];
        if (currentSession && !selection.source_session_id) {
            selection.source_session_id = String(currentSession.id);
        }
        const nextSession = sessions.value.find((s) => !s.is_current && currentSession && s.id !== currentSession.id);
        if (nextSession && !selection.destination_session_id) {
            selection.destination_session_id = String(nextSession.id);
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

async function createRule(): Promise<void> {
    try {
        await http.post('/promotions/rules', {
            name: ruleForm.name,
            name_bn: ruleForm.name_bn || null,
            source_class_id: Number(ruleForm.source_class_id),
            destination_class_id: ruleForm.is_graduation ? null : Number(ruleForm.destination_class_id),
            is_graduation: ruleForm.is_graduation,
            minimum_gpa: ruleForm.minimum_gpa !== '' ? Number(ruleForm.minimum_gpa) : null,
            minimum_percentage: ruleForm.minimum_percentage !== '' ? Number(ruleForm.minimum_percentage) : null,
            max_failed_subjects: Number(ruleForm.max_failed_subjects || 0),
            require_all_compulsory_pass: ruleForm.require_all_compulsory_pass,
            allow_conditional_promotion: ruleForm.allow_conditional_promotion,
            repeat_on_fail: ruleForm.repeat_on_fail,
            require_approved_final_result: ruleForm.require_approved_final_result,
            roll_generation_policy: ruleForm.roll_generation_policy,
        });
        toast.success(t('common.savedSuccess'));
        ruleModalOpen.value = false;
        await loadData();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function runPreview(): Promise<void> {
    if (!selection.promotion_rule_id || !selection.source_session_id) return;
    loading.value = true;
    try {
        const res = await http.post<ApiSuccessResponse<{ items: PreviewItem[] }>>('/promotions/preview', {
            promotion_rule_id: Number(selection.promotion_rule_id),
            source_session_id: Number(selection.source_session_id),
            destination_session_id: selection.destination_session_id ? Number(selection.destination_session_id) : null,
            exam_id: selection.exam_id ? Number(selection.exam_id) : null,
        });
        previewItems.value = res.data.data.items;
        previewLoaded.value = true;
        previewItems.value.forEach((item) => {
            overrides[item.student_id] = {
                enabled: false,
                decision: item.recommended_decision,
                reason: '',
            };
        });
    } catch (err) {
        previewItems.value = [];
        previewLoaded.value = false;
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

async function executePromotion(): Promise<void> {
    executing.value = true;
    try {
        const overridePayload = Object.entries(overrides)
            .filter(([, st]) => st.enabled)
            .map(([studentId, st]) => ({
                student_id: Number(studentId),
                decision: st.decision,
                reason: st.reason,
            }));

        await http.post('/promotions/execute', {
            promotion_rule_id: Number(selection.promotion_rule_id),
            source_session_id: Number(selection.source_session_id),
            destination_session_id: selection.destination_session_id ? Number(selection.destination_session_id) : null,
            destination_section_id: selection.destination_section_id ? Number(selection.destination_section_id) : null,
            exam_id: selection.exam_id ? Number(selection.exam_id) : null,
            notes: selection.notes || null,
            overrides: overridePayload.length > 0 ? overridePayload : null,
        });
        toast.success(t('common.savedSuccess'));
        confirmOpen.value = false;
        previewLoaded.value = false;
        previewItems.value = [];
        await loadData();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        executing.value = false;
    }
}

onMounted(loadData);
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.promotions') }}</h1>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ locale === 'bn' ? 'চূড়ান্ত পরীক্ষার অনুমোদিত ফলাফল যাচাই করে পরবর্তী শিক্ষাবর্ষে শ্রেণি উত্তীর্ণ ও পদোন্নতি সম্পন্ন করুন।' : 'Preview eligibility from approved final results and promote students across academic sessions while preserving full history.' }}
                    </p>
                </div>
                <AppButton v-if="auth.can('promotion.configure')" @click="ruleModalOpen = true">
                    <Plus class="h-4 w-4" />
                    {{ locale === 'bn' ? 'নতুন পদোন্নতি নিয়ম' : 'New Promotion Rule' }}
                </AppButton>
            </div>

            <div class="grid gap-4 rounded-xl border border-slate-200 bg-white p-5 shadow-2xs md:grid-cols-3">
                <AppSelect
                    v-model="selection.promotion_rule_id"
                    :label="locale === 'bn' ? 'পদোন্নতি নিয়ম' : 'Promotion Rule'"
                    :placeholder="locale === 'bn' ? 'নিয়ম নির্বাচন করুন' : 'Select rule'"
                    :options="rules.map((r) => ({ value: r.id, label: (locale === 'bn' && r.name_bn ? r.name_bn : r.name) + ` (v${r.version})` }))"
                />
                <AppSelect
                    v-model="selection.source_session_id"
                    :label="locale === 'bn' ? 'উৎস শিক্ষাবর্ষ' : 'Source Session'"
                    :options="sessions.map((s) => ({ value: s.id, label: locale === 'bn' && s.name_bn ? s.name_bn : s.name }))"
                />
                <AppSelect
                    v-model="selection.destination_session_id"
                    :label="locale === 'bn' ? 'লক্ষ্য শিক্ষাবর্ষ' : 'Destination Session'"
                    :disabled="Boolean(selectedRule?.is_graduation)"
                    :options="sessions.map((s) => ({ value: s.id, label: locale === 'bn' && s.name_bn ? s.name_bn : s.name }))"
                />
                <AppSelect
                    v-model="selection.exam_id"
                    :label="locale === 'bn' ? 'চূড়ান্ত পরীক্ষা (ঐচ্ছিক)' : 'Final Exam (Optional)'"
                    :placeholder="locale === 'bn' ? 'স্বয়ংক্রিয় চূড়ান্ত পরীক্ষা' : 'Auto-detect final exam'"
                    :options="filteredExams.map((e) => ({ value: e.id, label: `${locale === 'bn' && e.name_bn ? e.name_bn : e.name} (${e.status})` }))"
                />
                <AppSelect
                    v-model="selection.destination_section_id"
                    :label="locale === 'bn' ? 'লক্ষ্য শাখা (ঐচ্ছিক)' : 'Destination Section (Optional)'"
                    :disabled="Boolean(selectedRule?.is_graduation)"
                    :placeholder="locale === 'bn' ? 'শাখাবিহীন / পরে নির্ধারিত' : 'Unassigned section'"
                    :options="destinationSections.map((s) => ({ value: s.id, label: s.name }))"
                />
                <div class="flex items-end gap-2">
                    <AppButton variant="outline" :loading="loading" :disabled="!selection.promotion_rule_id" @click="runPreview">
                        <Eye class="h-4 w-4" />
                        {{ locale === 'bn' ? 'যোগ্যতা যাচাই করুন' : 'Preview Eligibility' }}
                    </AppButton>
                    <AppButton
                        v-if="auth.can('promotion.execute') && previewLoaded && previewItems.length > 0"
                        :loading="executing"
                        @click="confirmOpen = true"
                    >
                        <ArrowUpCircle class="h-4 w-4" />
                        {{ locale === 'bn' ? 'পদোন্নতি কার্যকর করুন' : 'Execute Promotion' }}
                    </AppButton>
                </div>
            </div>

            <div v-if="previewLoaded" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                <div class="border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-semibold text-slate-900">
                        {{ locale === 'bn' ? 'যোগ্যতা প্রিভিউ' : 'Eligibility Preview' }} ({{ previewItems.length }})
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
                            <tr>
                                <th class="px-4 py-3">{{ locale === 'bn' ? 'রোল / আইডি' : 'Roll / ID' }}</th>
                                <th class="px-4 py-3">{{ locale === 'bn' ? 'শিক্ষার্থী' : 'Student' }}</th>
                                <th class="px-4 py-3">GPA / %</th>
                                <th class="px-4 py-3">{{ locale === 'bn' ? 'যোগ্যতা ও সিদ্ধান্ত' : 'Decision' }}</th>
                                <th class="px-4 py-3">{{ locale === 'bn' ? 'বিশেষ অনুমোদন' : 'Manual Override' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="item in previewItems" :key="item.student_id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3 font-mono text-xs">
                                    <div class="font-semibold text-slate-900">#{{ item.current_class_roll ?? '-' }}</div>
                                    <div class="text-slate-500">{{ item.student_id_code }}</div>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ item.student_name }}</td>
                                <td class="px-4 py-3 text-xs text-slate-700">
                                    <div>GPA: {{ item.gpa ?? '-' }} | {{ item.percentage ?? '-' }}%</div>
                                    <div class="text-slate-500">Rank: {{ item.merit_position ?? '-' }} | Fails: {{ item.failed_subject_count ?? 0 }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <AppBadge :tone="item.eligible ? 'success' : 'warning'">
                                        {{ item.recommended_decision }}
                                    </AppBadge>
                                    <ul v-if="item.reasons.length" class="mt-1 list-inside list-disc text-xs text-rose-700">
                                        <li v-for="(r, idx) in item.reasons" :key="idx">{{ r }}</li>
                                    </ul>
                                </td>
                                <td class="px-4 py-3">
                                    <label class="flex items-center gap-2 text-xs text-slate-700">
                                        <input v-model="overrides[item.student_id].enabled" type="checkbox" class="rounded border-slate-300" />
                                        {{ locale === 'bn' ? 'সিদ্ধান্ত পরিবর্তন' : 'Override' }}
                                    </label>
                                    <div v-if="overrides[item.student_id]?.enabled" class="mt-2 space-y-1.5">
                                        <AppSelect v-model="overrides[item.student_id].decision" :options="decisionOptions" />
                                        <AppInput
                                            v-model="overrides[item.student_id].reason"
                                            :placeholder="locale === 'bn' ? 'অবশ্যই কারণ উল্লেখ করুন' : 'Required override reason'"
                                        />
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
                <div class="flex items-center gap-2 border-b border-slate-200 px-5 py-3.5">
                    <History class="h-4 w-4 text-primary-700" />
                    <h2 class="text-base font-semibold text-slate-900">{{ locale === 'bn' ? 'পদোন্নতি ইতিহাস' : 'Promotion Execution History' }}</h2>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="batch in batches" :key="batch.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                        <div>
                            <div class="font-medium text-slate-900">
                                #{{ batch.id }} — {{ batch.rule?.name || `${batch.source_class?.name} → ${batch.destination_class?.name || 'Graduated'}` }}
                            </div>
                            <div class="text-xs text-slate-500">{{ batch.executed_at }}</div>
                        </div>
                        <AppBadge tone="info">{{ batch.records_count }} {{ t('common.records') }}</AppBadge>
                    </div>
                    <p v-if="batches.length === 0" class="px-5 py-6 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
                </div>
            </div>
        </div>

        <AppModal :open="ruleModalOpen" :title="locale === 'bn' ? 'পদোন্নতি নিয়ম তৈরি' : 'Create Promotion Rule'" size="lg" @close="ruleModalOpen = false">
            <form class="space-y-4" @submit.prevent="createRule">
                <div class="grid gap-4 md:grid-cols-2">
                    <AppInput v-model="ruleForm.name" :label="t('common.nameEn')" required />
                    <AppInput v-model="ruleForm.name_bn" :label="t('common.nameBn')" />
                    <AppSelect
                        v-model="ruleForm.source_class_id"
                        :label="locale === 'bn' ? 'উৎস শ্রেণি' : 'Source Class'"
                        required
                        :options="classes.map((c) => ({ value: c.id, label: locale === 'bn' && c.name_bn ? c.name_bn : c.name }))"
                    />
                    <AppSelect
                        v-model="ruleForm.destination_class_id"
                        :label="locale === 'bn' ? 'গন্তব্য শ্রেণি' : 'Destination Class'"
                        :disabled="ruleForm.is_graduation"
                        :options="classes.map((c) => ({ value: c.id, label: locale === 'bn' && c.name_bn ? c.name_bn : c.name }))"
                    />
                    <AppInput v-model="ruleForm.minimum_gpa" type="number" step="0.01" label="Minimum GPA" />
                    <AppInput v-model="ruleForm.minimum_percentage" type="number" step="0.01" label="Minimum Percentage" />
                    <AppInput v-model="ruleForm.max_failed_subjects" type="number" label="Max Failed Subjects" />
                    <AppSelect
                        v-model="ruleForm.roll_generation_policy"
                        :label="locale === 'bn' ? 'নতুন রোল নীতি' : 'Roll Generation Policy'"
                        :options="[
                            { value: 'merit_order', label: 'Merit Order' },
                            { value: 'previous_roll', label: 'Preserve Previous Roll' },
                            { value: 'auto_sequential', label: 'Auto Sequential' },
                        ]"
                    />
                </div>
                <div class="flex flex-wrap gap-4 text-sm text-slate-700">
                    <label class="flex items-center gap-2"><input v-model="ruleForm.is_graduation" type="checkbox" /> Graduation / Terminal Class</label>
                    <label class="flex items-center gap-2"><input v-model="ruleForm.require_all_compulsory_pass" type="checkbox" /> Require Compulsory Pass</label>
                    <label class="flex items-center gap-2"><input v-model="ruleForm.allow_conditional_promotion" type="checkbox" /> Conditional Promotion</label>
                    <label class="flex items-center gap-2"><input v-model="ruleForm.repeat_on_fail" type="checkbox" /> Repeat on Fail</label>
                    <label class="flex items-center gap-2"><input v-model="ruleForm.require_approved_final_result" type="checkbox" /> Require Approved Result</label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton variant="outline" type="button" @click="ruleModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppConfirmDialog
            :open="confirmOpen"
            :title="locale === 'bn' ? 'পদোন্নতি নিশ্চিত করুন' : 'Confirm Promotion Execution'"
            :message="locale === 'bn' ? 'এই ব্যাচের সকল শিক্ষার্থীর পরবর্তী শিক্ষাবর্ষে ভর্তি ও রোল নম্বর তৈরি হবে। পূর্বের সকল ইতিহাস অপরিবর্তিত থাকবে।' : 'Selected students will be enrolled in the destination session or graduated. Previous historical records remain intact.'"
            variant="primary"
            :loading="executing"
            @cancel="confirmOpen = false"
            @confirm="executePromotion"
        />
    </PortalLayout>
</template>
