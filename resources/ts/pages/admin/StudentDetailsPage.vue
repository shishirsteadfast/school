<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import {
    ArrowLeft,
    Award,
    BookOpen,
    CalendarCheck,
    CreditCard,
    Download,
    Edit3,
    FileText,
    GraduationCap,
    History,
    ShieldCheck,
    Upload,
    UserCheck,
} from '@lucide/vue';
import { useRoute, useRouter } from 'vue-router';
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
import type { StudentFullProfileResponse } from '@/types/student';

const route = useRoute();
const router = useRouter();
const { t, locale, formatBdt } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const studentId = computed(() => Number(route.params.id));

const loading = ref(true);
const error = ref<string | null>(null);
const profile = ref<StudentFullProfileResponse | null>(null);
const activeTab = ref<'overview' | 'attendance' | 'payments' | 'results' | 'records'>('overview');

const sessions = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const attendanceFilters = reactive({
    academic_session_id: '',
    month: '',
    year: '',
});

const statusModalOpen = ref(false);
const savingStatus = ref(false);
const transferForm = reactive({
    status: 'transferred',
    transfer_date: new Date().toISOString().slice(0, 10),
    destination_school: '',
    reason: '',
});

const guardianForm = reactive({ name: '', name_bn: '', phone: '', relationship: 'guardian' });
const linkingGuardian = ref(false);

const docForm = reactive({ title: '', document_type: 'id_card', file: null as File | null });
const uploadingDoc = ref(false);

const expandedResultIds = ref<number[]>([]);

function toggleResultExpand(id: number): void {
    if (expandedResultIds.value.includes(id)) {
        expandedResultIds.value = expandedResultIds.value.filter((x) => x !== id);
    } else {
        expandedResultIds.value = [...expandedResultIds.value, id];
    }
}

async function fetchFullProfile(): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<ApiSuccessResponse<StudentFullProfileResponse>>(`/students/${studentId.value}/full-profile`, {
            params: {
                academic_session_id: attendanceFilters.academic_session_id || undefined,
                month: attendanceFilters.month || undefined,
                year: attendanceFilters.year || undefined,
            },
        });
        profile.value = res.data.data;
        if (profile.value.results.length > 0 && expandedResultIds.value.length === 0) {
            expandedResultIds.value = [profile.value.results[0].id];
        }
    } catch (err) {
        error.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
    }
}

async function fetchSessions(): Promise<void> {
    try {
        const res = await http.get<ApiSuccessResponse<typeof sessions.value>>('/academic-sessions');
        sessions.value = res.data.data;
    } catch {
        // Ignore if session lookup is restricted
    }
}

