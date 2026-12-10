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
import type { ApiSuccessResponse, AuthUser } from '@/types/api';

interface SubjectItem {
    id: number;
    name: string;
    name_bn: string | null;
    code: string;
    category: string | null;
    is_active: boolean;
}

interface AcademicSession {
    id: number;
    name: string;
    is_current: boolean;
}

interface SchoolClassItem {
    id: number;
    name: string;
    name_bn: string | null;
    sections: Array<{ id: number; name: string }>;
}

interface ClassSubjectItem {
    id: number;
    is_optional: boolean;
    default_full_marks: string | null;
    default_pass_marks: string | null;
    is_active: boolean;
    academic_session?: AcademicSession;
    school_class?: SchoolClassItem;
    subject?: SubjectItem;
}

interface TeacherAssignmentItem {
    id: number;
    is_class_teacher: boolean;
    is_active: boolean;
    teacher?: AuthUser;
    school_class?: SchoolClassItem;
    section?: { id: number; name: string } | null;
    subject?: SubjectItem | null;
}

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const tab = ref<'subjects' | 'class_subjects' | 'teachers'>('subjects');
const subjects = ref<SubjectItem[]>([]);
const sessions = ref<AcademicSession[]>([]);
const classes = ref<SchoolClassItem[]>([]);
const classSubjects = ref<ClassSubjectItem[]>([]);
const teachers = ref<AuthUser[]>([]);
const assignments = ref<TeacherAssignmentItem[]>([]);

const subjectModalOpen = ref(false);
const subjectErrors = ref<Record<string, string[]>>({});
const subjectSaving = ref(false);
const subjectForm = reactive({
    name: '',
    name_bn: '',
    code: '',
    category: 'Compulsory',
});

const assignSubModalOpen = ref(false);
const assignSubForm = reactive({
    academic_session_id: '',
    school_class_id: '',
    subject_id: '',
    is_optional: false,
    default_full_marks: '100',
    default_pass_marks: '33',
});

const assignTeacherModalOpen = ref(false);
const assignTeacherForm = reactive({
    academic_session_id: '',
    teacher_id: '',
    school_class_id: '',
    section_id: '',
    subject_id: '',
    is_class_teacher: false,
});

