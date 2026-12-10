<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { BookOpenCheck, CheckSquare, Plus } from '@lucide/vue';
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

interface HomeworkItem {
    id: number;
    academic_session_id: number;
    school_class_id: number;
    title: string;
    title_bn?: string | null;
    description: string;
    assigned_date: string;
    due_date: string;
    school_class?: { id: number; name: string; name_bn?: string | null };
    subject?: { id: number; name: string; name_bn?: string | null };
    teacher?: { name: string };
    attachment_url?: string | null;
    completions?: Array<{ status: string; teacher_feedback?: string | null }>;
}

const { t, locale } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const items = ref<HomeworkItem[]>([]);
const sessions = ref<Array<{ id: number; name: string; is_current: boolean }>>([]);
const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const subjects = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const modalOpen = ref(false);
const fileRef = ref<File | null>(null);

const completionModalHw = ref<HomeworkItem | null>(null);
const classStudents = ref<Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }>>([]);
const completionStatus = ref<Record<number, string>>({});
const completionFeedback = ref<Record<number, string>>({});

const form = reactive({
    academic_session_id: '',
    school_class_id: '',
    subject_id: '',
    title: '',
    title_bn: '',
    description: '',
    assigned_date: new Date().toISOString().slice(0, 10),
    due_date: new Date(Date.now() + 86400000 * 3).toISOString().slice(0, 10),
});