async function toggleGuardianVerify(guardianId: number, current: boolean): Promise<void> {
    try {
        await http.patch(`/students/${studentId.value}/guardians/${guardianId}/verify`, { is_verified: !current });
        toast.success(t('common.savedSuccess'));
        await fetchFullProfile();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function linkGuardian(): Promise<void> {
    linkingGuardian.value = true;
    try {
        await http.post(`/students/${studentId.value}/guardians`, guardianForm);
        toast.success(t('common.savedSuccess'));
        guardianForm.name = '';
        guardianForm.name_bn = '';
        guardianForm.phone = '';
        await fetchFullProfile();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        linkingGuardian.value = false;
    }
}

function handleDocFile(e: Event): void {
    docForm.file = (e.target as HTMLInputElement).files?.[0] ?? null;
}

async function uploadStudentDoc(): Promise<void> {
    if (!docForm.file) return;
    uploadingDoc.value = true;
    try {
        const fd = new FormData();
        fd.append('title', docForm.title);
        fd.append('document_type', docForm.document_type);
        fd.append('file', docForm.file);
        await http.post(`/students/${studentId.value}/documents`, fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        toast.success(t('common.savedSuccess'));
        docForm.title = '';
        docForm.file = null;
        await fetchFullProfile();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        uploadingDoc.value = false;
    }
}

async function submitStatusTransition(): Promise<void> {
    savingStatus.value = true;
    try {
        await http.post(`/students/${studentId.value}/status`, transferForm);
        toast.success(t('common.savedSuccess'));
        statusModalOpen.value = false;
        transferForm.reason = '';
        transferForm.destination_school = '';
        await fetchFullProfile();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        savingStatus.value = false;
    }
}

function statusTone(status: string): 'success' | 'warning' | 'danger' | 'info' | 'neutral' {
    switch (status) {
        case 'active':
        case 'paid':
        case 'completed':
        case 'passed':
        case 'promoted':
        case 'issued':
        case 'returned':
            return 'success';
        case 'partially_paid':
        case 'under_review':
        case 'late':
        case 'leave':
        case 'pending':
            return 'warning';
        case 'transferred':
        case 'graduated':
            return 'info';
        case 'withdrawn':
        case 'inactive':
        case 'cancelled':
        case 'reversed':
        case 'failed':
        case 'absent':
        case 'overdue':
            return 'danger';
        default:
            return 'neutral';
    }
}

const student = computed(() => profile.value?.student ?? null);

const tabs = computed(() => [
    { id: 'overview' as const, label: locale.value === 'bn' ? 'প্রোফাইল ও ভর্তি তথ্য' : 'Profile & Admission Info', icon: UserCheck },
    { id: 'attendance' as const, label: locale.value === 'bn' ? 'উপস্থিতির ইতিহাস' : 'Attendance History', icon: CalendarCheck },
    { id: 'payments' as const, label: locale.value === 'bn' ? 'পেমেন্ট ও ফি ইতিহাস' : 'Payment & Fee History', icon: CreditCard },
    { id: 'results' as const, label: locale.value === 'bn' ? 'পরীক্ষা ও ফলাফল' : 'Result History', icon: GraduationCap },
    { id: 'records' as const, label: locale.value === 'bn' ? 'অন্যান্য রেকর্ড ও ইতিহাস' : 'Other Records', icon: History },
]);

onMounted(async () => {
    await Promise.all([fetchFullProfile(), fetchSessions()]);
});
</script>

<template>
    <PortalLayout>
        <template #title>{{ locale === 'bn' ? 'শিক্ষার্থীর বিস্তারিত প্রোফাইল ও ইতিহাস' : 'Student Profile & Full History' }}</template>

        <div class="mx-auto max-w-6xl space-y-5">
            <!-- Top Navigation & Actions -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <AppButton variant="outline" size="sm" @click="router.push('/admin/students')">
                    <ArrowLeft class="h-4 w-4" />
                    {{ locale === 'bn' ? 'শিক্ষার্থী তালিকায় ফিরুন' : 'Back to Students' }}
                </AppButton>

                <div v-if="student" class="flex flex-wrap items-center gap-2">
                    <a
                        :href="`/api/v1/students/${student.id}/pdf`"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-800 hover:bg-primary-100"
                    >
                        <FileText class="h-4 w-4" />
                        {{ locale === 'bn' ? 'ভর্তি ফরম PDF' : 'Admission Form PDF' }}
                    </a>
                    <AppButton
                        v-if="auth.can('students.update')"
                        size="sm"
                        variant="outline"
                        @click="router.push(`/admin/students/${student.id}/edit`)"
                    >
                        <Edit3 class="h-4 w-4" />
                        {{ t('common.edit') }}
                    </AppButton>
                    <AppButton
                        v-if="auth.can('students.transfer') && student.status === 'active'"
                        size="sm"
                        variant="danger"
                        @click="statusModalOpen = true"
                    >
                        {{ locale === 'bn' ? 'অবস্থা পরিবর্তন / টি.সি' : 'Transfer / Status' }}
                    </AppButton>
                </div>
            </div>

            <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-sm text-slate-500">
                {{ t('common.loading') }}
            </div>

            <div v-else-if="error" class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-sm text-rose-700">
                <p>{{ error }}</p>
                <AppButton class="mt-3" size="sm" variant="outline" @click="fetchFullProfile">{{ t('common.retry') }}</AppButton>
            </div>

            <template v-else-if="profile && student">
                <!-- Student Hero Card -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-4">
                            <div class="flex h-24 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-300 bg-slate-100 text-lg font-bold text-slate-500">
                                <img
                                    v-if="student.photo_url"
                                    :src="student.photo_url"
                                    :alt="student.name"
                                    class="h-full w-full object-cover"
                                />
                                <span v-else>{{ (student.name_bn || student.name).slice(0, 2).toUpperCase() }}</span>
                            </div>

                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h2 class="text-xl font-extrabold text-slate-900">
                                        {{ student.name_bn || student.name }}
                                    </h2>
                                    <AppBadge :tone="statusTone(student.status)">{{ student.status }}</AppBadge>
                                </div>
                                <p v-if="student.name_bn" class="text-sm font-semibold uppercase tracking-wide text-slate-600">
                                    {{ student.name }}
                                </p>
                                <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 text-xs text-slate-600">
                                    <span><strong>ID:</strong> <span class="font-mono">{{ student.student_id_code }}</span></span>
                                    <span v-if="student.form_number"><strong>ফরম নং:</strong> <span class="font-mono">{{ student.form_number }}</span></span>
                                    <span v-if="student.admission_roll"><strong>Admission Roll:</strong> <span class="font-mono">{{ student.admission_roll }}</span></span>
                                    <span v-if="student.active_enrollment">
                                        <strong>Class:</strong>
                                        {{ student.active_enrollment.school_class?.name_bn || student.active_enrollment.school_class?.name }}
                                        <span v-if="student.active_enrollment.section"> ({{ student.active_enrollment.section.name_bn || student.active_enrollment.section.name }})</span>
                                        <span v-if="student.active_enrollment.class_roll"> &bull; Roll #{{ student.active_enrollment.class_roll }}</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div v-if="student.user" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs space-y-1">
                            <p class="font-bold text-slate-700">{{ locale === 'bn' ? 'পোর্টাল লগইন অ্যাকাউন্ট' : 'Portal Account' }}</p>
                            <p>Login ID: <strong class="font-mono">{{ student.user.login_id || '—' }}</strong></p>
                            <p>Phone: <strong>{{ student.user.phone }}</strong></p>
                            <p>
                                Account:
                                <AppBadge :tone="student.user.is_active ? 'success' : 'danger'">
                                    {{ student.user.is_active ? t('common.active') : t('common.inactive') }}
                                </AppBadge>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Summary KPI Strip -->
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-medium text-slate-500">{{ locale === 'bn' ? 'উপস্থিতির হার' : 'Attendance Rate' }}</p>
                        <p class="mt-1 text-2xl font-extrabold text-primary-700">{{ profile.attendance.summary.attendance_percentage }}%</p>
                        <p class="text-xs text-slate-500">
                            {{ profile.attendance.summary.counted_present }} / {{ profile.attendance.summary.total_days }}
                            {{ locale === 'bn' ? 'দিন উপস্থিত' : 'days present' }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-medium text-slate-500">{{ locale === 'bn' ? 'মোট পরিশোধিত ফি' : 'Total Fee Paid' }}</p>
                        <p class="mt-1 text-2xl font-extrabold text-secondary-700">{{ formatBdt(profile.finance.summary.total_paid) }}</p>
                        <p class="text-xs text-rose-600 font-semibold">
                            {{ locale === 'bn' ? 'বকেয়া:' : 'Due:' }} {{ formatBdt(profile.finance.summary.total_due) }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-medium text-slate-500">{{ locale === 'bn' ? 'পরীক্ষার ফলাফল' : 'Exam Results' }}</p>
                        <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ profile.results.length }}</p>
                        <p class="text-xs text-slate-500">
                            <template v-if="profile.results[0]">
                                {{ locale === 'bn' ? 'সর্বশেষ:' : 'Latest:' }} GPA {{ profile.results[0].gpa }} ({{ profile.results[0].letter_grade }})
                            </template>
                            <template v-else>{{ t('common.noData') }}</template>
                        </p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-medium text-slate-500">{{ locale === 'bn' ? 'নথি, সনদ ও লাইব্রেরি' : 'Records Summary' }}</p>
                        <p class="mt-1 text-2xl font-extrabold text-slate-900">{{ profile.enrollments.length }} {{ locale === 'bn' ? 'শ্রেণি' : 'Enrollments' }}</p>
                        <p class="text-xs text-slate-500">
                            {{ profile.certificates.length }} {{ locale === 'bn' ? 'সনদ' : 'certs' }} &bull;
                            {{ profile.library_issues.length }} {{ locale === 'bn' ? 'বই' : 'books' }} &bull;
                            {{ profile.documents.length }} {{ locale === 'bn' ? 'নথি' : 'docs' }}
                        </p>
                    </div>
                </div>

                <!-- Tab Switcher -->
                <div class="flex flex-wrap gap-2 rounded-xl border border-slate-200 bg-white p-2">
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-xs font-semibold transition"
                        :class="
                            activeTab === tab.id
                                ? 'bg-primary-700 text-white shadow-xs'
                                : 'text-slate-700 hover:bg-slate-100'
                        "
                        @click="activeTab = tab.id"
                    >
                        <component :is="tab.icon" class="h-4 w-4" />
                        {{ tab.label }}
                    </button>
                </div>

                <!-- TAB 1: Overview & Full Admission Profile -->
                <div v-if="activeTab === 'overview'" class="space-y-5">
                    <div class="grid gap-5 lg:grid-cols-2">
                        <!-- Student Personal Info -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900">
                                ১। শিক্ষার্থীর তথ্য / Student Profile
                            </h3>
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                                <dt class="text-slate-500">নাম (বাংলায়)</dt><dd class="font-semibold text-slate-900">{{ student.name_bn || '—' }}</dd>
                                <dt class="text-slate-500">নাম (ইংরেজি বড় অক্ষরে)</dt><dd class="font-semibold uppercase text-slate-900">{{ student.name }}</dd>
                                <dt class="text-slate-500">জন্ম নিবন্ধন নাম্বার</dt><dd class="font-mono text-slate-900">{{ student.birth_registration_no || '—' }}</dd>
                                <dt class="text-slate-500">জন্ম তারিখ (৬)</dt><dd class="text-slate-900">{{ student.date_of_birth || '—' }}</dd>
                                <dt class="text-slate-500">লিঙ্গ / রক্তের গ্রুপ</dt><dd class="text-slate-900">{{ student.gender || '—' }} / {{ student.blood_group || '—' }}</dd>
                                <dt class="text-slate-500">ভর্তির তারিখ</dt><dd class="text-slate-900">{{ student.admission_date || '—' }}</dd>
                                <dt class="text-slate-500">শিক্ষার্থীর মোবাইল / ইমেইল</dt><dd class="text-slate-900">{{ student.phone || '—' }} / {{ student.email || '—' }}</dd>
                                <dt class="text-slate-500">বর্তমান ঠিকানা</dt><dd class="text-slate-900">{{ student.address || '—' }}</dd>
                            </dl>
                        </div>

                        <!-- Academic Previous Info & Signatures -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900">
                                ৫–৮ ও অঙ্গীকারনামা / Previous School & Declarations
                            </h3>
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                                <dt class="text-slate-500">৫। পূর্বে অধ্যয়নরত বিদ্যালয়</dt><dd class="font-semibold text-slate-900">{{ student.previous_school || '—' }}</dd>
                                <dt class="text-slate-500">৭। প্রাপ্ত বিভাগ/জিপিএ</dt><dd class="text-slate-900">{{ student.previous_result || '—' }}</dd>
                                <dt class="text-slate-500">৮। টি.সি নং ও তারিখ</dt><dd class="text-slate-900">{{ student.tc_number_date || '—' }}</dd>
                                <dt class="text-slate-500">শিক্ষার্থীর স্বাক্ষর</dt><dd class="text-slate-900">{{ student.student_signature || '—' }}</dd>
                                <dt class="text-slate-500">অভিভাবকের স্বাক্ষর</dt><dd class="text-slate-900">{{ student.guardian_signature || '—' }}</dd>
                                <dt class="text-slate-500">অনলাইন আবেদন নং</dt>
                                <dd class="font-mono text-slate-900">{{ profile.admission_application?.application_no || 'Direct Entry' }}</dd>
                                <dt class="text-slate-500">অফিস নোট (গোপনীয়)</dt><dd class="text-slate-700">{{ student.restricted_notes || '—' }}</dd>
                            </dl>
                        </div>

                        <!-- Father Info -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900">
                                ৩। পিতার তথ্য / Father's Details
                            </h3>
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                                <dt class="text-slate-500">পিতার নাম (বাংলায়)</dt><dd class="font-semibold text-slate-900">{{ student.father_name_bn || '—' }}</dd>
                                <dt class="text-slate-500">(ইংরেজি বড় অক্ষরে)</dt><dd class="font-semibold uppercase text-slate-900">{{ student.father_name || '—' }}</dd>
                                <dt class="text-slate-500">পেশা</dt><dd class="text-slate-900">{{ student.father_occupation || '—' }}</dd>
                                <dt class="text-slate-500">এনআইডি নং</dt><dd class="font-mono text-slate-900">{{ student.father_nid || '—' }}</dd>
                                <dt class="text-slate-500">মোবাইল নাম্বার</dt><dd class="font-mono text-slate-900">{{ student.father_phone || '—' }}</dd>
                                <dt class="text-slate-500">বিকল্প মোবাইল নাম্বার</dt><dd class="font-mono text-slate-900">{{ student.father_alt_phone || '—' }}</dd>
                                <dt class="text-slate-500">গ্রাম / ডাকঘর</dt><dd class="text-slate-900">{{ student.father_village || '—' }} / {{ student.father_post_office || '—' }}</dd>
                                <dt class="text-slate-500">উপজেলা / জেলা</dt><dd class="text-slate-900">{{ student.father_upazila || '—' }} / {{ student.father_district || '—' }}</dd>
                            </dl>
                        </div>

                        <!-- Mother Info -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="border-b border-slate-100 pb-2 text-sm font-bold text-slate-900">
                                ৪। মাতার তথ্য / Mother's Details
                            </h3>
                            <dl class="grid grid-cols-2 gap-x-4 gap-y-2 text-xs">
                                <dt class="text-slate-500">মাতার নাম (বাংলায়)</dt><dd class="font-semibold text-slate-900">{{ student.mother_name_bn || '—' }}</dd>
                                <dt class="text-slate-500">(ইংরেজি বড় অক্ষরে)</dt><dd class="font-semibold uppercase text-slate-900">{{ student.mother_name || '—' }}</dd>
                                <dt class="text-slate-500">পেশা</dt><dd class="text-slate-900">{{ student.mother_occupation || '—' }}</dd>
                                <dt class="text-slate-500">এনআইডি নং</dt><dd class="font-mono text-slate-900">{{ student.mother_nid || '—' }}</dd>
                                <dt class="text-slate-500">মোবাইল নাম্বার</dt><dd class="font-mono text-slate-900">{{ student.mother_phone || '—' }}</dd>
                                <dt class="text-slate-500">বিকল্প মোবাইল নাম্বার</dt><dd class="font-mono text-slate-900">{{ student.mother_alt_phone || '—' }}</dd>
                                <dt class="text-slate-500">গ্রাম / ডাকঘর</dt><dd class="text-slate-900">{{ student.mother_village || '—' }} / {{ student.mother_post_office || '—' }}</dd>
                                <dt class="text-slate-500">উপজেলা / জেলা</dt><dd class="text-slate-900">{{ student.mother_upazila || '—' }} / {{ student.mother_district || '—' }}</dd>
                            </dl>
                        </div>
                    </div>

                    <!-- Linked Guardians -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                        <div class="flex items-center gap-2">
                            <ShieldCheck class="h-4 w-4 text-primary-700" />
                            <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'সংযুক্ত অভিভাবক ও পোর্টাল অ্যাক্সেস' : 'Linked Guardians & Portal Verification' }}</h3>
                        </div>

                        <div v-if="student.guardians?.length" class="divide-y divide-slate-100 text-xs">
                            <div v-for="g in student.guardians" :key="g.id" class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                <div>
                                    <p class="font-semibold text-slate-900">
                                        {{ g.name_bn || g.name }}
                                        <span v-if="g.name_bn && g.name" class="font-normal text-slate-500">({{ g.name }})</span>
                                    </p>
                                    <p class="text-slate-500">
                                        Phone: <span class="font-mono">{{ g.phone }}</span> &bull;
                                        Relationship: {{ g.pivot?.relationship || 'guardian' }}
                                        <span v-if="g.pivot?.is_primary"> &bull; <strong>Primary</strong></span>
                                    </p>
                                </div>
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
                            </div>
                        </div>
                        <p v-else class="text-xs text-slate-500">{{ t('common.noData') }}</p>

                        <form v-if="auth.can('guardians.manage')" class="grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-4" @submit.prevent="linkGuardian">
                            <AppInput v-model="guardianForm.name" placeholder="Guardian Name (EN)" required />
                            <AppInput v-model="guardianForm.name_bn" placeholder="Guardian Name (BN)" />
                            <AppInput v-model="guardianForm.phone" placeholder="Phone Number" required />
                            <div class="flex gap-2">
                                <AppInput v-model="guardianForm.relationship" placeholder="Relationship" required />
                                <AppButton type="submit" size="sm" :loading="linkingGuardian">Link</AppButton>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TAB 2: Attendance History -->
                <div v-else-if="activeTab === 'attendance'" class="space-y-4">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'উপস্থিতির সারাংশ ও দৈনিক ইতিহাস' : 'Attendance Summary & Daily Log' }}</h3>
                                <div class="mt-2 flex flex-wrap gap-2 text-xs">
                                    <AppBadge tone="info">Total: {{ profile.attendance.summary.total_days }}</AppBadge>
                                    <AppBadge tone="success">Present: {{ profile.attendance.summary.counted_present }} ({{ profile.attendance.summary.attendance_percentage }}%)</AppBadge>
                                    <AppBadge
                                        v-for="(count, code) in profile.attendance.summary.breakdown"
                                        :key="code"
                                        :tone="statusTone(String(code))"
                                    >
                                        {{ code }}: {{ count }}
                                    </AppBadge>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <select
                                    v-model="attendanceFilters.academic_session_id"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"
                                    @change="fetchFullProfile"
                                >
                                    <option value="">{{ locale === 'bn' ? 'সকল শিক্ষাবর্ষ' : 'All Sessions' }}</option>
                                    <option v-for="s in sessions" :key="s.id" :value="s.id">{{ s.name_bn || s.name }}</option>
                                </select>
                                <select
                                    v-model="attendanceFilters.month"
                                    class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"
                                    @change="fetchFullProfile"
                                >
                                    <option value="">{{ locale === 'bn' ? 'সকল মাস' : 'All Months' }}</option>
                                    <option v-for="m in 12" :key="m" :value="m">Month {{ m }}</option>
                                </select>
                                <input
                                    v-model="attendanceFilters.year"
                                    type="number"
                                    placeholder="Year"
                                    class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5"
                                    @change="fetchFullProfile"
                                />
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2.5">Date</th>
                                        <th class="px-3 py-2.5">Session / Class</th>
                                        <th class="px-3 py-2.5">Status</th>
                                        <th class="px-3 py-2.5">Remarks</th>
                                        <th class="px-3 py-2.5">Correction Audit</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="att in profile.attendance.records" :key="att.id">
                                        <td class="px-3 py-2 font-mono">{{ att.attendance_date }}</td>
                                        <td class="px-3 py-2">
                                            {{ att.academic_session?.name || '-' }} &bull;
                                            {{ att.school_class?.name_bn || att.school_class?.name || '-' }}
                                            <span v-if="att.section">({{ att.section.name }})</span>
                                        </td>
                                        <td class="px-3 py-2">
                                            <AppBadge :tone="statusTone(att.status_code)">
                                                {{ att.status?.name_bn || att.status?.name || att.status_code }}
                                            </AppBadge>
                                        </td>
                                        <td class="px-3 py-2 text-slate-600">{{ att.remarks || '—' }}</td>
                                        <td class="px-3 py-2 text-slate-600">
                                            <div v-if="att.corrections?.length" class="space-y-0.5">
                                                <p v-for="c in att.corrections" :key="c.id" class="text-[11px]">
                                                    {{ c.from_status_code }} → {{ c.to_status_code }} ({{ c.reason }})
                                                </p>
                                            </div>
                                            <span v-else>—</span>
                                        </td>
                                    </tr>
                                    <tr v-if="profile.attendance.records.length === 0">
                                        <td colspan="5" class="px-3 py-6 text-center text-slate-500">{{ t('common.noData') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Payment, Invoice & Concession History -->
                <div v-else-if="activeTab === 'payments'" class="space-y-5">
                    <div class="grid gap-4 sm:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'মোট বিল (Billed)' : 'Total Billed' }}</p>
                            <p class="mt-1 text-lg font-bold text-slate-900">{{ formatBdt(profile.finance.summary.total_billed) }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'মোট ছাড় (Discount)' : 'Total Concessions' }}</p>
                            <p class="mt-1 text-lg font-bold text-amber-700">{{ formatBdt(profile.finance.summary.total_discount) }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'মোট পরিশোধ (Paid)' : 'Total Paid' }}</p>
                            <p class="mt-1 text-lg font-bold text-secondary-700">{{ formatBdt(profile.finance.summary.total_paid) }}</p>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-white p-4">
                            <p class="text-xs text-slate-500">{{ locale === 'bn' ? 'বকেয়া (Due)' : 'Balance Due' }}</p>
                            <p class="mt-1 text-lg font-bold text-rose-700">{{ formatBdt(profile.finance.summary.total_due) }}</p>
                        </div>
                    </div>

                    <!-- Fee Schemes / Concessions -->
                    <div v-if="profile.finance.fee_schemes.length" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'ফি ছাড় ও কনসেশন স্কিম' : 'Fee Concession Schemes' }}</h3>
                        <div class="grid gap-2 sm:grid-cols-2 text-xs">
                            <div v-for="fs in profile.finance.fee_schemes" :key="fs.id" class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 px-3 py-2">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ fs.fee_scheme?.name_bn || fs.fee_scheme?.name }}</p>
                                    <p class="text-slate-500">{{ fs.academic_session?.name || 'All Sessions' }} &bull; {{ fs.start_date }} {{ fs.reason ? `(${fs.reason})` : '' }}</p>
                                </div>
                                <AppBadge :tone="statusTone(fs.status)">{{ fs.status }}</AppBadge>
                            </div>
                        </div>
                    </div>

                    <!-- Invoices -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'ইনভয়েস তালিকা' : 'Invoices History' }}</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2.5">Invoice No</th>
                                        <th class="px-3 py-2.5">Session / Date</th>
                                        <th class="px-3 py-2.5 text-right">Subtotal</th>
                                        <th class="px-3 py-2.5 text-right">Discount</th>
                                        <th class="px-3 py-2.5 text-right">Payable</th>
                                        <th class="px-3 py-2.5 text-right">Paid</th>
                                        <th class="px-3 py-2.5 text-right">Due</th>
                                        <th class="px-3 py-2.5">Status</th>
                                        <th class="px-3 py-2.5 text-right">PDF</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="inv in profile.finance.invoices" :key="inv.id">
                                        <td class="px-3 py-2 font-mono font-semibold">{{ inv.invoice_number }}</td>
                                        <td class="px-3 py-2">{{ inv.academic_session?.name || '-' }} &bull; {{ inv.issue_date }}</td>
                                        <td class="px-3 py-2 text-right">{{ formatBdt(inv.subtotal) }}</td>
                                        <td class="px-3 py-2 text-right">{{ formatBdt(inv.discount_total) }}</td>
                                        <td class="px-3 py-2 text-right font-semibold">{{ formatBdt(inv.total_payable) }}</td>
                                        <td class="px-3 py-2 text-right text-secondary-700">{{ formatBdt(inv.amount_paid) }}</td>
                                        <td class="px-3 py-2 text-right font-semibold text-rose-700">{{ formatBdt(inv.balance_due) }}</td>
                                        <td class="px-3 py-2"><AppBadge :tone="statusTone(inv.status)">{{ inv.status }}</AppBadge></td>
                                        <td class="px-3 py-2 text-right">
                                            <a :href="`/api/v1/invoices/${inv.id}/pdf`" target="_blank" rel="noopener" class="font-semibold text-primary-700 hover:underline">
                                                Invoice PDF
                                            </a>
                                        </td>
                                    </tr>
                                    <tr v-if="profile.finance.invoices.length === 0">
                                        <td colspan="9" class="px-3 py-6 text-center text-slate-500">{{ t('common.noData') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Payments & Receipts -->
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'পেমেন্ট ও রশিদ ইতিহাস' : 'Payments & Receipts History' }}</h3>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2.5">Paid At</th>
                                        <th class="px-3 py-2.5">Reference</th>
                                        <th class="px-3 py-2.5">Method</th>
                                        <th class="px-3 py-2.5">Invoices Covered</th>
                                        <th class="px-3 py-2.5 text-right">Amount</th>
                                        <th class="px-3 py-2.5">Status</th>
                                        <th class="px-3 py-2.5 text-right">Receipt</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="pay in profile.finance.payments" :key="pay.id">
                                        <td class="px-3 py-2">{{ pay.paid_at }}</td>
                                        <td class="px-3 py-2 font-mono">{{ pay.payment_reference }}</td>
                                        <td class="px-3 py-2">{{ pay.payment_method?.name_bn || pay.payment_method?.name || 'Cash' }}</td>
                                        <td class="px-3 py-2">
                                            <span v-if="pay.allocations?.length">
                                                {{ pay.allocations.map((a) => a.invoice?.invoice_number).filter(Boolean).join(', ') }}
                                            </span>
                                            <span v-else>—</span>
                                        </td>
                                        <td class="px-3 py-2 text-right font-bold text-secondary-700">{{ formatBdt(pay.amount) }}</td>
                                        <td class="px-3 py-2"><AppBadge :tone="statusTone(pay.status)">{{ pay.status }}</AppBadge></td>
                                        <td class="px-3 py-2 text-right">
                                            <a
                                                v-if="pay.receipt"
                                                :href="`/api/v1/receipts/${pay.receipt.id}/pdf`"
                                                target="_blank"
                                                rel="noopener"
                                                class="font-semibold text-primary-700 hover:underline"
                                            >
                                                {{ pay.receipt.receipt_number }} PDF
                                            </a>
                                            <span v-else>—</span>
                                        </td>
                                    </tr>
                                    <tr v-if="profile.finance.payments.length === 0">
                                        <td colspan="7" class="px-3 py-6 text-center text-slate-500">{{ t('common.noData') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: Exam & Result History -->
                <div v-else-if="activeTab === 'results'" class="space-y-4">
                    <div v-if="profile.results.length === 0" class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">
                        {{ t('common.noData') }}
                    </div>

                    <div v-for="res in profile.results" :key="res.id" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-slate-900">
                                        {{ res.exam?.name_bn || res.exam?.name }}
                                    </h3>
                                    <AppBadge :tone="statusTone(res.result_status)">{{ res.result_status }}</AppBadge>
                                    <AppBadge v-if="res.exam?.status" tone="info">{{ res.exam.status }}</AppBadge>
                                </div>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    {{ res.exam?.academic_session?.name_bn || res.exam?.academic_session?.name }} &bull;
                                    {{ res.exam?.school_class?.name_bn || res.exam?.school_class?.name }}
                                    <span v-if="res.exam_roll"> &bull; Exam Roll #{{ res.exam_roll }}</span>
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-xs">
                                <div class="rounded-lg bg-slate-50 px-3 py-1.5 border border-slate-200">
                                    Total: <strong>{{ res.total_marks_obtained }} / {{ res.total_full_marks }}</strong> ({{ res.percentage }}%)
                                </div>
                                <div class="rounded-lg bg-primary-50 px-3 py-1.5 border border-primary-200 text-primary-900">
                                    GPA: <strong>{{ res.gpa }}</strong> ({{ res.letter_grade }})
                                    <span v-if="res.merit_position"> &bull; Rank #{{ res.merit_position }}</span>
                                </div>
                                <AppButton size="sm" variant="outline" @click="toggleResultExpand(res.id)">
                                    {{ expandedResultIds.includes(res.id) ? (locale === 'bn' ? 'লুকান' : 'Hide Subjects') : (locale === 'bn' ? 'বিষয়ভিত্তিক নম্বর' : 'Show Subjects') }}
                                </AppButton>
                                <a
                                    :href="`/api/v1/exams/${res.exam_id}/students/${student.id}/marksheet/pdf`"
                                    target="_blank"
                                    rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 font-semibold text-primary-800 hover:bg-primary-100"
                                >
                                    <FileText class="h-3.5 w-3.5" /> Marksheet PDF
                                </a>
                            </div>
                        </div>

                        <div v-if="expandedResultIds.includes(res.id) && res.subject_results?.length" class="overflow-x-auto border-t border-slate-100 pt-3">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-left font-semibold text-slate-600">
                                    <tr>
                                        <th class="px-3 py-2">Subject</th>
                                        <th class="px-3 py-2 text-right">Full Marks</th>
                                        <th class="px-3 py-2 text-right">Obtained</th>
                                        <th class="px-3 py-2 text-right">Grade</th>
                                        <th class="px-3 py-2 text-right">GPA</th>
                                        <th class="px-3 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="sr in res.subject_results" :key="sr.id">
                                        <td class="px-3 py-2 font-medium">
                                            {{ sr.subject?.name_bn || sr.subject?.name }}
                                            <span v-if="sr.is_optional" class="text-[11px] text-slate-400">(Optional)</span>
                                        </td>
                                        <td class="px-3 py-2 text-right">{{ sr.full_marks }}</td>
                                        <td class="px-3 py-2 text-right font-semibold">{{ sr.is_absent ? 'ABS' : sr.marks_obtained }}</td>
                                        <td class="px-3 py-2 text-right">{{ sr.letter_grade }}</td>
                                        <td class="px-3 py-2 text-right">{{ sr.grade_point }}</td>
                                        <td class="px-3 py-2">
                                            <AppBadge :tone="sr.is_passed ? 'success' : 'danger'">
                                                {{ sr.is_absent ? 'Absent' : sr.is_passed ? 'Passed' : 'Failed' }}
                                            </AppBadge>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- TAB 5: Other Important Records -->
                <div v-else-if="activeTab === 'records'" class="space-y-5">
                    <div class="grid gap-5 lg:grid-cols-2">
                        <!-- Enrollment History -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'শ্রেণি এনরোলমেন্ট ইতিহাস' : 'Enrollment History' }}</h3>
                            <div v-if="profile.enrollments.length" class="divide-y divide-slate-100 text-xs">
                                <div v-for="en in profile.enrollments" :key="en.id" class="flex items-center justify-between py-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">
                                            {{ en.academic_session?.name_bn || en.academic_session?.name }} &bull;
                                            {{ en.school_class?.name_bn || en.school_class?.name }}
                                            <span v-if="en.section">({{ en.section.name_bn || en.section.name }})</span>
                                        </p>
                                        <p class="text-slate-500">Roll #{{ en.class_roll ?? '—' }} &bull; {{ en.source_type }} &bull; {{ en.enrollment_date }}</p>
                                    </div>
                                    <AppBadge :tone="statusTone(en.status)">{{ en.status }}</AppBadge>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">{{ t('common.noData') }}</p>
                        </div>

                        <!-- Promotion & Status History -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                            <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'পদোন্নতি ও অবস্থা পরিবর্তনের ইতিহাস' : 'Promotion & Status History' }}</h3>

                            <div v-if="profile.promotions.length" class="space-y-2 text-xs">
                                <p class="font-semibold text-slate-700">Promotions</p>
                                <div v-for="pr in profile.promotions" :key="pr.id" class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold">
                                            {{ pr.from_enrollment?.school_class?.name_bn || pr.from_enrollment?.school_class?.name }} →
                                            {{ pr.to_enrollment?.school_class?.name_bn || pr.to_enrollment?.school_class?.name || pr.decision }}
                                        </span>
                                        <AppBadge :tone="statusTone(pr.decision)">{{ pr.decision }}</AppBadge>
                                    </div>
                                    <p v-if="pr.override_reason" class="mt-1 text-slate-600">Override: {{ pr.override_reason }}</p>
                                </div>
                            </div>

                            <div v-if="profile.status_histories.length" class="space-y-2 text-xs">
                                <p class="font-semibold text-slate-700">Status Timeline</p>
                                <div v-for="sh in profile.status_histories" :key="sh.id" class="border-l-2 border-primary-300 pl-3 py-1">
                                    <p class="font-semibold text-slate-900">
                                        {{ sh.from_status || 'new' }} → {{ sh.to_status }}
                                        <span class="font-normal text-slate-500">({{ sh.created_at?.slice(0, 10) }})</span>
                                    </p>
                                    <p v-if="sh.reason" class="text-slate-600">{{ sh.reason }}</p>
                                    <p v-if="sh.destination_school" class="text-slate-600">Destination: {{ sh.destination_school }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Student Documents -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'সংযুক্ত নথিপত্র' : 'Student Documents' }}</h3>
                            <div v-if="profile.documents.length" class="divide-y divide-slate-100 text-xs">
                                <div v-for="doc in profile.documents" :key="doc.id" class="flex items-center justify-between py-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ doc.title }}</p>
                                        <p class="text-slate-500">{{ doc.document_type || 'document' }}</p>
                                    </div>
                                    <a
                                        v-if="doc.download_url"
                                        :href="doc.download_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex items-center gap-1 font-semibold text-primary-700 hover:underline"
                                    >
                                        <Download class="h-3.5 w-3.5" /> Download
                                    </a>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">{{ t('common.noData') }}</p>

                            <form v-if="auth.can('students.update')" class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3" @submit.prevent="uploadStudentDoc">
                                <AppInput v-model="docForm.title" placeholder="Document Title" required />
                                <input type="file" accept=".pdf,image/*" required class="text-xs" @change="handleDocFile" />
                                <AppButton type="submit" size="sm" variant="outline" :loading="uploadingDoc">
                                    <Upload class="h-3.5 w-3.5" /> Upload
                                </AppButton>
                            </form>
                        </div>

                        <!-- Issued Certificates -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <div class="flex items-center gap-2">
                                <Award class="h-4 w-4 text-primary-700" />
                                <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'প্রদানকৃত সনদ ও ছাড়পত্র' : 'Issued Certificates & TC' }}</h3>
                            </div>
                            <div v-if="profile.certificates.length" class="divide-y divide-slate-100 text-xs">
                                <div v-for="cert in profile.certificates" :key="cert.id" class="flex items-center justify-between py-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ cert.template?.name_bn || cert.template?.name }}</p>
                                        <p class="font-mono text-slate-500">{{ cert.certificate_number }} &bull; {{ cert.issue_date }}</p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <AppBadge :tone="statusTone(cert.status)">{{ cert.status }}</AppBadge>
                                        <a :href="`/api/v1/certificates/${cert.id}/pdf`" target="_blank" rel="noopener" class="font-semibold text-primary-700 hover:underline">PDF</a>
                                    </div>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">{{ t('common.noData') }}</p>
                        </div>

                        <!-- Library Book Issues -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <div class="flex items-center gap-2">
                                <BookOpen class="h-4 w-4 text-primary-700" />
                                <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'লাইব্রেরি বই লেনদেনের ইতিহাস' : 'Library Book Issues' }}</h3>
                            </div>
                            <div v-if="profile.library_issues.length" class="divide-y divide-slate-100 text-xs">
                                <div v-for="issue in profile.library_issues" :key="issue.id" class="flex items-center justify-between py-2">
                                    <div>
                                        <p class="font-semibold text-slate-900">{{ issue.book?.title_bn || issue.book?.title }}</p>
                                        <p class="text-slate-500">
                                            Issued: {{ issue.issue_date }} &bull; Due: {{ issue.due_date }}
                                            <span v-if="issue.return_date"> &bull; Returned: {{ issue.return_date }}</span>
                                            <span v-if="Number(issue.fine_amount) > 0"> &bull; Fine: {{ formatBdt(issue.fine_amount) }}</span>
                                        </p>
                                    </div>
                                    <AppBadge :tone="statusTone(issue.status)">{{ issue.status }}</AppBadge>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">{{ t('common.noData') }}</p>
                        </div>

                        <!-- Homework & Assignments -->
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                            <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'বাড়ির কাজ (Homework)' : 'Homework & Assignments' }}</h3>
                            <div v-if="profile.homework.length" class="divide-y divide-slate-100 text-xs">
                                <div v-for="hw in profile.homework" :key="hw.id" class="py-2">
                                    <div class="flex items-center justify-between">
                                        <span class="font-semibold text-slate-900">{{ hw.title_bn || hw.title }} ({{ hw.subject?.name_bn || hw.subject?.name }})</span>
                                        <AppBadge v-if="hw.completions?.length" :tone="statusTone(hw.completions[0].status)">
                                            {{ hw.completions[0].status }}
                                        </AppBadge>
                                        <AppBadge v-else tone="neutral">assigned</AppBadge>
                                    </div>
                                    <p class="text-slate-500">Assigned: {{ hw.assigned_date }} &bull; Due: {{ hw.due_date }}</p>
                                    <p v-if="hw.completions?.[0]?.teacher_feedback" class="text-primary-700 mt-0.5">
                                        Feedback: {{ hw.completions[0].teacher_feedback }}
                                    </p>
                                </div>
                            </div>
                            <p v-else class="text-xs text-slate-500">{{ t('common.noData') }}</p>
                        </div>
                    </div>

                    <!-- Audit Activity Timeline -->
                    <div v-if="profile.audit_logs.length" class="rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">{{ locale === 'bn' ? 'অডিট ও কার্যক্রমের ইতিহাস' : 'Profile Activity Audit Log' }}</h3>
                        <div class="divide-y divide-slate-100 text-xs">
                            <div v-for="log in profile.audit_logs" :key="log.id" class="flex flex-wrap items-center justify-between gap-2 py-2">
                                <div>
                                    <p class="font-semibold text-slate-900">{{ locale === 'bn' ? log.title_bn : log.title }}</p>
                                    <p v-if="log.detail || log.detail_bn" class="text-slate-600">{{ locale === 'bn' ? log.detail_bn : log.detail }}</p>
                                    <p class="text-[11px] text-slate-500">By {{ locale === 'bn' ? log.actor_label_bn : log.actor_label }}</p>
                                </div>
                                <span class="font-mono text-[11px] text-slate-500">{{ log.created_at?.slice(0, 16).replace('T', ' ') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Status Transition Modal (Transfer / Withdraw / Inactive) -->
        <AppModal :open="statusModalOpen" :title="locale === 'bn' ? 'শিক্ষার্থীর অবস্থা পরিবর্তন / টি.সি' : 'Student Status Transition'" size="sm" @close="statusModalOpen = false">
            <form class="space-y-3" @submit.prevent="submitStatusTransition">
                <AppSelect
                    v-model="transferForm.status"
                    label="New Status"
                    :options="[
                        { value: 'transferred', label: 'Transferred (TC)' },
                        { value: 'withdrawn', label: 'Withdrawn' },
                        { value: 'inactive', label: 'Inactive' },
                    ]"
                />
                <AppInput v-model="transferForm.transfer_date" type="date" label="Effective Date" />
                <AppInput v-model="transferForm.destination_school" label="Destination School (Optional)" />
                <AppInput v-model="transferForm.reason" label="Reason" required />
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="outline" @click="statusModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" variant="danger" :loading="savingStatus">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
