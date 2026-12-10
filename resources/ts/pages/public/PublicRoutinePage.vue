<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { Printer } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface DayItem {
    id: number;
    name: string;
    name_bn?: string | null;
}
interface PeriodItem {
    id: number;
    name: string;
    name_bn?: string | null;
    start_time: string;
    end_time: string;
    is_break: boolean;
}
interface RoutineItem {
    id: number;
    title: string;
    school_class?: { name: string; name_bn?: string | null };
    section?: { name: string; name_bn?: string | null } | null;
    academic_session?: { name: string };
    entries: Array<{
        id: number;
        school_day_id: number;
        routine_period_id: number;
        room_number?: string | null;
        subject?: { name: string; name_bn?: string | null };
        teacher?: { name: string; name_bn?: string | null };
    }>;
}

const { t, locale } = useI18n();
const days = ref<DayItem[]>([]);
const periods = ref<PeriodItem[]>([]);
const routines = ref<RoutineItem[]>([]);
const loading = ref(true);

function entryFor(routine: RoutineItem, dayId: number, periodId: number) {
    return routine.entries.find((e) => e.school_day_id === dayId && e.routine_period_id === periodId);
}

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<{ days: DayItem[]; periods: PeriodItem[]; routines: RoutineItem[] }>>('/public/routines');
        days.value = res.data.data.days;
        periods.value = res.data.data.periods;
        routines.value = res.data.data.routines;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-7xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.routine') }}</h1>
            <p v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</p>
            <div v-for="routine in routines" :key="routine.id" class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">
                            {{ routine.title }} — {{ locale === 'bn' && routine.school_class?.name_bn ? routine.school_class.name_bn : routine.school_class?.name }}
                            <span v-if="routine.section">({{ locale === 'bn' && routine.section.name_bn ? routine.section.name_bn : routine.section.name }})</span>
                        </h2>
                        <p class="text-xs text-slate-500">{{ routine.academic_session?.name }}</p>
                    </div>
                    <a :href="`/api/v1/public/routines/${routine.id}/pdf`" target="_blank" rel="noopener">
                        <AppButton variant="outline" size="sm">
                            <Printer class="h-4 w-4" />
                            PDF
                        </AppButton>
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full border border-slate-200 text-xs">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="border border-slate-200 px-3 py-2 text-left font-semibold text-slate-700">{{ locale === 'bn' ? 'বার' : 'Day' }}</th>
                                <th v-for="p in periods" :key="p.id" class="border border-slate-200 px-3 py-2 text-center font-semibold text-slate-700">
                                    <div>{{ locale === 'bn' && p.name_bn ? p.name_bn : p.name }}</div>
                                    <div class="font-normal text-slate-500">{{ p.start_time.slice(0, 5) }} - {{ p.end_time.slice(0, 5) }}</div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="day in days" :key="day.id">
                                <td class="border border-slate-200 bg-slate-50/70 px-3 py-2 font-semibold text-slate-800">
                                    {{ locale === 'bn' && day.name_bn ? day.name_bn : day.name }}
                                </td>
                                <td v-for="p in periods" :key="p.id" class="border border-slate-200 px-2.5 py-2 text-center">
                                    <span v-if="p.is_break" class="text-slate-400">{{ locale === 'bn' ? 'বিরতি' : 'Break' }}</span>
                                    <template v-else-if="entryFor(routine, day.id, p.id)">
                                        <div class="font-semibold text-slate-900">
                                            {{ locale === 'bn' && entryFor(routine, day.id, p.id)?.subject?.name_bn ? entryFor(routine, day.id, p.id)?.subject?.name_bn : entryFor(routine, day.id, p.id)?.subject?.name }}
                                        </div>
                                        <div class="text-slate-500">
                                            {{ locale === 'bn' && entryFor(routine, day.id, p.id)?.teacher?.name_bn ? entryFor(routine, day.id, p.id)?.teacher?.name_bn : entryFor(routine, day.id, p.id)?.teacher?.name }}
                                        </div>
                                    </template>
                                    <span v-else class="text-slate-300">&mdash;</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <p v-if="!loading && routines.length === 0" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
        </div>
    </PublicLayout>
</template>
