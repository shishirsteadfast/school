<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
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

interface AttendanceRow {
    id: number;
    attendance_date: string;
    status_code: string;
    remarks: string | null;
    student?: { id: number; student_id_code: string; name: string; name_bn?: string | null };
    staff?: { id: number; name: string; name_bn?: string | null; phone: string };
}

const { t, formatDate } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const tab = ref<'students' | 'staff'>('students');
const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const sessions = ref<Array<{ id: number; name: string; is_current: boolean }>>([]);
const statuses = ref<Array<{ code: string; name: string; name_bn?: string | null }>>([]);
const attendanceRows = ref<AttendanceRow[]>([]);
const staffRows = ref<AttendanceRow[]>([]);
const students = ref<Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }>>([]);
const staffList = ref<Array<{ id: number; name: string; name_bn?: string | null; phone: string }>>([]);

const selectedSessionId = ref('');
const selectedClassId = ref('');
const selectedDate = ref(new Date().toISOString().slice(0, 10));
const marks = ref<Record<number, string>>({});
const staffMarks = ref<Record<number, string>>({});
const saving = ref(false);

const correctTarget = ref<AttendanceRow | null>(null);
const correctScope = ref<'students' | 'staff'>('students');
const correctForm = reactive({ status_code: 'present', reason: '' });

