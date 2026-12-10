<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { Check, Eye, FileText, XCircle } from '@lucide/vue';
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

interface ApplicationRow {
    id: number;
    application_no: string;
    student_name: string;
    student_name_bn: string | null;
    date_of_birth: string | null;
    gender: string | null;
    guardian_name: string;
    guardian_relationship: string | null;
    guardian_phone: string;
    address: string | null;
    previous_school: string | null;
    extra_data?: Record<string, unknown> | null;
    internal_notes: string | null;
    rejection_reason: string | null;
    requested_class_id: number;
    status: string;
    academic_session?: { id: number; name: string; name_bn?: string | null };
    requested_class?: { id: number; name: string; name_bn?: string | null };
    documents?: Array<{ id: number; title?: string; document_type?: string; file_path: string }>;
}

interface ApprovalResult {
    student: { student_id_code: string; admission_roll: string };
    enrollment: { class_roll: number | null };
    credentials: {
        student: { login_id: string; phone: string; temporary_password: string } | null;
        guardian: { phone: string; temporary_password: string } | null;
    };
}

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const columns: TableColumn[] = [
    { key: 'application_no', label: 'App No' },
    { key: 'student_name', label: 'Applicant' },
    { key: 'requested_class', label: 'Class' },
    { key: 'guardian_phone', label: 'Guardian Phone' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const rows = ref<ApplicationRow[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const search = ref('');
const statusFilter = ref('');

const detailTarget = ref<ApplicationRow | null>(null);
const reviewNotes = ref('');

const approveTarget = ref<ApplicationRow | null>(null);
const sections = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const approveForm = reactive({ section_id: '', class_roll: '', internal_notes: '' });
const approving = ref(false);
const approvalSummary = ref<ApprovalResult | null>(null);

const rejectTarget = ref<ApplicationRow | null>(null);
const rejectReason = ref('');
const rejecting = ref(false);

async function fetchApplications(page = 1): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<PaginatedResponse<ApplicationRow>>('/admissions', {
            params: { page, search: search.value || undefined, status: statusFilter.value || undefined },
        });
        rows.value = res.data.data;
        meta.value = res.data.meta;
    } catch (err) {
        error.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
    }
}

async function openDetail(row: ApplicationRow): Promise<void> {
    try {
        const res = await http.get<ApiSuccessResponse<ApplicationRow>>(`/admissions/${row.id}`);
        detailTarget.value = res.data.data;
        reviewNotes.value = res.data.data.internal_notes ?? '';
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function markUnderReview(): Promise<void> {
    if (!detailTarget.value) return;
    try {
        const res = await http.post<ApiSuccessResponse<ApplicationRow>>(`/admissions/${detailTarget.value.id}/review`, {
            internal_notes: reviewNotes.value || null,
        });
        detailTarget.value = res.data.data;
        toast.success(t('common.savedSuccess'));
        await fetchApplications(meta.value?.current_page ?? 1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function openApprove(row: ApplicationRow): Promise<void> {
    approveTarget.value = row;
    approveForm.section_id = '';
    approveForm.class_roll = '';
    approveForm.internal_notes = '';
    try {
        const res = await http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/sections', {
            params: { school_class_id: row.requested_class_id, only_active: 1 },
        });
        sections.value = res.data.data;
    } catch {
        sections.value = [];
    }
}

async function submitApprove(): Promise<void> {
    if (!approveTarget.value) return;
    approving.value = true;
    try {
        const res = await http.post<ApiSuccessResponse<ApprovalResult>>(`/admissions/${approveTarget.value.id}/approve`, {
            section_id: approveForm.section_id ? Number(approveForm.section_id) : null,
            class_roll: approveForm.class_roll ? Number(approveForm.class_roll) : null,
            internal_notes: approveForm.internal_notes || null,
        });
        toast.success(t('common.savedSuccess'));
        approveTarget.value = null;
        detailTarget.value = null;
        approvalSummary.value = res.data.data;
        await fetchApplications(meta.value?.current_page ?? 1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        approving.value = false;
    }
}

async function submitReject(): Promise<void> {
    if (!rejectTarget.value) return;
    rejecting.value = true;
    try {
        await http.post(`/admissions/${rejectTarget.value.id}/reject`, {
            rejection_reason: rejectReason.value,
        });
        toast.success(t('common.savedSuccess'));
        rejectTarget.value = null;
        rejectReason.value = '';
        await fetchApplications(meta.value?.current_page ?? 1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        rejecting.value = false;
    }
}

function badgeTone(status: string): 'success' | 'danger' | 'warning' | 'info' | 'neutral' {
    switch (status) {
        case 'approved':
            return 'success';
        case 'rejected':
            return 'danger';
        case 'under_review':
            return 'warning';
        case 'submitted':
            return 'info';
        default:
            return 'neutral';
    }
}

let timer: ReturnType<typeof setTimeout> | null = null;
watch([search, statusFilter], () => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => fetchApplications(1), 250);
});

onMounted(() => fetchApplications(1));
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.admissions') }}</template>

        <AppDataTable
            v-model:search="search"
            :columns="columns"
            :rows="rows as unknown as Record<string, unknown>[]"
            :loading="loading"
            :error="error"
            :meta="meta"
            @page-change="fetchApplications"
            @retry="fetchApplications(1)"
        >
            <template #filters>
                <select v-model="statusFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                    <option value="">{{ t('common.all') }}</option>
                    <option value="submitted">Submitted</option>
                    <option value="under_review">Under Review</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </template>

            <template #cell-student_name="{ row }">
                <div>
                    <p class="font-semibold text-slate-900">
                        {{ (row as unknown as ApplicationRow).student_name_bn || (row as unknown as ApplicationRow).student_name }}
                    </p>
                    <p class="text-xs text-slate-500">{{ (row as unknown as ApplicationRow).guardian_name }}</p>
                </div>
            </template>

            <template #cell-requested_class="{ row }">
                <span>{{ (row as unknown as ApplicationRow).requested_class?.name_bn || (row as unknown as ApplicationRow).requested_class?.name }}</span>
            </template>

            <template #cell-status="{ value }">
                <AppBadge :tone="badgeTone(String(value))">{{ value }}</AppBadge>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-1.5">
                    <a
                        :href="`/api/v1/admissions/${(row as unknown as ApplicationRow).id}/pdf`"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                        title="Download Official Admission Form PDF"
                    >
                        <FileText class="h-3.5 w-3.5 text-primary-700" /> Form PDF
                    </a>
                    <AppButton size="sm" variant="outline" @click="openDetail(row as unknown as ApplicationRow)">
                        <Eye class="h-4 w-4" />
                    </AppButton>
                    <template v-if="!['approved', 'rejected', 'withdrawn'].includes((row as unknown as ApplicationRow).status)">
                        <AppButton v-if="auth.can('admissions.approve')" size="sm" @click="openApprove(row as unknown as ApplicationRow)">
                            <Check class="h-4 w-4" /> Approve
                        </AppButton>
                        <AppButton v-if="auth.can('admissions.reject')" size="sm" variant="danger" @click="rejectTarget = row as unknown as ApplicationRow">
                            <XCircle class="h-4 w-4" /> Reject
                        </AppButton>
                    </template>
                </div>
            </template>
        </AppDataTable>

        <AppModal :open="Boolean(detailTarget)" title="Application Review" size="lg" @close="detailTarget = null">
            <div v-if="detailTarget" class="space-y-4 text-sm">
                <div class="grid gap-2 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                    <p><strong>App No:</strong> {{ detailTarget.application_no }}</p>
                    <p><strong>Status:</strong> {{ detailTarget.status }}</p>
                    <p><strong>Applicant:</strong> {{ detailTarget.student_name_bn || detailTarget.student_name }}</p>
                    <p v-if="detailTarget.student_name && detailTarget.student_name_bn"><strong>English Name:</strong> {{ detailTarget.student_name }}</p>
                    <p><strong>DOB / Gender:</strong> {{ detailTarget.date_of_birth ?? '-' }} / {{ detailTarget.gender ?? '-' }}</p>
                    <p v-if="detailTarget.extra_data?.birth_registration_no"><strong>Birth Reg No:</strong> {{ detailTarget.extra_data.birth_registration_no }}</p>
                    <p><strong>Guardian:</strong> {{ detailTarget.guardian_name }} ({{ detailTarget.guardian_relationship }})</p>
                    <p><strong>Phone:</strong> {{ detailTarget.guardian_phone }}</p>
                    <p v-if="detailTarget.extra_data?.father_name">
                        <strong>Father:</strong> {{ detailTarget.extra_data.father_name }}
                        <span v-if="detailTarget.extra_data.father_occupation"> ({{ detailTarget.extra_data.father_occupation }})</span>
                        <span v-if="detailTarget.extra_data.father_phone"> • {{ detailTarget.extra_data.father_phone }}</span>
                    </p>
                    <p v-if="detailTarget.extra_data?.mother_name">
                        <strong>Mother:</strong> {{ detailTarget.extra_data.mother_name }}
                        <span v-if="detailTarget.extra_data.mother_occupation"> ({{ detailTarget.extra_data.mother_occupation }})</span>
                        <span v-if="detailTarget.extra_data.mother_phone"> • {{ detailTarget.extra_data.mother_phone }}</span>
                    </p>
                    <p class="sm:col-span-2"><strong>Address:</strong> {{ detailTarget.address ?? '-' }}</p>
                    <p v-if="detailTarget.previous_school" class="sm:col-span-2"><strong>Previous School:</strong> {{ detailTarget.previous_school }}</p>
                    <p v-if="detailTarget.extra_data?.previous_result"><strong>Previous Result:</strong> {{ detailTarget.extra_data.previous_result }}</p>
                    <p v-if="detailTarget.extra_data?.tc_number || detailTarget.extra_data?.tc_date">
                        <strong>TC No / Date:</strong> {{ detailTarget.extra_data.tc_number ?? '-' }} / {{ detailTarget.extra_data.tc_date ?? '-' }}
                    </p>
                    <p v-if="detailTarget.rejection_reason" class="text-rose-700 sm:col-span-2"><strong>Rejection Reason:</strong> {{ detailTarget.rejection_reason }}</p>
                </div>

                <div class="flex justify-end">
                    <a
                        :href="`/api/v1/admissions/${detailTarget.id}/pdf`"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-800 hover:bg-primary-100"
                    >
                        <FileText class="h-4 w-4" /> Official Admission Form PDF
                    </a>
                </div>

                <div v-if="detailTarget.documents?.length">
                    <p class="font-semibold text-slate-800">Uploaded Documents</p>
                    <ul class="mt-1 list-disc space-y-1 pl-5 text-xs">
                        <li v-for="doc in detailTarget.documents" :key="doc.id">
                            {{ doc.document_type || doc.title || 'Attachment' }} ({{ doc.file_path }})
                        </li>
                    </ul>
                </div>

                <div v-if="auth.can('admissions.review') && !['approved', 'rejected', 'withdrawn'].includes(detailTarget.status)" class="space-y-3 border-t pt-3">
                    <AppInput v-model="reviewNotes" label="Internal Review Notes" />
                    <div class="flex justify-end gap-2">
                        <AppButton size="sm" variant="outline" @click="markUnderReview">Mark Under Review</AppButton>
                    </div>
                </div>
            </div>
        </AppModal>

        <AppModal :open="Boolean(approveTarget)" title="Approve Admission" size="sm" @close="approveTarget = null">
            <form class="space-y-4" @submit.prevent="submitApprove">
                <AppSelect
                    v-model="approveForm.section_id"
                    label="Section (Optional)"
                    placeholder="Select section"
                    :options="sections.map((s) => ({ value: s.id, label: s.name_bn || s.name }))"
                />
                <AppInput v-model="approveForm.class_roll" type="number" label="Class Roll (blank = auto)" />
                <AppInput v-model="approveForm.internal_notes" label="Internal Notes" />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="approveTarget = null">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="approving">Approve & Enroll</AppButton>
                </div>
            </form>
        </AppModal>

        <AppConfirmDialog
            :open="Boolean(rejectTarget)"
            title="Reject Application"
            :message="rejectTarget ? `Reject ${rejectTarget.application_no}?` : ''"
            :loading="rejecting"
            @cancel="rejectTarget = null"
            @confirm="submitReject"
        >
            <div class="mt-4">
                <AppInput v-model="rejectReason" label="Rejection Reason" required />
            </div>
        </AppConfirmDialog>

        <AppModal :open="Boolean(approvalSummary)" title="Admission Approved — Credentials" size="md" @close="approvalSummary = null">
            <div v-if="approvalSummary" class="space-y-4 text-sm">
                <div class="rounded-xl border border-primary-200 bg-primary-50 p-4">
                    <p><strong>Student ID:</strong> {{ approvalSummary.student.student_id_code }}</p>
                    <p><strong>Admission Roll:</strong> {{ approvalSummary.student.admission_roll }}</p>
                    <p><strong>Class Roll:</strong> {{ approvalSummary.enrollment.class_roll ?? '—' }}</p>
                </div>
                <div v-if="approvalSummary.credentials.student" class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="font-bold">Student Portal Account</p>
                    <p>Login ID: {{ approvalSummary.credentials.student.login_id }}</p>
                    <p>Temp Password: <span class="font-mono font-bold">{{ approvalSummary.credentials.student.temporary_password }}</span></p>
                </div>
                <div v-if="approvalSummary.credentials.guardian" class="rounded-xl border border-sky-200 bg-sky-50 p-4">
                    <p class="font-bold">Guardian Portal Account</p>
                    <p>Phone: {{ approvalSummary.credentials.guardian.phone }}</p>
                    <p>Temp Password: <span class="font-mono font-bold">{{ approvalSummary.credentials.guardian.temporary_password }}</span></p>
                </div>
            </div>
            <template #footer>
                <AppButton @click="approvalSummary = null">{{ t('common.close') }}</AppButton>
            </template>
        </AppModal>
    </PortalLayout>
</template>
