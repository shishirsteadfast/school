<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import {
    AlertTriangle,
    ArrowRight,
    Banknote,
    Bell,
    BookMarked,
    BookOpen,
    CalendarCheck,
    CalendarDays,
    ClipboardCheck,
    FileCheck2,
    GraduationCap,
    Mail,
    Receipt,
    RefreshCw,
    TrendingDown,
    TrendingUp,
    UserCheck,
    UserPlus,
    Users,
} from '@lucide/vue';
import ClassRollCallPanel from '@/components/dashboard/ClassRollCallPanel.vue';
import CollectionTrendChart from '@/components/dashboard/CollectionTrendChart.vue';
import TeacherArrivalWatch from '@/components/dashboard/TeacherArrivalWatch.vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { AuditTone } from '@/types/api';
import type { AdminMetrics, DashboardPayload } from '@/types/dashboard';

const { t, locale, formatNumber, formatBdt, formatDate, formatDateTime } = useI18n();
const auth = useAuthStore();

const dash = ref<DashboardPayload | null>(null);
const loading = ref(true);
const refreshing = ref(false);
const loadError = ref<string | null>(null);
const financeTab = ref<'payments' | 'dues'>('payments');

const admin = computed<AdminMetrics | null>(() => dash.value?.admin_metrics ?? null);

const studentAttendanceSegments = computed(() => {
    const att = admin.value?.today_attendance;
    if (!att) return { present: '0%', late: '0%', leave: '0%', absent: '0%', unmarked: '0%' };
    const total = Math.max(att.active_students, att.total, 1);
    return {
        present: `${Math.round((att.present_only / total) * 100)}%`,
        late: `${Math.round((att.late / total) * 100)}%`,
        leave: `${Math.round((att.leave / total) * 100)}%`,
        absent: `${Math.round((att.absent / total) * 100)}%`,
        unmarked: `${Math.round((att.unmarked / total) * 100)}%`,
    };
});

const teacherArrivalRate = computed(() => {
    const ta = admin.value?.teacher_attendance;
    if (!ta || ta.total === 0) return null;
    return Math.round((ta.arrived / ta.total) * 100);
});

const hasPortalShortcuts = computed(() => {
    const p = dash.value?.portals;
    return Boolean(p && (p.teacher || p.student || p.guardian));
});

function activityDotClass(tone: AuditTone): string {
    switch (tone) {
        case 'success':
            return 'bg-secondary-600';
        case 'danger':
            return 'bg-rose-600';
        case 'warning':
            return 'bg-amber-500';
        case 'info':
            return 'bg-sky-500';
        case 'neutral':
        default:
            return 'bg-slate-400';
    }
}

function examStatusTone(status: string): 'neutral' | 'success' | 'warning' | 'info' {
    switch (status) {
        case 'published':
            return 'success';
        case 'approved':
            return 'info';
        case 'calculated':
            return 'warning';
        default:
            return 'neutral';
    }
}

async function fetchDashboard(isRefresh = false): Promise<void> {
    if (isRefresh) {
        refreshing.value = true;
    } else {
        loading.value = true;
    }
    loadError.value = null;

    try {
        const res = await http.get<{ success: true; data: DashboardPayload }>('/dashboard');
        dash.value = res.data.data;

        const overdueCount = res.data.data.admin_metrics?.finance?.overdue_invoice_count ?? 0;
        const recentCount = res.data.data.admin_metrics?.finance?.recent_payments?.length ?? 0;
        if (recentCount === 0 && overdueCount > 0) {
            financeTab.value = 'dues';
        }
    } catch (err) {
        loadError.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
        refreshing.value = false;
    }
}