async function loadLookups(): Promise<void> {
    try {
        const [sesRes, clsRes, stRes] = await Promise.all([
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_current: boolean }>>>('/academic-sessions'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/classes'),
            http.get<ApiSuccessResponse<Array<{ code: string; name: string; name_bn?: string | null }>>>('/attendance/statuses'),
        ]);
        sessions.value = sesRes.data.data;
        classes.value = clsRes.data.data;
        statuses.value = stRes.data.data;

        const current = sessions.value.find((s) => s.is_current);
        if (current) selectedSessionId.value = String(current.id);
        if (classes.value[0]) selectedClassId.value = String(classes.value[0].id);

        if (auth.can('users.view')) {
            const usrRes = await http.get<{ data: Array<{ id: number; name: string; name_bn?: string | null; phone: string; roles: string[] }> }>('/users', { params: { per_page: 100 } });
            staffList.value = usrRes.data.data.filter((u) => !u.roles.includes('Student') && !u.roles.includes('Parent / Guardian'));
            const sm: Record<number, string> = {};
            staffList.value.forEach((s) => {
                sm[s.id] = 'present';
            });
            staffMarks.value = sm;
        }

        await loadClassStudentsAndRecords();
        await loadStaffRecords();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function loadClassStudentsAndRecords(): Promise<void> {
    if (!selectedSessionId.value || !selectedClassId.value) return;
    try {
        const [stuRes, attRes] = await Promise.all([
            http.get<{ data: Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }> }>('/students', {
                params: { academic_session_id: selectedSessionId.value, school_class_id: selectedClassId.value, per_page: 100 },
            }),
            http.get<{ data: { data: AttendanceRow[] } }>('/attendance/students', {
                params: { academic_session_id: selectedSessionId.value, school_class_id: selectedClassId.value, attendance_date: selectedDate.value },
            }),
        ]);
        students.value = stuRes.data.data;
        attendanceRows.value = attRes.data.data.data;
        const map: Record<number, string> = {};
        for (const s of students.value) map[s.id] = 'present';
        marks.value = map;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function loadStaffRecords(): Promise<void> {
    try {
        const res = await http.get<{ data: { data: AttendanceRow[] } }>('/attendance/staff', {
            params: { attendance_date: selectedDate.value },
        });
        staffRows.value = res.data.data.data;
    } catch {
        staffRows.value = [];
    }
}

async function submitBulkAttendance(): Promise<void> {
    saving.value = true;
    try {
        await http.post('/attendance/students', {
            academic_session_id: Number(selectedSessionId.value),
            school_class_id: Number(selectedClassId.value),
            attendance_date: selectedDate.value,
            entries: students.value.map((s) => ({ student_id: s.id, status_code: marks.value[s.id] || 'present' })),
        });
        toast.success(t('common.savedSuccess'));
        await loadClassStudentsAndRecords();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

async function submitStaffAttendance(): Promise<void> {
    saving.value = true;
    try {
        await http.post('/attendance/staff', {
            attendance_date: selectedDate.value,
            entries: staffList.value.map((st) => ({ user_id: st.id, status_code: staffMarks.value[st.id] || 'present' })),
        });
        toast.success(t('common.savedSuccess'));
        await loadStaffRecords();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

async function submitCorrection(): Promise<void> {
    if (!correctTarget.value) return;
    try {
        await http.post(`/attendance/${correctScope.value}/${correctTarget.value.id}/correct`, correctForm);
        toast.success(t('common.savedSuccess'));
        correctTarget.value = null;
        correctForm.reason = '';
        await loadClassStudentsAndRecords();
        await loadStaffRecords();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(loadLookups);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.attendance') }}</template>

        <div class="space-y-4">
            <div class="flex gap-2">
                <AppButton :variant="tab === 'students' ? 'primary' : 'outline'" size="sm" @click="tab = 'students'">Student Attendance</AppButton>
                <AppButton :variant="tab === 'staff' ? 'primary' : 'outline'" size="sm" @click="tab = 'staff'; loadStaffRecords()">Teacher & Staff Attendance</AppButton>
            </div>

            <template v-if="tab === 'students'">
                <div class="flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
                    <div class="w-48">
                        <AppSelect v-model="selectedSessionId" label="Session" :options="sessions.map((s) => ({ value: s.id, label: s.name }))" @update:model-value="loadClassStudentsAndRecords" />
                    </div>
                    <div class="w-48">
                        <AppSelect v-model="selectedClassId" label="Class" :options="classes.map((c) => ({ value: c.id, label: c.name_bn || c.name }))" @update:model-value="loadClassStudentsAndRecords" />
                    </div>
                    <div class="w-44">
                        <AppInput v-model="selectedDate" type="date" label="Date" @update:model-value="loadClassStudentsAndRecords" />
                    </div>
                    <AppButton variant="outline" @click="loadClassStudentsAndRecords">Refresh</AppButton>
                </div>

                <div v-if="attendanceRows.length > 0" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <h3 class="mb-3 text-sm font-bold text-slate-900">Recorded Attendance ({{ formatDate(selectedDate) }})</h3>
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                            <tr><th class="px-4 py-2.5">Student</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in attendanceRows" :key="row.id">
                                <td class="px-4 py-2.5 font-medium">{{ row.student?.student_id_code }} &mdash; {{ row.student?.name_bn || row.student?.name }}</td>
                                <td class="px-4 py-2.5"><AppBadge :tone="row.status_code === 'present' ? 'success' : row.status_code === 'absent' ? 'danger' : 'warning'">{{ row.status_code }}</AppBadge></td>
                                <td class="px-4 py-2.5 text-right">
                                    <AppButton v-if="auth.can('attendance.correct')" size="sm" variant="outline" @click="correctScope = 'students'; correctTarget = row; correctForm.status_code = row.status_code">Correct</AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else-if="students.length > 0 && auth.can('attendance.manage')" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <h3 class="mb-3 text-sm font-bold text-slate-900">Mark Daily Attendance</h3>
                    <div class="space-y-2">
                        <div v-for="st in students" :key="st.id" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-100 px-3 py-2">
                            <span class="text-sm font-medium">{{ st.student_id_code }} &mdash; {{ st.name_bn || st.name }}</span>
                            <div class="flex gap-2">
                                <button v-for="stCode in statuses" :key="stCode.code" type="button" class="rounded-lg border px-3 py-1 text-xs font-semibold" :class="marks[st.id] === stCode.code ? 'border-primary-600 bg-primary-50 text-primary-800' : 'border-slate-200 text-slate-600'" @click="marks[st.id] = stCode.code">
                                    {{ stCode.name_bn || stCode.name }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end"><AppButton :loading="saving" @click="submitBulkAttendance">{{ t('common.save') }}</AppButton></div>
                </div>
            </template>

            <template v-else>
                <div class="flex items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
                    <div class="w-44"><AppInput v-model="selectedDate" type="date" label="Date" @update:model-value="loadStaffRecords" /></div>
                    <AppButton variant="outline" @click="loadStaffRecords">Refresh</AppButton>
                </div>

                <div v-if="staffRows.length > 0" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <h3 class="mb-3 text-sm font-bold text-slate-900">Staff Attendance ({{ formatDate(selectedDate) }})</h3>
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-600">
                            <tr><th class="px-4 py-2.5">Staff</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="row in staffRows" :key="row.id">
                                <td class="px-4 py-2.5 font-medium">{{ row.staff?.name_bn || row.staff?.name }} ({{ row.staff?.phone }})</td>
                                <td class="px-4 py-2.5"><AppBadge :tone="row.status_code === 'present' ? 'success' : 'warning'">{{ row.status_code }}</AppBadge></td>
                                <td class="px-4 py-2.5 text-right">
                                    <AppButton v-if="auth.can('attendance.correct')" size="sm" variant="outline" @click="correctScope = 'staff'; correctTarget = row; correctForm.status_code = row.status_code">Correct</AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else-if="staffList.length > 0 && auth.can('attendance.manage')" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <h3 class="mb-3 text-sm font-bold text-slate-900">Mark Staff Attendance</h3>
                    <div class="space-y-2">
                        <div v-for="st in staffList" :key="st.id" class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-slate-100 px-3 py-2">
                            <span class="text-sm font-medium">{{ st.name_bn || st.name }} ({{ st.phone }})</span>
                            <div class="flex gap-2">
                                <button v-for="stCode in statuses" :key="stCode.code" type="button" class="rounded-lg border px-3 py-1 text-xs font-semibold" :class="staffMarks[st.id] === stCode.code ? 'border-primary-600 bg-primary-50 text-primary-800' : 'border-slate-200 text-slate-600'" @click="staffMarks[st.id] = stCode.code">
                                    {{ stCode.name_bn || stCode.name }}
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 flex justify-end"><AppButton :loading="saving" @click="submitStaffAttendance">{{ t('common.save') }}</AppButton></div>
                </div>
            </template>
        </div>

        <AppModal :open="Boolean(correctTarget)" title="Correct Attendance" size="sm" @close="correctTarget = null">
            <form class="space-y-4" @submit.prevent="submitCorrection">
                <AppSelect v-model="correctForm.status_code" label="New Status" :options="statuses.map((s) => ({ value: s.code, label: s.name_bn || s.name }))" required />
                <AppInput v-model="correctForm.reason" label="Correction Reason" required />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="correctTarget = null">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