async function load(): Promise<void> {
    try {
        const [subRes, sesRes, clsRes, csRes] = await Promise.all([
            http.get<ApiSuccessResponse<SubjectItem[]>>('/subjects'),
            http.get<ApiSuccessResponse<AcademicSession[]>>('/academic-sessions'),
            http.get<ApiSuccessResponse<SchoolClassItem[]>>('/classes'),
            http.get<ApiSuccessResponse<ClassSubjectItem[]>>('/class-subjects'),
        ]);
        subjects.value = subRes.data.data;
        sessions.value = sesRes.data.data;
        classes.value = clsRes.data.data;
        classSubjects.value = csRes.data.data;

        const current = sessions.value.find((s) => s.is_current);
        if (current) {
            assignSubForm.academic_session_id = String(current.id);
            assignTeacherForm.academic_session_id = String(current.id);
        }

        if (auth.can('teachers.view')) {
            const [tchRes, taRes] = await Promise.all([
                http.get<ApiSuccessResponse<AuthUser[]>>('/teachers'),
                http.get<ApiSuccessResponse<TeacherAssignmentItem[]>>('/teacher-assignments'),
            ]);
            teachers.value = tchRes.data.data;
            assignments.value = taRes.data.data;
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createSubject(): Promise<void> {
    subjectSaving.value = true;
    subjectErrors.value = {};
    try {
        await http.post('/subjects', subjectForm);
        toast.success(t('common.savedSuccess'));
        subjectModalOpen.value = false;
        subjectForm.name = '';
        subjectForm.name_bn = '';
        subjectForm.code = '';
        await load();
    } catch (err) {
        subjectErrors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        subjectSaving.value = false;
    }
}

async function assignSubject(): Promise<void> {
    try {
        await http.post('/class-subjects', {
            academic_session_id: Number(assignSubForm.academic_session_id),
            school_class_id: Number(assignSubForm.school_class_id),
            subject_id: Number(assignSubForm.subject_id),
            is_optional: assignSubForm.is_optional,
            default_full_marks: assignSubForm.default_full_marks ? Number(assignSubForm.default_full_marks) : null,
            default_pass_marks: assignSubForm.default_pass_marks ? Number(assignSubForm.default_pass_marks) : null,
        });
        toast.success(t('common.savedSuccess'));
        assignSubModalOpen.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function assignTeacher(): Promise<void> {
    try {
        await http.post('/teacher-assignments', {
            academic_session_id: Number(assignTeacherForm.academic_session_id),
            teacher_id: Number(assignTeacherForm.teacher_id),
            school_class_id: Number(assignTeacherForm.school_class_id),
            section_id: assignTeacherForm.section_id ? Number(assignTeacherForm.section_id) : null,
            subject_id: assignTeacherForm.subject_id ? Number(assignTeacherForm.subject_id) : null,
            is_class_teacher: assignTeacherForm.is_class_teacher,
        });
        toast.success(t('common.savedSuccess'));
        assignTeacherModalOpen.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.subjectsTeachersTitle') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <AppButton :variant="tab === 'subjects' ? 'primary' : 'outline'" size="sm" @click="tab = 'subjects'">
                        Subjects
                    </AppButton>
                    <AppButton :variant="tab === 'class_subjects' ? 'primary' : 'outline'" size="sm" @click="tab = 'class_subjects'">
                        Class Subjects
                    </AppButton>
                    <AppButton v-if="auth.can('teachers.view')" :variant="tab === 'teachers' ? 'primary' : 'outline'" size="sm" @click="tab = 'teachers'">
                        Teacher Assignments
                    </AppButton>
                </div>

                <div class="flex gap-2">
                    <AppButton v-if="tab === 'subjects' && auth.can('subjects.manage')" size="sm" @click="subjectModalOpen = true">
                        <Plus class="h-4 w-4" /> {{ t('common.create') }}
                    </AppButton>
                    <AppButton v-if="tab === 'class_subjects' && auth.can('subjects.manage')" size="sm" @click="assignSubModalOpen = true">
                        <Plus class="h-4 w-4" /> {{ t('admin.assignSubject') }}
                    </AppButton>
                    <AppButton v-if="tab === 'teachers' && auth.can('teachers.manage')" size="sm" @click="assignTeacherModalOpen = true">
                        <Plus class="h-4 w-4" /> {{ t('admin.assignTeacher') }}
                    </AppButton>
                </div>
            </div>

            <div v-if="tab === 'subjects'" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div v-for="sub in subjects" :key="sub.id" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="font-bold text-slate-900">{{ sub.name_bn || sub.name }}</p>
                            <p class="text-xs text-slate-500">{{ sub.name }} ({{ sub.code }})</p>
                        </div>
                        <AppBadge tone="neutral">{{ sub.category || 'General' }}</AppBadge>
                    </div>
                </div>
            </div>

            <div v-else-if="tab === 'class_subjects'" class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-2xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Session</th>
                            <th class="px-4 py-3">Class</th>
                            <th class="px-4 py-3">Subject</th>
                            <th class="px-4 py-3">Type</th>
                            <th class="px-4 py-3">Full / Pass</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="item in classSubjects" :key="item.id">
                            <td class="px-4 py-3">{{ item.academic_session?.name }}</td>
                            <td class="px-4 py-3">{{ item.school_class?.name_bn || item.school_class?.name }}</td>
                            <td class="px-4 py-3 font-medium">{{ item.subject?.name_bn || item.subject?.name }}</td>
                            <td class="px-4 py-3">
                                <AppBadge :tone="item.is_optional ? 'warning' : 'success'">
                                    {{ item.is_optional ? 'Optional' : 'Compulsory' }}
                                </AppBadge>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ item.default_full_marks ?? '—' }} / {{ item.default_pass_marks ?? '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-else class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-2xs">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Teacher</th>
                            <th class="px-4 py-3">Class / Section</th>
                            <th class="px-4 py-3">Subject</th>
                            <th class="px-4 py-3">Role</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ta in assignments" :key="ta.id">
                            <td class="px-4 py-3 font-medium">{{ ta.teacher?.name_bn || ta.teacher?.name }}</td>
                            <td class="px-4 py-3">{{ ta.school_class?.name }} {{ ta.section ? `— ${ta.section.name}` : '' }}</td>
                            <td class="px-4 py-3">{{ ta.subject?.name_bn || ta.subject?.name || 'All' }}</td>
                            <td class="px-4 py-3">
                                <AppBadge v-if="ta.is_class_teacher" tone="success">Class Teacher</AppBadge>
                                <AppBadge v-else tone="neutral">Subject Teacher</AppBadge>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <AppModal :open="subjectModalOpen" :title="t('common.create')" size="sm" @close="subjectModalOpen = false">
            <form class="space-y-4" @submit.prevent="createSubject">
                <AppInput v-model="subjectForm.name" :label="t('common.nameEn')" :error="subjectErrors.name" required />
                <AppInput v-model="subjectForm.name_bn" :label="t('common.nameBn')" :error="subjectErrors.name_bn" />
                <AppInput v-model="subjectForm.code" :label="t('common.code')" :error="subjectErrors.code" required />
                <AppInput v-model="subjectForm.category" label="Category" :error="subjectErrors.category" />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="subjectModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="subjectSaving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="assignSubModalOpen" :title="t('admin.assignSubject')" size="sm" @close="assignSubModalOpen = false">
            <form class="space-y-4" @submit.prevent="assignSubject">
                <AppSelect
                    v-model="assignSubForm.academic_session_id"
                    label="Session"
                    :options="sessions.map((s) => ({ value: s.id, label: s.name }))"
                    required
                />
                <AppSelect
                    v-model="assignSubForm.school_class_id"
                    label="Class"
                    placeholder="Select class"
                    :options="classes.map((c) => ({ value: c.id, label: c.name_bn || c.name }))"
                    required
                />
                <AppSelect
                    v-model="assignSubForm.subject_id"
                    label="Subject"
                    placeholder="Select subject"
                    :options="subjects.map((s) => ({ value: s.id, label: s.name_bn || s.name }))"
                    required
                />
                <div class="grid grid-cols-2 gap-3">
                    <AppInput v-model="assignSubForm.default_full_marks" type="number" label="Full Marks" />
                    <AppInput v-model="assignSubForm.default_pass_marks" type="number" label="Pass Marks" />
                </div>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input v-model="assignSubForm.is_optional" type="checkbox" class="rounded border-slate-300 text-primary-600" />
                    <span>Optional Subject</span>
                </label>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="assignSubModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="assignTeacherModalOpen" :title="t('admin.assignTeacher')" size="sm" @close="assignTeacherModalOpen = false">
            <form class="space-y-4" @submit.prevent="assignTeacher">
                <AppSelect
                    v-model="assignTeacherForm.academic_session_id"
                    label="Session"
                    :options="sessions.map((s) => ({ value: s.id, label: s.name }))"
                    required
                />
                <AppSelect
                    v-model="assignTeacherForm.teacher_id"
                    label="Teacher"
                    placeholder="Select teacher"
                    :options="teachers.map((item) => ({ value: item.id, label: item.name_bn || item.name }))"
                    required
                />
                <AppSelect
                    v-model="assignTeacherForm.school_class_id"
                    label="Class"
                    placeholder="Select class"
                    :options="classes.map((c) => ({ value: c.id, label: c.name_bn || c.name }))"
                    required
                />
                <AppSelect
                    v-model="assignTeacherForm.subject_id"
                    label="Subject"
                    placeholder="All / Class Teacher"
                    :options="subjects.map((s) => ({ value: s.id, label: s.name_bn || s.name }))"
                />
                <label class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input v-model="assignTeacherForm.is_class_teacher" type="checkbox" class="rounded border-slate-300 text-primary-600" />
                    <span>Class Teacher</span>
                </label>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="assignTeacherModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
