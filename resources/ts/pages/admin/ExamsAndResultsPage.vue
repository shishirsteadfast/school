<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Award, Calculator, CheckCircle2, ClipboardEdit, FileText, Plus, Send, ShieldCheck, XCircle } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface ExamSubjectItem {
    id: number;
    subject_id: number;
    full_marks: string;
    pass_marks: string;
    marks_status: string;
    subject?: { name: string; name_bn?: string | null };
    components: Array<{ id: number; name: string; code: string; max_marks: string; pass_marks: string }>;
}

interface ExamItem {
    id: number;
    name: string;
    name_bn: string | null;
    status: string;
    school_class_id: number;
    academic_session_id: number;
    school_class?: { id: number; name: string; name_bn?: string | null };
    exam_type?: { id: number; name: string; name_bn?: string | null };
    subjects: ExamSubjectItem[];
}

interface ExamResultRow {
    id: number;
    student_id: number;
    gpa: string;
    letter_grade: string;
    percentage: string;
    total_marks_obtained: string;
    merit_position: number | null;
    result_status: string;
    student?: { id: number; student_id_code: string; name: string; name_bn?: string | null };
}

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const exams = ref<ExamItem[]>([]);
const sessions = ref<Array<{ id: number; name: string; is_current: boolean }>>([]);
const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const examTypes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const gradingScales = ref<Array<{ id: number; name: string; is_default: boolean }>>([]);
const subjects = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);

const examModal = ref(false);
const examForm = reactive({
    academic_session_id: '',
    school_class_id: '',
    exam_type_id: '',
    grading_scale_id: '',
    name: '',
    name_bn: '',
    pass_policy: 'component_and_total',
    optional_subject_policy: 'bonus_above_2',
    tie_handling: 'competition_rank',
});

const typeModal = ref(false);
const typeForm = reactive({ name: '', name_bn: '', code: '', is_final_exam: false });

const subjectModalExamId = ref<number | null>(null);
const subjectForm = reactive({
    subject_id: '',
    full_marks: '100',
    pass_marks: '33',
    is_optional: false,
    component_mode: 'single',
    custom_components: [{ name: 'Theory', code: 'TH', max_marks: '70', pass_marks: '23' }],
});

const marksModal = ref<{ exam: ExamItem; subject: ExamSubjectItem } | null>(null);
const enrolledStudents = ref<Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }>>([]);
const markGrid = ref<Record<string, string>>({});
const absentFlags = ref<Record<number, boolean>>({});
const savingMarks = ref(false);

const resultsModalExam = ref<ExamItem | null>(null);
const examResults = ref<ExamResultRow[]>([]);

const unpublishTargetExamId = ref<number | null>(null);
const unpublishReason = ref('');

function gridKey(studentId: number, componentId: number): string {
    return `${studentId}:${componentId}`;
}

