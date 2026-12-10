<script setup lang="ts">
import { computed, ref } from 'vue';
import { ArrowRight, CheckCircle2, Clock, Phone, UserCheck, UserX } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import type { AdminMetrics, TeacherArrivalItem } from '@/types/dashboard';

const props = defineProps<{
    teacherAttendance: AdminMetrics['teacher_attendance'];
    otherStaff: AdminMetrics['other_staff_attendance'];
    canManageAttendance?: boolean;
}>();

const { t, locale, formatNumber } = useI18n();
const activeTab = ref<'not_arrived' | 'arrived'>('not_arrived');

const displayedList = computed<TeacherArrivalItem[]>(() =>
    activeTab.value === 'not_arrived' ? props.teacherAttendance.not_arrived_list : props.teacherAttendance.arrived_list,
);

const totalTeachers = computed(() => Math.max(props.teacherAttendance.total, 0));

function pct(count: number): string {
    if (totalTeachers.value === 0) return '0%';
    return `${Math.round((count / totalTeachers.value) * 100)}%`;
}

function statusTone(status: string): 'danger' | 'warning' | 'info' | 'success' | 'neutral' {
    switch (status) {
        case 'absent':
            return 'danger';
        case 'unmarked':
        case 'late':
            return 'warning';
        case 'leave':
            return 'info';
        case 'present':
            return 'success';
        default:
            return 'neutral';
    }
}

function statusLabel(status: string): string {
    switch (status) {
        case 'absent':
            return t('dashboard.markedAbsent');
        case 'unmarked':
            return t('dashboard.notCheckedIn');
        case 'leave':
            return t('dashboard.onLeave');
        case 'late':
            return t('dashboard.late');
        case 'present':
            return t('dashboard.present');
        default:
            return status;
    }
}

function avatarToneClass(status: string): string {
    switch (status) {
        case 'absent':
            return 'bg-rose-50 text-rose-700 ring-rose-200';
        case 'unmarked':
        case 'late':
            return 'bg-amber-50 text-amber-800 ring-amber-200';
        case 'leave':
            return 'bg-sky-50 text-sky-700 ring-sky-200';
        case 'present':
            return 'bg-secondary-50 text-secondary-700 ring-secondary-200';
        default:
            return 'bg-slate-100 text-slate-700 ring-slate-200';
    }
}

function initials(item: TeacherArrivalItem): string {
    const raw = (locale.value === 'bn' && item.name_bn ? item.name_bn : item.name).trim();
    const parts = raw.split(/\s+/).filter(Boolean);
    if (parts.length >= 2) {
        return `${parts[0][0] ?? ''}${parts[1][0] ?? ''}`.toUpperCase();
    }
    return raw.slice(0, 2).toUpperCase() || 'T';
}
</script>

