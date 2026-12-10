<script setup lang="ts">
import { computed } from 'vue';
import { ArrowRight, ClipboardCheck, UserMinus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import { useI18n } from '@/composables/useI18n';
import type { AbsentStudentItem, ClassAttendanceSummary } from '@/types/dashboard';

const props = defineProps<{
    classes: ClassAttendanceSummary[];
    recentAbsentees: AbsentStudentItem[];
    canViewAttendance: boolean;
}>();

const { t, locale, formatNumber } = useI18n();

const activeClasses = computed(() => props.classes.filter((c) => c.enrolled > 0 || c.marked > 0));
const classesMarkedCount = computed(() => activeClasses.value.filter((c) => c.marked > 0).length);

function segWidth(part: number, total: number): string {
    if (total <= 0) return '0%';
    return `${Math.min(100, Math.round((part / total) * 100))}%`;
}
</script>

<template>
    <section
        class="flex flex-col rounded-2xl border border-slate-200/90 bg-white shadow-2xs"
        aria-labelledby="class-rollcall-heading"
    >
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
            <div>
                <div class="flex items-center gap-2">
                    <ClipboardCheck class="h-4 w-4 text-primary-600" aria-hidden="true" />
                    <h2 id="class-rollcall-heading" class="text-sm font-bold tracking-tight text-slate-900">
                        {{ t('dashboard.classRollCallTitle') }}
                    </h2>
                </div>
                <p v-if="canViewAttendance" class="mt-0.5 text-xs text-slate-500 tabular-nums">
                    {{ formatNumber(classesMarkedCount) }} / {{ formatNumber(activeClasses.length) }} {{ t('dashboard.classesMarked') }}
                </p>
            </div>
            <RouterLink
                v-if="canViewAttendance"
                to="/admin/attendance"
                class="inline-flex items-center gap-1 rounded-lg bg-primary-50 px-2.5 py-1.5 text-xs font-semibold text-primary-800 transition-colors hover:bg-primary-100"
            >
                {{ t('dashboard.markAttendance') }}
                <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
            </RouterLink>
        </div>

        <div class="flex-1 px-5 py-3">
            <div v-if="activeClasses.length > 0" class="divide-y divide-slate-100">
                <div
                    v-for="cls in activeClasses"
                    :key="cls.id"
                    class="grid grid-cols-12 items-center gap-3 py-2.5 text-xs"
                >
                    <div class="col-span-5 min-w-0 sm:col-span-4">
                        <p class="truncate font-semibold text-slate-900">
                            {{ locale === 'bn' && cls.name_bn ? cls.name_bn : cls.name }}
                        </p>
                        <p class="text-[11px] text-slate-500 tabular-nums">
                            {{ t('dashboard.enrolled') }}: {{ formatNumber(cls.enrolled) }}
                        </p>
                    </div>

                    <div class="col-span-4 sm:col-span-5">
                        <div class="flex h-2 w-full overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <template v-if="cls.marked > 0">
                                <div
                                    v-if="cls.present - cls.late > 0"
                                    class="bg-secondary-600"
                                    :style="{ width: segWidth(cls.present - cls.late, Math.max(cls.enrolled, cls.marked)) }"
                                />
                                <div
                                    v-if="cls.late > 0"
                                    class="bg-amber-500"
                                    :style="{ width: segWidth(cls.late, Math.max(cls.enrolled, cls.marked)) }"
                                />
                                <div
                                    v-if="cls.leave > 0"
                                    class="bg-sky-500"
                                    :style="{ width: segWidth(cls.leave, Math.max(cls.enrolled, cls.marked)) }"
                                />
                                <div
                                    v-if="cls.absent > 0"
                                    class="bg-rose-600"
                                    :style="{ width: segWidth(cls.absent, Math.max(cls.enrolled, cls.marked)) }"
                                />
                            </template>
                        </div>
                        <div v-if="cls.marked > 0" class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] tabular-nums">
                            <span class="font-semibold text-secondary-700">
                                {{ locale === 'bn' ? 'উপ:' : 'P:' }} {{ formatNumber(cls.present) }}
                            </span>
                            <span v-if="cls.absent > 0" class="font-semibold text-rose-700">
                                {{ locale === 'bn' ? 'অনু:' : 'A:' }} {{ formatNumber(cls.absent) }}
                            </span>
                            <span v-if="cls.late > 0" class="text-amber-700">
                                {{ locale === 'bn' ? 'বিল:' : 'L:' }} {{ formatNumber(cls.late) }}
                            </span>
                        </div>
                        <p v-else class="mt-1 text-[11px] text-slate-400">
                            {{ t('dashboard.notMarkedYet') }}
                        </p>
                    </div>

                    <div class="col-span-3 text-right tabular-nums">
                        <AppBadge v-if="cls.marked > 0 && cls.attendance_rate !== null" :tone="cls.attendance_rate >= 85 ? 'success' : cls.attendance_rate >= 70 ? 'warning' : 'danger'">
                            {{ formatNumber(cls.attendance_rate) }}%
                        </AppBadge>
                        <AppBadge v-else tone="neutral">
                            {{ t('dashboard.pendingRollCall') }}
                        </AppBadge>
                    </div>
                </div>
            </div>
            <p v-else class="py-6 text-center text-xs text-slate-500">{{ t('common.noData') }}</p>
        </div>

        <div v-if="canViewAttendance" class="border-t border-slate-100 bg-slate-50/70 px-5 py-3">
            <div class="flex items-center justify-between gap-2">
                <h3 class="flex items-center gap-1.5 text-xs font-bold text-slate-700">
                    <UserMinus class="h-3.5 w-3.5 text-rose-600" aria-hidden="true" />
                    {{ t('dashboard.absentStudentsToday') }}
                </h3>
                <span v-if="recentAbsentees.length > 0" class="text-[11px] font-semibold text-rose-700 tabular-nums">
                    {{ formatNumber(recentAbsentees.length) }}
                </span>
            </div>

            <div v-if="recentAbsentees.length > 0" class="mt-2 flex flex-wrap gap-1.5">
                <div
                    v-for="st in recentAbsentees"
                    :key="st.id"
                    class="inline-flex items-center gap-1.5 rounded-lg border bg-white px-2.5 py-1 text-[11px] shadow-2xs"
                    :class="st.status_code === 'absent' ? 'border-rose-200' : 'border-sky-200'"
                >
                    <span
                        class="h-1.5 w-1.5 rounded-full"
                        :class="st.status_code === 'absent' ? 'bg-rose-600' : 'bg-sky-500'"
                        aria-hidden="true"
                    />
                    <span class="font-semibold text-slate-800">{{ locale === 'bn' && st.name_bn ? st.name_bn : st.name }}</span>
                    <span class="text-slate-500">
                        ({{ locale === 'bn' && st.class_name_bn ? st.class_name_bn : st.class_name }})
                    </span>
                </div>
            </div>
            <p v-else class="mt-1 text-[11px] text-slate-500">
                {{ t('dashboard.noAbsentStudentsToday') }}
            </p>
        </div>
    </section>
</template>
