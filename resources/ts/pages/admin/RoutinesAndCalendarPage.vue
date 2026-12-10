<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { FileText, Plus } from '@lucide/vue';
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

interface RoutineItem {
    id: number;
    title: string;
    version: number;
    is_published: boolean;
    school_class?: { id: number; name: string; name_bn?: string | null };
    section?: { id: number; name: string } | null;
    entries: Array<{
        id: number;
        school_day_id: number;
        routine_period_id: number;
        room_number: string | null;
        day?: { name: string; name_bn?: string | null };
        period?: { name: string; start_time: string; end_time: string };
        subject?: { name: string; name_bn?: string | null } | null;
        teacher?: { name: string; name_bn?: string | null } | null;
    }>;
}

const { t, formatDate } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const tab = ref<'routines' | 'calendar'>('routines');
const routines = ref<RoutineItem[]>([]);
const sessions = ref<Array<{ id: number; name: string; is_current: boolean }>>([]);
const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const days = ref<Array<{ id: number; name: string; name_bn?: string | null; is_working_day: boolean }>>([]);
const periods = ref<Array<{ id: number; name: string; name_bn?: string | null; is_break: boolean }>>([]);
const subjects = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const teachers = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const events = ref<Array<{ id: number; title: string; title_bn?: string | null; event_type: string; start_date: string; end_date: string | null }>>([]);

const routineModal = ref(false);
const routineForm = reactive({ academic_session_id: '', school_class_id: '', title: '' });

const entryModalRoutineId = ref<number | null>(null);
const entryForm = reactive({ school_day_id: '', routine_period_id: '', subject_id: '', teacher_id: '', room_number: '' });

const eventModal = ref(false);
const eventForm = reactive({ title: '', title_bn: '', event_type: 'event', start_date: '', end_date: '' });