<template>
    <section
        class="flex flex-col rounded-2xl border border-slate-200/90 bg-white shadow-2xs"
        aria-labelledby="teacher-arrival-heading"
    >
        <div class="border-b border-slate-100 px-5 py-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <UserX
                            v-if="teacherAttendance.not_arrived_count > 0"
                            class="h-4 w-4 text-amber-600"
                            aria-hidden="true"
                        />
                        <UserCheck v-else class="h-4 w-4 text-secondary-600" aria-hidden="true" />
                        <h2 id="teacher-arrival-heading" class="text-sm font-bold tracking-tight text-slate-900">
                            {{ t('dashboard.teacherArrivalTitle') }}
                        </h2>
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500 tabular-nums">
                        {{ formatNumber(teacherAttendance.arrived) }} / {{ formatNumber(teacherAttendance.total) }}
                        {{ t('dashboard.teachersArrived') }}
                        <span v-if="teacherAttendance.late > 0" class="text-amber-700 font-medium">
                            &bull; {{ formatNumber(teacherAttendance.late) }} {{ t('dashboard.late') }}
                        </span>
                    </p>
                </div>

                <div
                    class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 text-xs font-semibold"
                    role="tablist"
                    :aria-label="t('dashboard.teacherArrivalTitle')"
                >
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'not_arrived'"
                        class="rounded-md px-2.5 py-1 transition-colors focus-visible:outline-2 focus-visible:outline-primary-600"
                        :class="
                            activeTab === 'not_arrived'
                                ? 'bg-white text-slate-900 shadow-2xs ring-1 ring-slate-200/80'
                                : 'text-slate-600 hover:text-slate-900'
                        "
                        @click="activeTab = 'not_arrived'"
                    >
                        {{ t('dashboard.teachersNotArrived') }}
                        <span
                            class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-[11px] tabular-nums"
                            :class="
                                teacherAttendance.not_arrived_count > 0
                                    ? 'bg-rose-100 text-rose-800'
                                    : 'bg-secondary-100 text-secondary-800'
                            "
                        >
                            {{ formatNumber(teacherAttendance.not_arrived_count) }}
                        </span>
                    </button>
                    <button
                        type="button"
                        role="tab"
                        :aria-selected="activeTab === 'arrived'"
                        class="rounded-md px-2.5 py-1 transition-colors focus-visible:outline-2 focus-visible:outline-primary-600"
                        :class="
                            activeTab === 'arrived'
                                ? 'bg-white text-slate-900 shadow-2xs ring-1 ring-slate-200/80'
                                : 'text-slate-600 hover:text-slate-900'
                        "
                        @click="activeTab = 'arrived'"
                    >
                        {{ t('dashboard.teachersArrived') }}
                        <span class="ml-1 rounded-full bg-slate-200/80 px-1.5 py-0.5 text-[11px] text-slate-700 tabular-nums">
                            {{ formatNumber(teacherAttendance.arrived) }}
                        </span>
                    </button>
                </div>
            </div>

            <!-- Segmented Arrival Bar -->
            <div v-if="totalTeachers > 0" class="mt-3">
                <div class="flex h-2 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                    <div
                        v-if="teacherAttendance.present > 0"
                        class="bg-secondary-600 transition-all duration-300"
                        :style="{ width: pct(teacherAttendance.present) }"
                    />
                    <div
                        v-if="teacherAttendance.late > 0"
                        class="bg-amber-500 transition-all duration-300"
                        :style="{ width: pct(teacherAttendance.late) }"
                    />
                    <div
                        v-if="teacherAttendance.leave > 0"
                        class="bg-sky-500 transition-all duration-300"
                        :style="{ width: pct(teacherAttendance.leave) }"
                    />
                    <div
                        v-if="teacherAttendance.absent > 0"
                        class="bg-rose-600 transition-all duration-300"
                        :style="{ width: pct(teacherAttendance.absent) }"
                    />
                    <div
                        v-if="teacherAttendance.unmarked > 0"
                        class="bg-slate-300 transition-all duration-300"
                        :style="{ width: pct(teacherAttendance.unmarked) }"
                    />
                </div>
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-600 tabular-nums">
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-secondary-600" /> {{ t('dashboard.present') }}: {{ formatNumber(teacherAttendance.present) }}
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-amber-500" /> {{ t('dashboard.late') }}: {{ formatNumber(teacherAttendance.late) }}
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-rose-600" /> {{ t('dashboard.absent') }}: {{ formatNumber(teacherAttendance.absent) }}
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-sky-500" /> {{ t('dashboard.leave') }}: {{ formatNumber(teacherAttendance.leave) }}
                    </span>
                    <span class="inline-flex items-center gap-1">
                        <span class="h-2 w-2 rounded-full bg-slate-300" /> {{ t('dashboard.unmarked') }}: {{ formatNumber(teacherAttendance.unmarked) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="flex-1 divide-y divide-slate-100 px-5">
            <div
                v-for="teacher in displayedList"
                :key="teacher.id"
                class="flex items-center justify-between gap-3 py-3"
            >
                <div class="flex min-w-0 items-center gap-3">
                    <span
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-xs font-bold ring-1 ring-inset"
                        :class="avatarToneClass(teacher.status)"
                        aria-hidden="true"
                    >
                        {{ initials(teacher) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">
                            {{ locale === 'bn' && teacher.name_bn ? teacher.name_bn : teacher.name }}
                        </p>
                        <p class="truncate text-xs text-slate-500">
                            <span>{{ locale === 'bn' && teacher.designation_bn ? teacher.designation_bn : teacher.designation || teacher.employee_code || 'Teacher' }}</span>
                            <span
                                v-if="teacher.scheduled_periods_today > 0"
                                class="ml-1.5 inline-flex items-center rounded bg-primary-50 px-1.5 py-0.5 text-[10px] font-semibold text-primary-800 tabular-nums"
                            >
                                {{ formatNumber(teacher.scheduled_periods_today) }} {{ t('dashboard.periodsToday') }}
                            </span>
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-col items-end gap-1">
                    <AppBadge :tone="statusTone(teacher.status)">
                        {{ statusLabel(teacher.status) }}
                    </AppBadge>
                    <div class="flex items-center gap-2 text-[11px] text-slate-500 tabular-nums">
                        <span v-if="teacher.check_in_time" class="inline-flex items-center gap-1 font-medium text-slate-700">
                            <Clock class="h-3 w-3 text-slate-400" aria-hidden="true" />
                            {{ t('dashboard.checkedInAt') }} {{ teacher.check_in_time }}
                        </span>
                        <a
                            v-else-if="teacher.phone"
                            :href="`tel:${teacher.phone}`"
                            class="inline-flex items-center gap-1 font-medium text-primary-700 hover:underline focus-visible:outline-2 focus-visible:outline-primary-600"
                        >
                            <Phone class="h-3 w-3" aria-hidden="true" />
                            {{ teacher.phone }}
                        </a>
                    </div>
                </div>
            </div>

            <div v-if="displayedList.length === 0" class="flex flex-col items-center justify-center py-8 text-center">
                <CheckCircle2
                    v-if="activeTab === 'not_arrived'"
                    class="h-7 w-7 text-secondary-600"
                    aria-hidden="true"
                />
                <Clock v-else class="h-7 w-7 text-slate-400" aria-hidden="true" />
                <p class="mt-2 text-xs font-medium text-slate-600">
                    {{ activeTab === 'not_arrived' ? t('dashboard.allTeachersArrived') : t('dashboard.noTeachersArrivedYet') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-2.5 text-xs">
            <span class="text-slate-600 tabular-nums">
                {{ t('dashboard.otherStaff') }}:
                <strong class="font-semibold text-slate-800">{{ formatNumber(otherStaff.arrived) }} / {{ formatNumber(otherStaff.total) }}</strong>
            </span>
            <RouterLink
                v-if="canManageAttendance"
                to="/admin/attendance"
                class="inline-flex items-center gap-1 font-semibold text-primary-700 hover:text-primary-800 hover:underline"
            >
                {{ t('dashboard.markAttendance') }}
                <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
            </RouterLink>
        </div>
    </section>
</template>