async function load(): Promise<void> {
    try {
        const hwRes = await http.get<ApiSuccessResponse<{ data: HomeworkItem[] } | HomeworkItem[]>>('/homework');
        items.value = Array.isArray(hwRes.data.data) ? hwRes.data.data : (hwRes.data.data.data ?? []);

        if (auth.can('homework.manage')) {
            const [sRes, cRes, subRes] = await Promise.all([
                http.get<ApiSuccessResponse<Array<{ id: number; name: string; is_current: boolean }>>>('/academic-sessions'),
                http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/classes'),
                http.get<ApiSuccessResponse<Array<{ id: number; name: string; name_bn?: string | null }>>>('/subjects'),
            ]);
            sessions.value = sRes.data.data;
            classes.value = cRes.data.data;
            subjects.value = subRes.data.data;
            const cur = sessions.value.find((s) => s.is_current);
            if (cur) form.academic_session_id = String(cur.id);
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function submitHomework(): Promise<void> {
    try {
        const fd = new FormData();
        fd.append('academic_session_id', form.academic_session_id);
        fd.append('school_class_id', form.school_class_id);
        fd.append('subject_id', form.subject_id);
        fd.append('title', form.title);
        if (form.title_bn) fd.append('title_bn', form.title_bn);
        fd.append('description', form.description);
        fd.append('assigned_date', form.assigned_date);
        fd.append('due_date', form.due_date);
        if (fileRef.value) fd.append('attachment', fileRef.value);

        await http.post('/homework', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        toast.success(t('common.savedSuccess'));
        modalOpen.value = false;
        form.title = '';
        form.description = '';
        fileRef.value = null;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function openCompletions(hw: HomeworkItem): Promise<void> {
    completionModalHw.value = hw;
    completionStatus.value = {};
    completionFeedback.value = {};
    try {
        const [stuRes, compRes] = await Promise.all([
            http.get<{ data: Array<{ id: number; student_id_code: string; name: string; name_bn?: string | null }> }>('/students', {
                params: { academic_session_id: hw.academic_session_id, school_class_id: hw.school_class_id, per_page: 100 },
            }),
            http.get<ApiSuccessResponse<Array<{ student_id: number; status: string; teacher_feedback: string | null }>>>(`/homework/${hw.id}/completions`),
        ]);
        classStudents.value = stuRes.data.data;
        const compMap = new Map(compRes.data.data.map((c) => [c.student_id, c]));
        for (const stu of classStudents.value) {
            const existing = compMap.get(stu.id);
            completionStatus.value[stu.id] = existing?.status ?? 'pending';
            completionFeedback.value[stu.id] = existing?.teacher_feedback ?? '';
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function saveCompletions(): Promise<void> {
    if (!completionModalHw.value || classStudents.value.length === 0) return;
    try {
        await http.post(`/homework/${completionModalHw.value.id}/completions`, {
            entries: classStudents.value.map((stu) => ({
                student_id: stu.id,
                status: completionStatus.value[stu.id] || 'pending',
                teacher_feedback: completionFeedback.value[stu.id] || null,
            })),
        });
        toast.success(t('common.savedSuccess'));
        completionModalHw.value = null;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function handleFile(e: Event): void {
    const files = (e.target as HTMLInputElement).files;
    fileRef.value = files?.[0] ?? null;
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.homework') }}</h1>
                <AppButton v-if="auth.can('homework.manage')" @click="modalOpen = true">
                    <Plus class="h-4 w-4" />
                    {{ locale === 'bn' ? 'বাড়ির কাজ দিন' : 'Assign Homework' }}
                </AppButton>
            </div>

            <div class="space-y-4">
                <div v-for="hw in items" :key="hw.id" class="rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <BookOpenCheck class="h-5 w-5 text-primary-600" />
                            <h2 class="text-base font-bold text-slate-900">{{ locale === 'bn' && hw.title_bn ? hw.title_bn : hw.title }}</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <AppBadge tone="info">Due: {{ hw.due_date }}</AppBadge>
                            <AppButton v-if="auth.can('homework.manage')" size="sm" variant="outline" @click="openCompletions(hw)">
                                <CheckSquare class="h-3.5 w-3.5" /> Track Completions
                            </AppButton>
                        </div>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ hw.school_class?.name }} &bull; {{ hw.subject?.name }} &bull; {{ hw.teacher?.name }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ hw.description }}</p>
                    <a v-if="hw.attachment_url" :href="hw.attachment_url" target="_blank" rel="noopener" class="mt-2 inline-block text-xs font-semibold text-primary-700 hover:underline">Download Attachment</a>
                    <div v-if="hw.completions?.length" class="mt-3 rounded-lg bg-slate-50 p-2.5 text-xs text-slate-700">
                        Status: <strong>{{ hw.completions[0].status }}</strong>
                        <span v-if="hw.completions[0].teacher_feedback"> — Feedback: {{ hw.completions[0].teacher_feedback }}</span>
                    </div>
                </div>
                <p v-if="items.length === 0" class="rounded-xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500">{{ t('common.noData') }}</p>
            </div>
        </div>

        <AppModal :open="modalOpen" title="Assign Homework" size="lg" @close="modalOpen = false">
            <form class="space-y-3" @submit.prevent="submitHomework">
                <div class="grid gap-3 sm:grid-cols-2">
                    <AppSelect v-model="form.school_class_id" label="Class" required :options="classes.map((c) => ({ value: c.id, label: c.name }))" />
                    <AppSelect v-model="form.subject_id" label="Subject" required :options="subjects.map((s) => ({ value: s.id, label: s.name }))" />
                    <AppInput v-model="form.title" :label="t('common.nameEn')" required />
                    <AppInput v-model="form.title_bn" :label="t('common.nameBn')" />
                    <AppInput v-model="form.assigned_date" type="date" label="Assigned Date" required />
                    <AppInput v-model="form.due_date" type="date" label="Due Date" required />
                </div>
                <textarea v-model="form.description" rows="4" required placeholder="Instructions / task details" class="w-full rounded-lg border border-slate-300 p-2.5 text-sm" />
                <input type="file" accept=".pdf,image/*" class="text-xs" @change="handleFile" />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="modalOpen = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(completionModalHw)" :title="completionModalHw ? `Completion Review: ${completionModalHw.title}` : 'Track Completions'" size="xl" @close="completionModalHw = null">
            <div class="space-y-3">
                <div v-for="stu in classStudents" :key="stu.id" class="grid gap-2 border-b border-slate-100 pb-2 text-sm sm:grid-cols-4 sm:items-center">
                    <span class="font-medium">{{ stu.student_id_code }} — {{ stu.name_bn || stu.name }}</span>
                    <AppSelect v-model="completionStatus[stu.id]" :options="[{ value: 'pending', label: 'Pending' }, { value: 'completed', label: 'Completed' }, { value: 'incomplete', label: 'Incomplete' }]" />
                    <div class="sm:col-span-2"><AppInput v-model="completionFeedback[stu.id]" placeholder="Teacher feedback" /></div>
                </div>
                <p v-if="classStudents.length === 0" class="text-sm text-slate-500">{{ t('common.noData') }}</p>
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton variant="outline" @click="completionModalHw = null">{{ t('common.cancel') }}</AppButton>
                    <AppButton @click="saveCompletions">{{ t('common.save') }}</AppButton>
                </div>
            </div>
        </AppModal>
    </PortalLayout>
</template>