async function load(): Promise<void> {
    try {
        const [exRes, sesRes, clsRes, etRes, gsRes, subRes] = await Promise.all([
            http.get<ApiSuccessResponse<ExamItem[]>>('/exams'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_current: boolean }>>>('/academic-sessions'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/classes'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/exam-types'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_default: boolean }>>>('/grading-scales'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/subjects'),
        ]);
        exams.value = exRes.data.data;
        sessions.value = sesRes.data.data;
        classes.value = clsRes.data.data;
        examTypes.value = etRes.data.data;
        gradingScales.value = gsRes.data.data;
        subjects.value = subRes.data.data;
        const current = sessions.value.find((s) => s.is_current);
        if (current) examForm.academic_session_id = String(current.id);
        const defScale = gradingScales.value.find((g) => g.is_default);
        if (defScale) examForm.grading_scale_id = String(defScale.id);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createExam(): Promise<void> {
    try {
        await http.post('/exams', {
            academic_session_id: Number(examForm.academic_session_id),
            school_class_id: Number(examForm.school_class_id),
            exam_type_id: Number(examForm.exam_type_id),
            grading_scale_id: examForm.grading_scale_id ? Number(examForm.grading_scale_id) : null,
            name: examForm.name,
            name_bn: examForm.name_bn || null,
            pass_policy: examForm.pass_policy,
            optional_subject_policy: examForm.optional_subject_policy,
            tie_handling: examForm.tie_handling,
        });
        toast.success(t('common.savedSuccess'));
        examModal.value = false;
        examForm.name = '';
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createExamType(): Promise<void> {
    try {
        await http.post('/exam-types', typeForm);
        toast.success(t('common.savedSuccess'));
        typeModal.value = false;
        typeForm.name = '';
        typeForm.code = '';
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function addCustomComponent(): void {
    subjectForm.custom_components.push({ name: 'Viva', code: `COMP${subjectForm.custom_components.length + 1}`, max_marks: '30', pass_marks: '10' });
}

async function configureSubject(): Promise<void> {
    if (!subjectModalExamId.value) return;
    try {
        const full = Number(subjectForm.full_marks);
        let components: Array<{ name: string; code: string; max_marks: number; pass_marks: number }> = [];
        if (subjectForm.component_mode === 'cq_mcq') {
            const cq = Math.round(full * 0.7);
            const mcq = full - cq;
            components = [
                { name: 'CQ', code: 'CQ', max_marks: cq, pass_marks: Math.round(cq * 0.33) },
                { name: 'MCQ', code: 'MCQ', max_marks: mcq, pass_marks: Math.round(mcq * 0.33) },
            ];
        } else if (subjectForm.component_mode === 'cq_mcq_practical') {
            const cq = Math.round(full * 0.5);
            const mcq = Math.round(full * 0.25);
            const prac = full - cq - mcq;
            components = [
                { name: 'CQ', code: 'CQ', max_marks: cq, pass_marks: Math.round(cq * 0.33) },
                { name: 'MCQ', code: 'MCQ', max_marks: mcq, pass_marks: Math.round(mcq * 0.33) },
                { name: 'Practical', code: 'PRAC', max_marks: prac, pass_marks: Math.round(prac * 0.33) },
            ];
        } else if (subjectForm.component_mode === 'custom') {
            components = subjectForm.custom_components.map((c) => ({
                name: c.name,
                code: c.code,
                max_marks: Number(c.max_marks),
                pass_marks: Number(c.pass_marks),
            }));
        } else {
            components = [{ name: 'Total', code: 'TOTAL', max_marks: full, pass_marks: Number(subjectForm.pass_marks) }];
        }

        await http.post(`/exams/${subjectModalExamId.value}/subjects`, {
            subject_id: Number(subjectForm.subject_id),
            full_marks: full,
            pass_marks: Number(subjectForm.pass_marks),
            is_optional: subjectForm.is_optional,
            components,
        });
        toast.success(t('common.savedSuccess'));
        subjectModalExamId.value = null;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function openMarksModal(exam: ExamItem, subject: ExamSubjectItem): Promise<void> {
    marksModal.value = { exam, subject };
    markGrid.value = {};
    absentFlags.value = {};
    try {
        const [stuRes, markRes] = await Promise.all([
            http.get<{ data: Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }> }>('/students', {
                params: { academic_session_id: exam.academic_session_id, school_class_id: exam.school_class_id, per_page: 100 },
            }),
            http.get<ApiSuccessResponse<Array<{ student_id: number; exam_mark_component_id: number; marks_obtained: string | null; is_absent: boolean }>>>(`/exam-subjects/${subject.id}/marks`),
        ]);
        enrolledStudents.value = stuRes.data.data;
        for (const m of markRes.data.data) {
            markGrid.value[gridKey(m.student_id, m.exam_mark_component_id)] = m.marks_obtained !== null ? String(m.marks_obtained) : '';
            if (m.is_absent) absentFlags.value[m.student_id] = true;
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function saveMarks(): Promise<void> {
    if (!marksModal.value) return;
    savingMarks.value = true;
    try {
        const entries: Array<{ student_id: number; component_id: number; marks_obtained: number | null; is_absent: boolean }> = [];
        for (const stu of enrolledStudents.value) {
            const isAbsent = Boolean(absentFlags.value[stu.id]);
            for (const comp of marksModal.value.subject.components) {
                const raw = markGrid.value[gridKey(stu.id, comp.id)];
                entries.push({
                    student_id: stu.id,
                    component_id: comp.id,
                    marks_obtained: isAbsent || raw === '' || raw === undefined ? null : Number(raw),
                    is_absent: isAbsent,
                });
            }
        }
        await http.post(`/exam-subjects/${marksModal.value.subject.id}/marks`, { entries });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        savingMarks.value = false;
    }
}

async function subjectWorkflowAction(examSubjectId: number, action: 'submit' | 'verify'): Promise<void> {
    try {
        await http.post(`/exam-subjects/${examSubjectId}/${action}`);
        toast.success(t('common.savedSuccess'));
        marksModal.value = null;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function runAction(examId: number, action: 'calculate' | 'approve' | 'publish'): Promise<void> {
    try {
        await http.post(`/exams/${examId}/${action}`);
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function confirmUnpublish(): Promise<void> {
    if (!unpublishTargetExamId.value || !unpublishReason.value.trim()) return;
    try {
        await http.post(`/exams/${unpublishTargetExamId.value}/unpublish`, { reason: unpublishReason.value });
        toast.success(t('common.savedSuccess'));
        unpublishTargetExamId.value = null;
        unpublishReason.value = '';
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function openResults(exam: ExamItem): Promise<void> {
    resultsModalExam.value = exam;
    try {
        const res = await http.get<ApiSuccessResponse<{ results: { data: ExamResultRow[] } }>>(`/exams/${exam.id}/results`);
        examResults.value = res.data.data.results.data ?? [];
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.examsResults') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap justify-end gap-2">
                <AppButton v-if="auth.can('exams.manage')" variant="outline" @click="typeModal = true">
                    <Plus class="h-4 w-4" /> Exam Type
                </AppButton>
                <AppButton v-if="auth.can('exams.manage')" @click="examModal = true">
                    <Plus class="h-4 w-4" /> Create Exam
                </AppButton>
            </div>

            <div class="space-y-4">
                <div v-for="exam in exams" :key="exam.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-slate-900">{{ exam.name_bn || exam.name }}</h3>
                            <p class="text-xs text-slate-500">
                                {{ exam.school_class?.name_bn || exam.school_class?.name }} &bull;
                                {{ exam.exam_type?.name_bn || exam.exam_type?.name }}
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <AppBadge :tone="exam.status === 'published' ? 'success' : 'info'">{{ exam.status }}</AppBadge>
                            <AppButton v-if="auth.can('exams.manage')" size="sm" variant="outline" @click="subjectModalExamId = exam.id">+ Subject</AppButton>
                            <AppButton v-if="auth.can('results.calculate')" size="sm" variant="outline" @click="runAction(exam.id, 'calculate')">
                                <Calculator class="h-3.5 w-3.5" /> Calculate
                            </AppButton>
                            <AppButton v-if="auth.can('results.approve')" size="sm" variant="outline" @click="runAction(exam.id, 'approve')">
                                <CheckCircle2 class="h-3.5 w-3.5" /> Approve
                            </AppButton>
                            <AppButton v-if="auth.can('results.publish') && exam.status !== 'published'" size="sm" @click="runAction(exam.id, 'publish')">
                                <Send class="h-3.5 w-3.5" /> Publish
                            </AppButton>
                            <AppButton v-if="auth.can('results.unpublish') && exam.status === 'published'" size="sm" variant="danger" @click="unpublishTargetExamId = exam.id">
                                <XCircle class="h-3.5 w-3.5" /> Unpublish
                            </AppButton>
                            <AppButton v-if="auth.can('reports.view')" size="sm" variant="outline" @click="openResults(exam)">
                                <Award class="h-3.5 w-3.5" /> Results / Merit
                            </AppButton>
                            <a v-if="auth.can('reports.view')" :href="`/api/v1/exams/${exam.id}/tabulation/pdf`" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <FileText class="h-3.5 w-3.5" /> Tabulation PDF
                            </a>
                        </div>
                    </div>

                    <div v-if="exam.subjects.length > 0" class="mt-3 flex flex-wrap gap-2">
                        <button
                            v-for="sub in exam.subjects"
                            :key="sub.id"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-800 hover:border-primary-400 hover:bg-primary-50"
                            @click="openMarksModal(exam, sub)"
                        >
                            <ClipboardEdit class="h-3.5 w-3.5 text-primary-700" />
                            <span>{{ sub.subject?.name_bn || sub.subject?.name }} ({{ sub.full_marks }})</span>
                            <AppBadge :tone="sub.marks_status === 'verified' ? 'success' : 'warning'">{{ sub.marks_status }}</AppBadge>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="typeModal" title="Add Exam Type" size="sm" @close="typeModal = false">
            <form class="space-y-3" @submit.prevent="createExamType">
                <AppInput v-model="typeForm.code" label="Code" placeholder="TERM_FINAL" required />
                <AppInput v-model="typeForm.name" :label="t('common.nameEn')" required />
                <AppInput v-model="typeForm.name_bn" :label="t('common.nameBn')" />
                <label class="flex items-center gap-2 text-xs text-slate-700"><input v-model="typeForm.is_final_exam" type="checkbox" /> Final / Annual Exam for Promotion</label>
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="typeModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="examModal" title="Create Exam" size="md" @close="examModal = false">
            <form class="space-y-3" @submit.prevent="createExam">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppSelect v-model="examForm.school_class_id" label="Class" placeholder="Select class" :options="classes.map((c) => ({ value: c.id, label: c.name_bn || c.name }))" required />
                    <AppSelect v-model="examForm.exam_type_id" label="Exam Type" placeholder="Select type" :options="examTypes.map((et) => ({ value: et.id, label: et.name_bn || et.name }))" required />
                    <AppInput v-model="examForm.name" :label="t('common.nameEn')" required />
                    <AppInput v-model="examForm.name_bn" :label="t('common.nameBn')" />
                    <AppSelect v-model="examForm.pass_policy" label="Pass Policy" :options="[{ value: 'component_and_total', label: 'Component + Subject Total' }, { value: 'subject_total_only', label: 'Subject Total Only' }]" />
                    <AppSelect v-model="examForm.tie_handling" label="Merit Tie Handling" :options="[{ value: 'competition_rank', label: 'Competition (1,1,3)' }, { value: 'dense_rank', label: 'Dense (1,1,2)' }, { value: 'roll_tiebreak', label: 'Tie-break by Roll' }]" />
                </div>
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="examModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(subjectModalExamId)" title="Configure Exam Subject & Mark Components" size="md" @close="subjectModalExamId = null">
            <form class="space-y-4" @submit.prevent="configureSubject">
                <AppSelect v-model="subjectForm.subject_id" label="Subject" placeholder="Select subject" :options="subjects.map((s) => ({ value: s.id, label: s.name_bn || s.name }))" required />
                <div class="grid grid-cols-2 gap-3">
                    <AppInput v-model="subjectForm.full_marks" type="number" label="Full Marks" required />
                    <AppInput v-model="subjectForm.pass_marks" type="number" label="Pass Marks" required />
                </div>
                <label class="flex items-center gap-2 text-xs text-slate-700"><input v-model="subjectForm.is_optional" type="checkbox" /> Optional / 4th Subject</label>
                <AppSelect
                    v-model="subjectForm.component_mode"
                    label="Mark Components Scheme"
                    :options="[
                        { value: 'single', label: 'Direct Total (100%)' },
                        { value: 'cq_mcq', label: 'CQ (70%) + MCQ (30%)' },
                        { value: 'cq_mcq_practical', label: 'CQ (50%) + MCQ (25%) + Practical (25%)' },
                        { value: 'custom', label: 'Custom Components' },
                    ]"
                />
                <div v-if="subjectForm.component_mode === 'custom'" class="space-y-2 rounded-lg border border-slate-200 p-3">
                    <div v-for="(c, idx) in subjectForm.custom_components" :key="idx" class="grid grid-cols-4 gap-2">
                        <AppInput v-model="c.name" placeholder="Name" required />
                        <AppInput v-model="c.code" placeholder="Code" required />
                        <AppInput v-model="c.max_marks" type="number" placeholder="Max" required />
                        <AppInput v-model="c.pass_marks" type="number" placeholder="Pass" required />
                    </div>
                    <AppButton type="button" size="sm" variant="outline" @click="addCustomComponent">+ Add Component</AppButton>
                </div>
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="subjectModalExamId = null">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(marksModal)" :title="marksModal ? `Marks Entry: ${marksModal.subject.subject?.name}` : 'Marks Entry'" size="xl" @close="marksModal = null">
            <div v-if="marksModal" class="space-y-4">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-3 py-2">Student</th>
                                <th class="px-3 py-2">Absent</th>
                                <th v-for="c in marksModal.subject.components" :key="c.id" class="px-3 py-2">{{ c.name }} (/{{ c.max_marks }})</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="stu in enrolledStudents" :key="stu.id">
                                <td class="px-3 py-2 text-xs font-medium">{{ stu.student_id_code }} — {{ stu.name_bn || stu.name }}</td>
                                <td class="px-3 py-2"><input v-model="absentFlags[stu.id]" type="checkbox" /></td>
                                <td v-for="c in marksModal.subject.components" :key="c.id" class="px-3 py-2">
                                    <input
                                        v-model="markGrid[gridKey(stu.id, c.id)]"
                                        type="number"
                                        step="0.5"
                                        :max="c.max_marks"
                                        min="0"
                                        :disabled="Boolean(absentFlags[stu.id])"
                                        class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap justify-end gap-2 border-t pt-3">
                    <AppButton v-if="auth.can('marks.enter')" :loading="savingMarks" @click="saveMarks">{{ t('common.save') }}</AppButton>
                    <AppButton v-if="auth.can('marks.enter')" variant="outline" @click="subjectWorkflowAction(marksModal.subject.id, 'submit')">Submit for Verification</AppButton>
                    <AppButton v-if="auth.can('marks.verify')" variant="outline" @click="subjectWorkflowAction(marksModal.subject.id, 'verify')">
                        <ShieldCheck class="h-4 w-4" /> Verify & Lock
                    </AppButton>
                </div>
            </div>
        </AppModal>

        <AppModal :open="Boolean(resultsModalExam)" :title="resultsModalExam ? `Merit List: ${resultsModalExam.name}` : 'Results'" size="xl" @close="resultsModalExam = null">
            <div v-if="resultsModalExam" class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
                        <tr><th class="px-3 py-2">Rank</th><th class="px-3 py-2">Student</th><th class="px-3 py-2">Total / %</th><th class="px-3 py-2">GPA / Grade</th><th class="px-3 py-2">Marksheet</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="res in examResults" :key="res.id">
                            <td class="px-3 py-2 font-bold">#{{ res.merit_position ?? '-' }}</td>
                            <td class="px-3 py-2">{{ res.student?.student_id_code }} — {{ res.student?.name_bn || res.student?.name }}</td>
                            <td class="px-3 py-2">{{ res.total_marks_obtained }} ({{ res.percentage }}%)</td>
                            <td class="px-3 py-2">{{ res.gpa }} ({{ res.letter_grade }}) &bull; {{ res.result_status }}</td>
                            <td class="px-3 py-2">
                                <a :href="`/api/v1/exams/${resultsModalExam.id}/students/${res.student_id}/marksheet/pdf`" target="_blank" class="text-xs font-semibold text-primary-700 hover:underline">Marksheet PDF</a>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </AppModal>

        <AppModal :open="Boolean(unpublishTargetExamId)" title="Unpublish Result" size="sm" @close="unpublishTargetExamId = null">
            <form class="space-y-3" @submit.prevent="confirmUnpublish">
                <AppInput v-model="unpublishReason" label="Unpublish / Correction Reason (Required)" required />
                <div class="flex justify-end gap-2"><AppButton variant="outline" @click="unpublishTargetExamId = null">{{ t('common.cancel') }}</AppButton><AppButton type="submit" variant="danger">{{ t('common.confirm') }}</AppButton></div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
