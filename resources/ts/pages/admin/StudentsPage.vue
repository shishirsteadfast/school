<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { Eye, Plus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppDataTable, { type TableColumn } from '@/components/ui/AppDataTable.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse, PaginatedResponse, PaginationMeta } from '@/types/api';

interface StudentRow {
    id: number;
    student_id_code: string;
    admission_roll: string | null;
    name: string;
    name_bn: string | null;
    status: string;
    active_enrollment?: {
        class_roll: number | null;
        school_class?: { id: number; name: string; name_bn?: string | null };
        section?: { id: number; name: string } | null;
    } | null;
    enrollments?: Array<{
        id: number;
        class_roll: number | null;
        status: string;
        academic_session?: { name: string };
        school_class?: { name: string };
        section?: { name: string } | null;
    }>;
    guardians?: Array<{ id: number; name: string; phone: string; pivot?: { relationship: string; is_verified: boolean } }>;
    documents?: Array<{ id: number; title: string; document_type?: string | null }>;
}

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const columns: TableColumn[] = [
    { key: 'student_id_code', label: 'Student ID' },
    { key: 'name', label: 'Student' },
    { key: 'class', label: 'Class / Roll' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const rows = ref<StudentRow[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const search = ref('');
const classFilter = ref('');

const sessions = ref<Array<{ id: number; name: string; is_current: boolean }>>([]);
const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);

const createModalOpen = ref(false);
const saving = ref(false);
const errors = ref<Record<string, string[]>>({});
const createForm = reactive({
    academic_session_id: '',
    school_class_id: '',
    name: '',
    name_bn: '',
    gender: 'male',
    guardian_name: '',
    guardian_phone: '',
    guardian_relationship: 'father',
});

const detailStudent = ref<StudentRow | null>(null);
const transferForm = reactive({ status: 'transferred', reason: '', destination_school: '' });
const guardianForm = reactive({ name: '', phone: '', relationship: 'guardian' });
const docForm = reactive({ title: '', document_type: 'id_card', file: null as File | null });

async function fetchStudents(page = 1): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<PaginatedResponse<StudentRow>>('/students', {
            params: {
                page,
                search: search.value || undefined,
                school_class_id: classFilter.value || undefined,
            },
        });
        rows.value = res.data.data;
        meta.value = res.data.meta;
    } catch (err) {
        error.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
    }
}

async function fetchLookups(): Promise<void> {
    try {
        const [sesRes, clsRes] = await Promise.all([
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_current: boolean }>>>('/academic-sessions'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/classes'),
        ]);
        sessions.value = sesRes.data.data;
        classes.value = clsRes.data.data;
        const current = sessions.value.find((s) => s.is_current);
        if (current) createForm.academic_session_id = String(current.id);
    } catch {
        // Ignore lookup error if limited permissions
    }
}

async function createStudent(): Promise<void> {
    saving.value = true;
    errors.value = {};
    try {
        await http.post('/students', {
            ...createForm,
            academic_session_id: Number(createForm.academic_session_id),
            school_class_id: Number(createForm.school_class_id),
        });
        toast.success(t('common.savedSuccess'));
        createModalOpen.value = false;
        await fetchStudents(1);
    } catch (err) {
        errors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

async function openDetail(row: StudentRow): Promise<void> {
    try {
        const res = await http.get<ApiSuccessResponse<StudentRow>>(`/students/${row.id}`);
        detailStudent.value = res.data.data;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function submitTransition(): Promise<void> {
    if (!detailStudent.value) return;
    try {
        const res = await http.post<ApiSuccessResponse<StudentRow>>(`/students/${detailStudent.value.id}/status`, transferForm);
        detailStudent.value = res.data.data;
        toast.success(t('common.savedSuccess'));
        transferForm.reason = '';
        await fetchStudents(meta.value?.current_page ?? 1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function toggleGuardianVerify(guardianId: number, current: boolean): Promise<void> {
    if (!detailStudent.value) return;
    try {
        await http.patch(`/students/${detailStudent.value.id}/guardians/${guardianId}/verify`, { is_verified: !current });
        toast.success(t('common.savedSuccess'));
        await openDetail(detailStudent.value);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function linkGuardian(): Promise<void> {
    if (!detailStudent.value) return;
    try {
        await http.post(`/students/${detailStudent.value.id}/guardians`, guardianForm);
        toast.success(t('common.savedSuccess'));
        guardianForm.name = '';
        guardianForm.phone = '';
        await openDetail(detailStudent.value);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function uploadStudentDoc(): Promise<void> {
    if (!detailStudent.value || !docForm.file) return;
    try {
        const fd = new FormData();
        fd.append('title', docForm.title);
        fd.append('document_type', docForm.document_type);
        fd.append('file', docForm.file);
        await http.post(`/students/${detailStudent.value.id}/documents`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success(t('common.savedSuccess'));
        docForm.title = '';
        docForm.file = null;
        await openDetail(detailStudent.value);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function handleDocFile(e: Event): void {
    docForm.file = (e.target as HTMLInputElement).files?.[0] ?? null;
}

let timer: ReturnType<typeof setTimeout> | null = null;
watch([search, classFilter], () => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => fetchStudents(1), 250);
});

onMounted(async () => {
    await Promise.all([fetchStudents(1), fetchLookups()]);
});
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.students') }}</template>

        <div class="space-y-4">
            <div class="flex justify-end">
                <AppButton v-if="auth.can('students.create')" @click="createModalOpen = true">
                    <Plus class="h-4 w-4" /> {{ t('common.create') }}
                </AppButton>
            </div>

            <AppDataTable
                v-model:search="search"
                :columns="columns"
                :rows="rows as unknown as Record<string, unknown>[]"
                :loading="loading"
                :error="error"
                :meta="meta"
                @page-change="fetchStudents"
                @retry="fetchStudents(1)"
            >
                <template #filters>
                    <select v-model="classFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                        <option value="">{{ t('common.all') }}</option>
                        <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name_bn || c.name }}</option>
                    </select>
                </template>

                <template #cell-name="{ row }">
                    <div>
                        <p class="font-semibold text-slate-900">{{ (row as unknown as StudentRow).name_bn || (row as unknown as StudentRow).name }}</p>
                        <p v-if="(row as unknown as StudentRow).name_bn" class="text-xs text-slate-500">{{ (row as unknown as StudentRow).name }}</p>
                    </div>
                </template>

                <template #cell-class="{ row }">
                    <span v-if="(row as unknown as StudentRow).active_enrollment" class="text-xs">
                        {{ (row as unknown as StudentRow).active_enrollment?.school_class?.name_bn || (row as unknown as StudentRow).active_enrollment?.school_class?.name }}
                        <span v-if="(row as unknown as StudentRow).active_enrollment?.class_roll">
                            (Roll: {{ (row as unknown as StudentRow).active_enrollment?.class_roll }})
                        </span>
                    </span>
                    <span v-else class="text-xs text-slate-400">—</span>
                </template>

                <template #cell-status="{ value }">
                    <AppBadge :tone="value === 'active' ? 'success' : 'warning'">{{ value }}</AppBadge>
                </template>

                <template #cell-actions="{ row }">
                    <AppButton size="sm" variant="outline" @click="openDetail(row as unknown as StudentRow)">
                        <Eye class="h-4 w-4" /> {{ t('common.view') }}
                    </AppButton>
                </template>
            </AppDataTable>
        </div>

        <AppModal :open="createModalOpen" title="Add Student" size="lg" @close="createModalOpen = false">
            <form class="space-y-4" @submit.prevent="createStudent">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppSelect
                        v-model="createForm.academic_session_id"
                        label="Session"
                        :options="sessions.map((s) => ({ value: s.id, label: s.name }))"
                        required
                    />
                    <AppSelect
                        v-model="createForm.school_class_id"
                        label="Class"
                        placeholder="Select class"
                        :options="classes.map((c) => ({ value: c.id, label: c.name_bn || c.name }))"
                        required
                    />
                    <AppInput v-model="createForm.name" :label="t('common.nameEn')" :error="errors.name" required />
                    <AppInput v-model="createForm.name_bn" :label="t('common.nameBn')" />
                    <AppInput v-model="createForm.guardian_name" label="Guardian Name" :error="errors.guardian_name" required />
                    <AppInput v-model="createForm.guardian_phone" label="Guardian Phone" :error="errors.guardian_phone" required />
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="createModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="saving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(detailStudent)" title="Student Profile" size="lg" @close="detailStudent = null">
            <div v-if="detailStudent" class="space-y-5 text-sm">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p><strong>Student ID:</strong> {{ detailStudent.student_id_code }}</p>
                    <p><strong>Admission Roll:</strong> {{ detailStudent.admission_roll ?? '—' }}</p>
                    <p><strong>Name:</strong> {{ detailStudent.name_bn || detailStudent.name }}</p>
                    <p><strong>Status:</strong> {{ detailStudent.status }}</p>
                </div>

                <div>
                    <h4 class="font-bold text-slate-800">Guardians</h4>
                    <ul class="mt-2 space-y-2 text-xs">
                        <li v-for="g in detailStudent.guardians ?? []" :key="g.id" class="flex items-center justify-between gap-2">
                            <span>{{ g.name }} ({{ g.phone }}) &mdash; {{ g.pivot?.relationship }}</span>
                            <div class="flex items-center gap-2">
                                <AppBadge :tone="g.pivot?.is_verified ? 'success' : 'warning'">
                                    {{ g.pivot?.is_verified ? 'Verified' : 'Unverified' }}
                                </AppBadge>
                                <AppButton
                                    v-if="auth.can('guardians.manage')"
                                    size="sm"
                                    variant="outline"
                                    @click="toggleGuardianVerify(g.id, Boolean(g.pivot?.is_verified))"
                                >
                                    {{ g.pivot?.is_verified ? 'Revoke' : 'Verify' }}
                                </AppButton>
                            </div>
                        </li>
                    </ul>
                    <form v-if="auth.can('guardians.manage')" class="mt-3 grid gap-2 sm:grid-cols-4" @submit.prevent="linkGuardian">
                        <AppInput v-model="guardianForm.name" placeholder="Guardian name" required />
                        <AppInput v-model="guardianForm.phone" placeholder="Phone" required />
                        <AppInput v-model="guardianForm.relationship" placeholder="Relationship" required />
                        <AppButton type="submit" size="sm">Link Guardian</AppButton>
                    </form>
                </div>

                <div v-if="detailStudent.enrollments?.length" class="border-t pt-3">
                    <h4 class="font-bold text-slate-800">Enrollment History</h4>
                    <ul class="mt-1 space-y-1 text-xs text-slate-600">
                        <li v-for="en in detailStudent.enrollments" :key="en.id">
                            {{ en.academic_session?.name }} &bull; {{ en.school_class?.name }} (Roll #{{ en.class_roll ?? '-' }}) &mdash; <strong>{{ en.status }}</strong>
                        </li>
                    </ul>
                </div>

                <div v-if="auth.can('students.update')" class="border-t pt-3">
                    <h4 class="font-bold text-slate-800">Documents ({{ detailStudent.documents?.length ?? 0 }})</h4>
                    <ul v-if="detailStudent.documents?.length" class="mt-1 list-disc space-y-1 pl-5 text-xs text-slate-600">
                        <li v-for="doc in detailStudent.documents" :key="doc.id">{{ doc.title }} ({{ doc.document_type || 'doc' }})</li>
                    </ul>
                    <form class="mt-2 flex flex-wrap items-center gap-2" @submit.prevent="uploadStudentDoc">
                        <AppInput v-model="docForm.title" placeholder="Document title" required />
                        <input type="file" accept=".pdf,image/*" required class="text-xs" @change="handleDocFile" />
                        <AppButton type="submit" size="sm" variant="outline">Upload Document</AppButton>
                    </form>
                </div>

                <form v-if="auth.can('students.transfer') && detailStudent.status === 'active'" class="space-y-3 border-t pt-4" @submit.prevent="submitTransition">
                    <h4 class="font-bold text-slate-800">Transfer / Status Transition</h4>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <AppSelect
                            v-model="transferForm.status"
                            label="New Status"
                            :options="[
                                { value: 'transferred', label: 'Transferred' },
                                { value: 'withdrawn', label: 'Withdrawn' },
                                { value: 'inactive', label: 'Inactive' },
                            ]"
                        />
                        <AppInput v-model="transferForm.destination_school" label="Destination School" />
                    </div>
                    <AppInput v-model="transferForm.reason" label="Reason" required />
                    <AppButton type="submit" variant="danger" size="sm">Update Status</AppButton>
                </form>
            </div>
        </AppModal>
    </PortalLayout>
</template>