async function load(): Promise<void> {
    try {
        const [rtRes, sesRes, clsRes, dayRes, perRes, subRes, evRes] = await Promise.all([
            http.get<ApiSuccessResponse<RoutineItem[]>>('/routines'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_current: boolean }>>>('/academic-sessions'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/classes'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null; is_working_day: boolean }>>>('/school-days'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null; is_break: boolean }>>>('/routine-periods'),
            http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/subjects'),
            http.get<{ data: { data: Array<{ id: number; title: string; title_bn?: string | null; event_type: string; start_date: string; end_date: string | null }> } }>('/academic-events'),
        ]);
        routines.value = rtRes.data.data;
        sessions.value = sesRes.data.data;
        classes.value = clsRes.data.data;
        days.value = dayRes.data.data.filter((d) => d.is_working_day);
        periods.value = perRes.data.data.filter((p) => !p.is_break);
        subjects.value = subRes.data.data;
        events.value = evRes.data.data.data;

        const current = sessions.value.find((s) => s.is_current);
        if (current) routineForm.academic_session_id = String(current.id);

        if (auth.can('teachers.view')) {
            const tchRes = await http.get<{ data: Array<{ id: number; name: string; name_bn?: string | null }> }>('/teachers');
            teachers.value = tchRes.data.data;
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createRoutine(): Promise<void> {
    try {
        await http.post('/routines', {
            academic_session_id: Number(routineForm.academic_session_id),
            school_class_id: Number(routineForm.school_class_id),
            title: routineForm.title,
        });
        toast.success(t('common.savedSuccess'));
        routineModal.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function saveEntry(): Promise<void> {
    if (!entryModalRoutineId.value) return;
    try {
        await http.post(`/routines/${entryModalRoutineId.value}/entries`, {
            school_day_id: Number(entryForm.school_day_id),
            routine_period_id: Number(entryForm.routine_period_id),
            subject_id: entryForm.subject_id ? Number(entryForm.subject_id) : null,
            teacher_id: entryForm.teacher_id ? Number(entryForm.teacher_id) : null,
            room_number: entryForm.room_number || null,
        });
        toast.success(t('common.savedSuccess'));
        entryModalRoutineId.value = null;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function togglePublish(routine: RoutineItem): Promise<void> {
    try {
        await http.post(`/routines/${routine.id}/publish`, { is_published: !routine.is_published });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function createEvent(): Promise<void> {
    try {
        await http.post('/academic-events', {
            ...eventForm,
            academic_session_id: routineForm.academic_session_id ? Number(routineForm.academic_session_id) : null,
        });
        toast.success(t('common.savedSuccess'));
        eventModal.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.routinesCalendar') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex gap-2">
                    <AppButton :variant="tab === 'routines' ? 'primary' : 'outline'" size="sm" @click="tab = 'routines'">
                        Class Routines
                    </AppButton>
                    <AppButton :variant="tab === 'calendar' ? 'primary' : 'outline'" size="sm" @click="tab = 'calendar'">
                        Academic Calendar
                    </AppButton>
                </div>
                <div class="flex gap-2">
                    <AppButton v-if="tab === 'routines' && auth.can('routines.manage')" size="sm" @click="routineModal = true">
                        <Plus class="h-4 w-4" /> New Routine
                    </AppButton>
                    <AppButton v-if="tab === 'calendar' && auth.can('events.manage')" size="sm" @click="eventModal = true">
                        <Plus class="h-4 w-4" /> New Event
                    </AppButton>
                </div>
            </div>

            <div v-if="tab === 'routines'" class="space-y-4">
                <div v-for="rt in routines" :key="rt.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-bold text-slate-900">
                                {{ rt.title }} &mdash; {{ rt.school_class?.name_bn || rt.school_class?.name }}
                            </h3>
                            <p class="text-xs text-slate-500">Version {{ rt.version }} &bull; {{ rt.entries.length }} slots</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <AppBadge :tone="rt.is_published ? 'success' : 'neutral'">
                                {{ rt.is_published ? 'Published' : 'Draft' }}
                            </AppBadge>
                            <a
                                :href="`/api/v1/routines/${rt.id}/pdf`"
                                target="_blank"
                                class="inline-flex items-center gap-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            >
                                <FileText class="h-3.5 w-3.5" /> PDF
                            </a>
                            <AppButton v-if="auth.can('routines.manage')" size="sm" variant="outline" @click="entryModalRoutineId = rt.id">
                                Add Slot
                            </AppButton>
                            <AppButton v-if="auth.can('routines.manage')" size="sm" @click="togglePublish(rt)">
                                {{ rt.is_published ? 'Unpublish' : 'Publish' }}
                            </AppButton>
                        </div>
                    </div>
                </div>
            </div>

            <div v-else class="grid gap-3 md:grid-cols-2">
                <div v-for="ev in events" :key="ev.id" class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs">
                    <div class="flex items-start justify-between">
                        <div>
                            <h4 class="font-bold text-slate-900">{{ ev.title_bn || ev.title }}</h4>
                            <p class="text-xs text-slate-500">{{ formatDate(ev.start_date) }}</p>
                        </div>
                        <AppBadge tone="info">{{ ev.event_type }}</AppBadge>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="routineModal" title="Create Routine" size="sm" @close="routineModal = false">
            <form class="space-y-4" @submit.prevent="createRoutine">
                <AppSelect v-model="routineForm.school_class_id" label="Class" placeholder="Select class" :options="classes.map((c) => ({ value: c.id, label: c.name_bn || c.name }))" required />
                <AppInput v-model="routineForm.title" label="Routine Title" required />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="routineModal = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(entryModalRoutineId)" title="Assign Routine Slot" size="sm" @close="entryModalRoutineId = null">
            <form class="space-y-4" @submit.prevent="saveEntry">
                <AppSelect v-model="entryForm.school_day_id" label="Day" placeholder="Select day" :options="days.map((d) => ({ value: d.id, label: d.name_bn || d.name }))" required />
                <AppSelect v-model="entryForm.routine_period_id" label="Period" placeholder="Select period" :options="periods.map((p) => ({ value: p.id, label: p.name_bn || p.name }))" required />
                <AppSelect v-model="entryForm.subject_id" label="Subject" placeholder="Select subject" :options="subjects.map((s) => ({ value: s.id, label: s.name_bn || s.name }))" />
                <AppSelect v-model="entryForm.teacher_id" label="Teacher" placeholder="Select teacher" :options="teachers.map((item) => ({ value: item.id, label: item.name_bn || item.name }))" />
                <AppInput v-model="entryForm.room_number" label="Room (Optional)" />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="entryModalRoutineId = null">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="eventModal" title="Create Calendar Event" size="sm" @close="eventModal = false">
            <form class="space-y-4" @submit.prevent="createEvent">
                <AppInput v-model="eventForm.title" :label="t('common.nameEn')" required />
                <AppInput v-model="eventForm.title_bn" :label="t('common.nameBn')" />
                <AppSelect
                    v-model="eventForm.event_type"
                    label="Event Type"
                    :options="[
                        { value: 'event', label: 'School Event' },
                        { value: 'holiday', label: 'Holiday' },
                        { value: 'exam', label: 'Exam Date' },
                    ]"
                />
                <AppInput v-model="eventForm.start_date" type="date" label="Start Date" required />
                <AppInput v-model="eventForm.end_date" type="date" label="End Date" />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="eventModal = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