onMounted(() => {
    void fetchDashboard(false);
});
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.dashboard') }}</template>

        <!-- Loading Skeleton -->
        <div v-if="loading" class="space-y-5" aria-busy="true" aria-live="polite">
            <div class="h-14 animate-pulse rounded-2xl border border-slate-200 bg-white" />
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div v-for="i in 4" :key="i" class="h-36 animate-pulse rounded-2xl border border-slate-200 bg-white" />
            </div>
            <div class="grid gap-5 xl:grid-cols-12">
                <div class="h-72 animate-pulse rounded-2xl border border-slate-200 bg-white xl:col-span-5" />
                <div class="h-72 animate-pulse rounded-2xl border border-slate-200 bg-white xl:col-span-7" />
            </div>
        </div>

        <!-- Error State -->
        <div
            v-else-if="loadError"
            class="flex flex-col items-center justify-center rounded-2xl border border-rose-200 bg-white p-10 text-center shadow-2xs"
        >
            <AlertTriangle class="h-8 w-8 text-rose-600" aria-hidden="true" />
            <p class="mt-3 text-sm font-semibold text-slate-900">{{ loadError }}</p>
            <AppButton class="mt-4" size="sm" @click="fetchDashboard(false)">
                {{ t('common.retry') }}
            </AppButton>
        </div>

        <!-- Admin & Operations Dashboard -->
        <div v-else-if="admin" class="space-y-5">
            <!-- Top Operational Command Strip (replaces redundant Welcome/Name/Phone/Email box) -->
            <div
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs"
            >
                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <span
                        v-if="admin.current_session"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-primary-950 px-2.5 py-1 font-semibold text-white"
                    >
                        <span class="h-1.5 w-1.5 rounded-full bg-accent-400" aria-hidden="true" />
                        {{ locale === 'bn' && admin.current_session.name_bn ? admin.current_session.name_bn : admin.current_session.name }}
                    </span>

                    <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 font-medium text-slate-700 tabular-nums">
                        <CalendarDays class="h-3.5 w-3.5 text-primary-600" aria-hidden="true" />
                        {{ formatDate(admin.today_date) }}
                        <span class="text-slate-400">&bull;</span>
                        <span>{{ locale === 'bn' && admin.school_day.name_bn ? admin.school_day.name_bn : admin.school_day.name }}</span>
                    </span>

                    <AppBadge :tone="admin.school_day.is_working_day ? 'success' : 'neutral'">
                        {{ admin.school_day.is_working_day ? t('dashboard.schoolDay') : t('dashboard.offDay') }}
                    </AppBadge>

                    <template v-if="hasPortalShortcuts">
                        <RouterLink
                            v-if="dash?.portals.teacher"
                            to="/portal/teacher"
                            class="inline-flex items-center gap-1 rounded-lg border border-primary-200 bg-primary-50/70 px-2.5 py-1 font-semibold text-primary-800 transition-colors hover:bg-primary-100"
                        >
                            <BookOpen class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ t('nav.teacherPortal') }}
                        </RouterLink>
                        <RouterLink
                            v-if="dash?.portals.student"
                            to="/portal/student"
                            class="inline-flex items-center gap-1 rounded-lg border border-primary-200 bg-primary-50/70 px-2.5 py-1 font-semibold text-primary-800 transition-colors hover:bg-primary-100"
                        >
                            <GraduationCap class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ t('nav.studentPortal') }}
                        </RouterLink>
                        <RouterLink
                            v-if="dash?.portals.guardian"
                            to="/portal/parent"
                            class="inline-flex items-center gap-1 rounded-lg border border-primary-200 bg-primary-50/70 px-2.5 py-1 font-semibold text-primary-800 transition-colors hover:bg-primary-100"
                        >
                            <Users class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ t('nav.parentPortal') }}
                        </RouterLink>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <RouterLink
                        v-if="auth.can('attendance.view')"
                        to="/admin/attendance"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-primary-300 hover:bg-primary-50 hover:text-primary-800"
                    >
                        <ClipboardCheck class="h-3.5 w-3.5 text-primary-600" aria-hidden="true" />
                        {{ t('dashboard.markAttendance') }}
                    </RouterLink>
                    <RouterLink
                        v-if="auth.can('invoices.view')"
                        to="/admin/invoices-payments"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-secondary-200 hover:bg-secondary-50 hover:text-secondary-800"
                    >
                        <Banknote class="h-3.5 w-3.5 text-secondary-600" aria-hidden="true" />
                        {{ t('dashboard.collectFee') }}
                    </RouterLink>
                    <RouterLink
                        v-if="auth.can('admissions.view')"
                        to="/admin/admissions"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-amber-300 hover:bg-amber-50 hover:text-amber-900"
                    >
                        <UserPlus class="h-3.5 w-3.5 text-amber-600" aria-hidden="true" />
                        {{ t('dashboard.reviewAdmissions') }}
                        <span
                            v-if="admin.pending_admissions > 0"
                            class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-900 tabular-nums"
                        >
                            {{ formatNumber(admin.pending_admissions) }}
                        </span>
                    </RouterLink>
                    <button
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-200 focus-visible:outline-2 focus-visible:outline-primary-600"
                        :disabled="refreshing"
                        @click="fetchDashboard(true)"
                    >
                        <RefreshCw class="h-3.5 w-3.5" :class="refreshing ? 'animate-spin' : ''" aria-hidden="true" />
                        <span class="hidden sm:inline">{{ t('dashboard.refresh') }}</span>
                    </button>
                </div>
            </div>

            <!-- Row 1: 4-Card Hero Telemetry Ribbon -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <!-- Card 1: Students Present & Absent Today -->
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">{{ t('dashboard.studentsPresentToday') }}</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-secondary-50 text-secondary-700">
                                <CalendarCheck class="h-4 w-4" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="mt-2.5 flex items-baseline justify-between gap-2 tabular-nums">
                            <div>
                                <span class="text-3xl font-bold tracking-tight text-slate-900">
                                    {{ formatNumber(admin.today_attendance.present) }}
                                </span>
                                <span class="ml-1.5 text-xs font-medium text-slate-500">
                                    / {{ formatNumber(admin.today_attendance.active_students) }} {{ t('dashboard.ofActive') }}
                                </span>
                            </div>
                            <AppBadge
                                v-if="admin.today_attendance.attendance_rate !== null"
                                :tone="admin.today_attendance.attendance_rate >= 85 ? 'success' : 'warning'"
                            >
                                {{ formatNumber(admin.today_attendance.attendance_rate) }}%
                            </AppBadge>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="flex h-2 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div class="bg-secondary-600 transition-all duration-300" :style="{ width: studentAttendanceSegments.present }" />
                            <div class="bg-amber-500 transition-all duration-300" :style="{ width: studentAttendanceSegments.late }" />
                            <div class="bg-sky-500 transition-all duration-300" :style="{ width: studentAttendanceSegments.leave }" />
                            <div class="bg-rose-600 transition-all duration-300" :style="{ width: studentAttendanceSegments.absent }" />
                        </div>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold tabular-nums">
                            <span class="rounded-md bg-rose-50 px-2 py-0.5 text-rose-700 ring-1 ring-inset ring-rose-200/80">
                                {{ t('dashboard.absent') }}: {{ formatNumber(admin.today_attendance.absent) }}
                            </span>
                            <span v-if="admin.today_attendance.late > 0" class="rounded-md bg-amber-50 px-2 py-0.5 text-amber-800">
                                {{ t('dashboard.late') }}: {{ formatNumber(admin.today_attendance.late) }}
                            </span>
                            <span v-if="admin.today_attendance.leave > 0" class="rounded-md bg-sky-50 px-2 py-0.5 text-sky-700">
                                {{ t('dashboard.leave') }}: {{ formatNumber(admin.today_attendance.leave) }}
                            </span>
                            <span class="ml-auto text-slate-500">
                                {{ t('dashboard.unmarked') }}: {{ formatNumber(admin.today_attendance.unmarked) }}
                            </span>
                        </div>
                    </div>
                </article>

                <!-- Card 2: Teacher Arrival Status -->
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">{{ t('dashboard.teacherArrivalTitle') }}</span>
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-xl"
                                :class="
                                    admin.teacher_attendance.not_arrived_count > 0
                                        ? 'bg-amber-50 text-amber-700'
                                        : 'bg-secondary-50 text-secondary-700'
                                "
                            >
                                <UserCheck class="h-4 w-4" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="mt-2.5 flex items-baseline justify-between gap-2 tabular-nums">
                            <div>
                                <span class="text-3xl font-bold tracking-tight text-slate-900">
                                    {{ formatNumber(admin.teacher_attendance.arrived) }}
                                </span>
                                <span class="ml-1.5 text-xs font-medium text-slate-500">
                                    / {{ formatNumber(admin.teacher_attendance.total) }} {{ t('dashboard.teachersArrived') }}
                                </span>
                            </div>
                            <AppBadge v-if="teacherArrivalRate !== null" :tone="teacherArrivalRate === 100 ? 'success' : 'warning'">
                                {{ formatNumber(teacherArrivalRate) }}%
                            </AppBadge>
                        </div>
                    </div>

                    <div class="mt-4">
                        <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div
                                class="h-full rounded-full bg-primary-600 transition-all duration-300"
                                :style="{ width: `${teacherArrivalRate ?? 0}%` }"
                            />
                        </div>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold tabular-nums">
                            <span
                                class="rounded-md px-2 py-0.5 ring-1 ring-inset"
                                :class="
                                    admin.teacher_attendance.not_arrived_count > 0
                                        ? 'bg-amber-50 text-amber-900 ring-amber-200'
                                        : 'bg-secondary-50 text-secondary-700 ring-secondary-200'
                                "
                            >
                                {{ t('dashboard.teachersNotArrived') }}: {{ formatNumber(admin.teacher_attendance.not_arrived_count) }}
                            </span>
                            <span v-if="admin.teacher_attendance.absent > 0" class="rounded-md bg-rose-50 px-2 py-0.5 text-rose-700">
                                {{ t('dashboard.absent') }}: {{ formatNumber(admin.teacher_attendance.absent) }}
                            </span>
                            <span v-if="admin.teacher_attendance.late > 0" class="ml-auto text-amber-700">
                                {{ t('dashboard.late') }}: {{ formatNumber(admin.teacher_attendance.late) }}
                            </span>
                        </div>
                    </div>
                </article>

                <!-- Card 3: Cash Collection (Today & Month) OR Active Students fallback -->
                <article
                    v-if="admin.capabilities.can_view_finance && admin.finance"
                    class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">{{ t('dashboard.cashCollectionToday') }}</span>
                            <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary-50 text-primary-700">
                                <Banknote class="h-4 w-4" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="mt-2.5 flex items-baseline justify-between gap-2 tabular-nums">
                            <span class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                                {{ formatBdt(admin.finance.today_collected, false) }}
                            </span>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700">
                                {{ formatNumber(admin.finance.today_payment_count) }}
                                {{
                                    locale === 'bn'
                                        ? t('dashboard.receiptsIssued')
                                        : admin.finance.today_payment_count === 1
                                          ? 'receipt'
                                          : t('dashboard.receiptsIssued')
                                }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs tabular-nums">
                        <div>
                            <span class="text-slate-500">{{ t('dashboard.thisMonth') }}: </span>
                            <strong class="font-bold text-primary-700">{{ formatBdt(admin.finance.month_collected, false) }}</strong>
                        </div>
                        <span
                            v-if="admin.finance.mom_change_pct !== null"
                            class="inline-flex items-center gap-0.5 font-semibold"
                            :class="admin.finance.mom_change_pct >= 0 ? 'text-secondary-700' : 'text-rose-700'"
                        >
                            <TrendingUp v-if="admin.finance.mom_change_pct >= 0" class="h-3.5 w-3.5" aria-hidden="true" />
                            <TrendingDown v-else class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ admin.finance.mom_change_pct >= 0 ? '+' : '' }}{{ formatNumber(admin.finance.mom_change_pct) }}%
                        </span>
                    </div>
                </article>

                <article
                    v-else
                    class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-500">{{ t('dashboard.activeStudentsTotal') }}</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-primary-50 text-primary-700">
                            <Users class="h-4 w-4" aria-hidden="true" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">
                        {{ formatNumber(admin.active_students) }}
                    </p>
                    <div class="mt-4 border-t border-slate-100 pt-3 text-xs">
                        <RouterLink
                            v-if="auth.can('students.view')"
                            to="/admin/students"
                            class="inline-flex items-center gap-1 font-semibold text-primary-700 hover:underline"
                        >
                            {{ t('nav.students') }} <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                        </RouterLink>
                    </div>
                </article>

                <!-- Card 4: Outstanding Due & Overdue Risk OR Pending Admissions fallback -->
                <article
                    v-if="admin.capabilities.can_view_finance && admin.finance"
                    class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-slate-500">{{ t('dashboard.outstandingDueTitle') }}</span>
                            <span
                                class="flex h-8 w-8 items-center justify-center rounded-xl"
                                :class="admin.finance.overdue_invoice_count > 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600'"
                            >
                                <Receipt class="h-4 w-4" aria-hidden="true" />
                            </span>
                        </div>

                        <div class="mt-2.5 flex items-baseline justify-between gap-2 tabular-nums">
                            <span class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                                {{ formatBdt(admin.finance.total_outstanding_due, false) }}
                            </span>
                            <span class="text-[11px] font-medium text-slate-500">
                                {{ formatNumber(admin.finance.open_invoice_count) }}
                                {{
                                    locale === 'bn'
                                        ? t('dashboard.openInvoices')
                                        : admin.finance.open_invoice_count === 1
                                          ? 'open invoice'
                                          : t('dashboard.openInvoices')
                                }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs tabular-nums">
                        <span
                            v-if="admin.finance.overdue_invoice_count > 0"
                            class="inline-flex items-center gap-1 rounded-md bg-rose-50 px-2 py-0.5 font-semibold text-rose-700 ring-1 ring-inset ring-rose-200/80"
                        >
                            {{ t('dashboard.overdueAmount') }}: {{ formatBdt(admin.finance.overdue_due_amount, false) }}
                            ({{ formatNumber(admin.finance.overdue_invoice_count) }})
                        </span>
                        <span v-else class="font-medium text-secondary-700">
                            {{ t('dashboard.noOverdueDues') }}
                        </span>
                        <RouterLink
                            v-if="auth.can('reports.view')"
                            to="/admin/finance-reports"
                            class="font-semibold text-primary-700 hover:underline"
                        >
                            {{ t('dashboard.viewAll') }} &rarr;
                        </RouterLink>
                    </div>
                </article>

                <article
                    v-else
                    class="flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-500">{{ t('dashboard.pendingAdmissions') }}</span>
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                            <UserPlus class="h-4 w-4" aria-hidden="true" />
                        </span>
                    </div>
                    <p class="mt-2.5 text-3xl font-bold tracking-tight text-slate-900 tabular-nums">
                        {{ formatNumber(admin.pending_admissions) }}
                    </p>
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500 tabular-nums">
                        <span>
                            {{ t('dashboard.submittedNew') }}: {{ formatNumber(admin.admissions_breakdown.submitted) }} &bull;
                            {{ t('dashboard.underReview') }}: {{ formatNumber(admin.admissions_breakdown.under_review) }}
                        </span>
                    </div>
                </article>
            </div>

            <!-- Row 2: Live Morning Dispatch — Teacher Arrival Watch + Class-Wise Student Roll Call -->
            <div v-if="admin.capabilities.can_view_attendance" class="grid gap-5 xl:grid-cols-12">
                <TeacherArrivalWatch
                    class="xl:col-span-5"
                    :teacher-attendance="admin.teacher_attendance"
                    :other-staff="admin.other_staff_attendance"
                    :can-manage-attendance="auth.can('attendance.view')"
                />

                <ClassRollCallPanel
                    class="xl:col-span-7"
                    :classes="admin.class_breakdown"
                    :recent-absentees="admin.recent_absentees"
                    :can-view-attendance="auth.can('attendance.view')"
                />
            </div>

            <!-- Row 3: Financial Intelligence & Cash Desk -->
            <div v-if="admin.capabilities.can_view_finance && admin.finance" class="grid gap-5 xl:grid-cols-12">
                <CollectionTrendChart
                    class="xl:col-span-7"
                    :series="admin.monthly_collection_series"
                    :month-billed="admin.finance.month_billed_total"
                    :month-collected="admin.finance.month_collected"
                    :month-discount="admin.finance.month_discount_total"
                    :mom-change-pct="admin.finance.mom_change_pct"
                />

                <!-- Cash Desk & Dues Ledger -->
                <section
                    class="flex flex-col rounded-2xl border border-slate-200/90 bg-white shadow-2xs xl:col-span-5"
                    aria-labelledby="cash-desk-heading"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                        <h2 id="cash-desk-heading" class="text-sm font-bold tracking-tight text-slate-900">
                            {{ t('dashboard.cashDeskTitle') }}
                        </h2>
                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold" role="tablist">
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="financeTab === 'payments'"
                                class="rounded-md px-2.5 py-1 transition-colors focus-visible:outline-2 focus-visible:outline-primary-600"
                                :class="
                                    financeTab === 'payments'
                                        ? 'bg-white text-slate-900 shadow-2xs ring-1 ring-slate-200/80'
                                        : 'text-slate-600 hover:text-slate-900'
                                "
                                @click="financeTab = 'payments'"
                            >
                                {{ t('dashboard.recentReceiptsTab') }}
                            </button>
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="financeTab === 'dues'"
                                class="rounded-md px-2.5 py-1 transition-colors focus-visible:outline-2 focus-visible:outline-primary-600"
                                :class="
                                    financeTab === 'dues'
                                        ? 'bg-white text-slate-900 shadow-2xs ring-1 ring-slate-200/80'
                                        : 'text-slate-600 hover:text-slate-900'
                                "
                                @click="financeTab = 'dues'"
                            >
                                {{ t('dashboard.overdueDuesTab') }}
                                <span
                                    v-if="admin.finance.open_invoice_count > 0"
                                    class="ml-1 rounded-full bg-rose-100 px-1.5 py-0.5 text-[10px] text-rose-800 tabular-nums"
                                >
                                    {{ formatNumber(admin.finance.open_invoice_count) }}
                                </span>
                            </button>
                        </div>
                    </div>

                    <div v-if="financeTab === 'payments'" class="flex-1 divide-y divide-slate-100 px-5">
                        <div
                            v-for="pay in admin.finance.recent_payments"
                            :key="pay.id"
                            class="flex items-center justify-between gap-3 py-3 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900">
                                    {{ locale === 'bn' && pay.student?.name_bn ? pay.student.name_bn : pay.student?.name || pay.payment_reference }}
                                </p>
                                <p class="truncate text-[11px] text-slate-500 tabular-nums">
                                    <span>{{ pay.receipt?.receipt_number || pay.payment_reference }}</span>
                                    <span v-if="pay.payment_method"> &bull; {{ locale === 'bn' && pay.payment_method.name_bn ? pay.payment_method.name_bn : pay.payment_method.name }}</span>
                                </p>
                            </div>
                            <div class="shrink-0 text-right tabular-nums">
                                <p class="text-sm font-bold text-secondary-700">{{ formatBdt(pay.amount) }}</p>
                                <a
                                    v-if="pay.receipt && auth.can('receipts.print')"
                                    :href="`/api/v1/receipts/${pay.receipt.id}/pdf`"
                                    target="_blank"
                                    rel="noopener"
                                    class="text-[11px] font-semibold text-primary-700 hover:underline"
                                >
                                    PDF &rarr;
                                </a>
                            </div>
                        </div>
                        <p v-if="admin.finance.recent_payments.length === 0" class="py-8 text-center text-xs text-slate-500">
                            {{ t('dashboard.noPaymentsYet') }}
                        </p>
                    </div>

                    <div v-else class="flex-1 divide-y divide-slate-100 px-5">
                        <div
                            v-for="inv in admin.finance.top_due_invoices"
                            :key="inv.id"
                            class="flex items-center justify-between gap-3 py-3 text-xs"
                        >
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-slate-900">
                                    {{ locale === 'bn' && inv.student?.name_bn ? inv.student.name_bn : inv.student?.name || inv.invoice_number }}
                                </p>
                                <p class="truncate text-[11px] text-slate-500 tabular-nums">
                                    {{ inv.invoice_number }}
                                    <span v-if="inv.due_date"> &bull; {{ formatDate(inv.due_date) }}</span>
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-0.5 tabular-nums">
                                <span class="text-sm font-bold" :class="inv.is_overdue ? 'text-rose-700' : 'text-slate-900'">
                                    {{ formatBdt(inv.balance_due) }}
                                </span>
                                <AppBadge v-if="inv.is_overdue" tone="danger">{{ t('dashboard.overdueAmount') }}</AppBadge>
                            </div>
                        </div>
                        <p v-if="admin.finance.top_due_invoices.length === 0" class="py-8 text-center text-xs text-slate-500">
                            {{ t('dashboard.noOverdueDues') }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50/70 px-5 py-2.5 text-xs">
                        <RouterLink
                            v-if="auth.can('invoices.view')"
                            to="/admin/invoices-payments"
                            class="font-semibold text-primary-700 hover:underline"
                        >
                            {{ t('nav.invoicesPayments') }} &rarr;
                        </RouterLink>
                        <RouterLink
                            v-if="auth.can('reports.view')"
                            to="/admin/finance-reports"
                            class="font-semibold text-slate-600 hover:text-slate-900 hover:underline"
                        >
                            {{ t('nav.financeReports') }} &rarr;
                        </RouterLink>
                    </div>
                </section>
            </div>

            <!-- Row 4: Campus Queues, Upcoming Schedule & Notices, Recent Activity -->
            <div class="grid items-start gap-5 lg:grid-cols-12">
                <!-- Campus Queues & Operational Counters -->
                <section
                    class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
                    :class="admin.capabilities.can_view_audit && admin.recent_activities.length ? 'lg:col-span-4' : 'lg:col-span-6'"
                    aria-labelledby="campus-queues-heading"
                >
                    <h2 id="campus-queues-heading" class="text-sm font-bold tracking-tight text-slate-900">
                        {{ t('dashboard.admissionsAndQueuesTitle') }}
                    </h2>

                    <div class="mt-4 grid grid-cols-2 gap-2.5 text-xs tabular-nums">
                        <component
                            :is="auth.can('admissions.view') ? RouterLink : 'div'"
                            v-bind="auth.can('admissions.view') ? { to: '/admin/admissions' } : {}"
                            class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 transition-colors"
                            :class="auth.can('admissions.view') ? 'hover:border-amber-300 hover:bg-amber-50/50' : ''"
                        >
                            <div class="flex items-center justify-between text-slate-500">
                                <span>{{ t('dashboard.pendingAdmissions') }}</span>
                                <UserPlus class="h-3.5 w-3.5 text-amber-600" aria-hidden="true" />
                            </div>
                            <p class="mt-1.5 text-xl font-bold text-slate-900">{{ formatNumber(admin.pending_admissions) }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ t('dashboard.submittedNew') }}: {{ formatNumber(admin.admissions_breakdown.submitted) }} &bull;
                                {{ t('dashboard.underReview') }}: {{ formatNumber(admin.admissions_breakdown.under_review) }}
                            </p>
                        </component>

                        <component
                            :is="auth.can('students.view') ? RouterLink : 'div'"
                            v-bind="auth.can('students.view') ? { to: '/admin/students' } : {}"
                            class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 transition-colors"
                            :class="auth.can('students.view') ? 'hover:border-primary-300 hover:bg-primary-50/40' : ''"
                        >
                            <div class="flex items-center justify-between text-slate-500">
                                <span>{{ t('dashboard.activeStudentsTotal') }}</span>
                                <Users class="h-3.5 w-3.5 text-primary-600" aria-hidden="true" />
                            </div>
                            <p class="mt-1.5 text-xl font-bold text-slate-900">{{ formatNumber(admin.active_students) }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ t('dashboard.approvedMonth') }}: {{ formatNumber(admin.admissions_breakdown.approved_this_month) }}
                            </p>
                        </component>

                        <component
                            :is="auth.can('marks.enter') ? RouterLink : 'div'"
                            v-bind="auth.can('marks.enter') ? { to: '/admin/exams' } : {}"
                            class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 transition-colors"
                            :class="auth.can('marks.enter') ? 'hover:border-primary-300 hover:bg-primary-50/40' : ''"
                        >
                            <div class="flex items-center justify-between text-slate-500">
                                <span>{{ t('dashboard.marksPendingVerify') }}</span>
                                <FileCheck2 class="h-3.5 w-3.5 text-primary-600" aria-hidden="true" />
                            </div>
                            <p class="mt-1.5 text-xl font-bold text-slate-900">
                                {{ formatNumber(admin.operational_alerts.marks_pending_verification) }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ t('dashboard.activeExams') }}: {{ formatNumber(admin.operational_alerts.active_exams_count) }}
                            </p>
                        </component>

                        <component
                            :is="auth.can('library.view') ? RouterLink : 'div'"
                            v-bind="auth.can('library.view') ? { to: '/admin/library' } : {}"
                            class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3 transition-colors"
                            :class="auth.can('library.view') ? 'hover:border-rose-300 hover:bg-rose-50/40' : ''"
                        >
                            <div class="flex items-center justify-between text-slate-500">
                                <span>{{ t('dashboard.libraryOverdue') }}</span>
                                <BookMarked class="h-3.5 w-3.5 text-rose-600" aria-hidden="true" />
                            </div>
                            <p
                                class="mt-1.5 text-xl font-bold"
                                :class="admin.operational_alerts.overdue_library_books > 0 ? 'text-rose-700' : 'text-slate-900'"
                            >
                                {{ formatNumber(admin.operational_alerts.overdue_library_books) }}
                            </p>
                            <p class="mt-0.5 text-[11px] text-slate-500">
                                {{ formatNumber(admin.operational_alerts.issued_library_books) }} {{ t('dashboard.booksIssued') }}
                            </p>
                        </component>
                    </div>

                    <div
                        v-if="admin.operational_alerts.unread_contact_messages > 0"
                        class="mt-3 flex items-center justify-between rounded-xl border border-sky-200 bg-sky-50/70 px-3 py-2 text-xs"
                    >
                        <span class="flex items-center gap-1.5 font-semibold text-sky-900">
                            <Mail class="h-3.5 w-3.5 text-sky-600" aria-hidden="true" />
                            {{ t('dashboard.unreadInquiries') }}:
                            <span class="tabular-nums">{{ formatNumber(admin.operational_alerts.unread_contact_messages) }}</span>
                        </span>
                        <RouterLink
                            v-if="auth.canAny(['notices.manage', 'settings.manage'])"
                            to="/admin/cms"
                            class="font-semibold text-sky-800 hover:underline"
                        >
                            {{ t('common.view') }} &rarr;
                        </RouterLink>
                    </div>
                </section>

                <!-- Upcoming Exams & Events + Notices -->
                <section
                    class="flex flex-col gap-4 rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
                    :class="admin.capabilities.can_view_audit && admin.recent_activities.length ? 'lg:col-span-4' : 'lg:col-span-6'"
                    aria-labelledby="notices-schedule-heading"
                >
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h2 id="notices-schedule-heading" class="flex items-center gap-1.5 text-sm font-bold tracking-tight text-slate-900">
                                <CalendarDays class="h-4 w-4 text-primary-600" aria-hidden="true" />
                                {{ t('dashboard.upcomingScheduleTitle') }}
                            </h2>
                            <RouterLink
                                v-if="auth.can('routines.view')"
                                to="/admin/routines"
                                class="text-xs font-semibold text-primary-700 hover:underline"
                            >
                                {{ t('dashboard.viewAll') }} &rarr;
                            </RouterLink>
                        </div>

                        <div class="mt-2.5 divide-y divide-slate-100 text-xs">
                            <div
                                v-for="ex in admin.upcoming_exams"
                                :key="`ex-${ex.id}`"
                                class="flex items-center justify-between gap-2 py-2"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-800">
                                        {{ locale === 'bn' && ex.name_bn ? ex.name_bn : ex.name }}
                                    </p>
                                    <p class="text-[11px] text-slate-500">
                                        {{ locale === 'bn' && ex.school_class?.name_bn ? ex.school_class.name_bn : ex.school_class?.name }}
                                        <span v-if="ex.start_date" class="tabular-nums"> &bull; {{ formatDate(ex.start_date) }}</span>
                                    </p>
                                </div>
                                <AppBadge :tone="examStatusTone(ex.status)">{{ ex.status }}</AppBadge>
                            </div>

                            <div
                                v-for="ev in admin.upcoming_events"
                                :key="`ev-${ev.id}`"
                                class="flex items-center justify-between gap-2 py-2"
                            >
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-800">
                                        {{ locale === 'bn' && ev.title_bn ? ev.title_bn : ev.title }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 tabular-nums">{{ formatDate(ev.start_date) }}</p>
                                </div>
                                <AppBadge tone="info">{{ ev.event_type }}</AppBadge>
                            </div>

                            <p
                                v-if="admin.upcoming_exams.length === 0 && admin.upcoming_events.length === 0"
                                class="py-3 text-slate-500"
                            >
                                {{ t('dashboard.noUpcomingItems') }}
                            </p>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-3">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="flex items-center gap-1.5 text-sm font-bold tracking-tight text-slate-900">
                                <Bell class="h-4 w-4 text-primary-600" aria-hidden="true" />
                                {{ t('nav.notices') }}
                            </h3>
                            <RouterLink
                                v-if="auth.can('notices.manage')"
                                to="/admin/cms"
                                class="text-xs font-semibold text-primary-700 hover:underline"
                            >
                                {{ t('dashboard.viewAll') }} &rarr;
                            </RouterLink>
                        </div>
                        <div class="mt-2 divide-y divide-slate-100 text-xs">
                            <div v-for="n in (dash?.notices ?? []).slice(0, 4)" :key="n.id" class="flex items-center justify-between gap-2 py-2">
                                <span class="truncate font-medium text-slate-800">
                                    {{ locale === 'bn' && n.title_bn ? n.title_bn : n.title }}
                                </span>
                                <AppBadge tone="info">{{ n.category }}</AppBadge>
                            </div>
                            <p v-if="!dash?.notices.length" class="py-3 text-slate-500">{{ t('common.noData') }}</p>
                        </div>
                    </div>
                </section>

                <!-- Recent System Activity (permission-gated) -->
                <section
                    v-if="admin.capabilities.can_view_audit && admin.recent_activities.length"
                    class="flex flex-col rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs lg:col-span-4"
                    aria-labelledby="recent-activity-heading"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="recent-activity-heading" class="text-sm font-bold tracking-tight text-slate-900">
                            {{ t('dashboard.recentActivityTitle') }}
                        </h2>
                        <RouterLink
                            v-if="auth.can('audit_logs.view')"
                            to="/admin/audit-logs"
                            class="text-xs font-semibold text-primary-700 hover:underline"
                        >
                            {{ t('dashboard.viewAll') }} &rarr;
                        </RouterLink>
                    </div>
                    <div class="mt-3 divide-y divide-slate-100 text-xs">
                        <div v-for="act in admin.recent_activities" :key="act.id" class="flex items-start justify-between gap-3 py-2.5">
                            <div class="flex min-w-0 items-start gap-2.5">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full" :class="activityDotClass(act.tone)" aria-hidden="true" />
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800">
                                        {{ (locale === 'bn' ? act.title_bn : act.title) || act.event }}
                                    </p>
                                    <p v-if="act.detail || act.detail_bn" class="truncate text-[11px] text-slate-500">
                                        {{ (locale === 'bn' ? act.detail_bn : act.detail) || act.detail }}
                                    </p>
                                </div>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="font-medium text-slate-700">
                                    {{ (locale === 'bn' ? act.actor_label_bn : act.actor_label) || act.actor?.name || 'System' }}
                                </p>
                                <p class="text-[11px] text-slate-400 tabular-nums">
                                    {{ formatDateTime(act.created_at) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- Non-Admin Portal Landing (Teacher / Student / Parent without admin metrics) -->
        <div v-else class="space-y-5">
            <div v-if="hasPortalShortcuts" class="grid gap-4 sm:grid-cols-3">
                <RouterLink
                    v-if="dash?.portals.teacher"
                    to="/portal/teacher"
                    class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-primary-300 hover:bg-primary-50/40"
                >
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700">
                            <BookOpen class="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ t('nav.teacherPortal') }}</p>
                            <p class="text-xs text-slate-500">{{ t('dashboard.openPortal') }}</p>
                        </div>
                    </div>
                    <ArrowRight class="h-4 w-4 text-primary-600" aria-hidden="true" />
                </RouterLink>

                <RouterLink
                    v-if="dash?.portals.student"
                    to="/portal/student"
                    class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-primary-300 hover:bg-primary-50/40"
                >
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-secondary-50 text-secondary-700">
                            <GraduationCap class="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ t('nav.studentPortal') }}</p>
                            <p class="text-xs text-slate-500">{{ t('dashboard.openPortal') }}</p>
                        </div>
                    </div>
                    <ArrowRight class="h-4 w-4 text-primary-600" aria-hidden="true" />
                </RouterLink>

                <RouterLink
                    v-if="dash?.portals.guardian"
                    to="/portal/parent"
                    class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs transition-colors hover:border-primary-300 hover:bg-primary-50/40"
                >
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                            <Users class="h-5 w-5" aria-hidden="true" />
                        </span>
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ t('nav.parentPortal') }}</p>
                            <p class="text-xs text-slate-500">{{ t('dashboard.openPortal') }}</p>
                        </div>
                    </div>
                    <ArrowRight class="h-4 w-4 text-primary-600" aria-hidden="true" />
                </RouterLink>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                    <Bell class="h-4 w-4 text-primary-600" aria-hidden="true" />
                    {{ t('nav.notices') }}
                </h2>
                <div class="mt-3 divide-y divide-slate-100 text-sm">
                    <div v-for="n in dash?.notices ?? []" :key="n.id" class="flex items-center justify-between gap-2 py-2.5">
                        <span class="font-medium text-slate-800">{{ locale === 'bn' && n.title_bn ? n.title_bn : n.title }}</span>
                        <AppBadge tone="info">{{ n.category }}</AppBadge>
                    </div>
                    <p v-if="!dash?.notices.length" class="py-4 text-slate-500">{{ t('common.noData') }}</p>
                </div>
            </div>
        </div>
    </PortalLayout>
</template>
