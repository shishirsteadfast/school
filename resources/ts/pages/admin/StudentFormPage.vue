<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { ArrowLeft, Eye, FileText } from '@lucide/vue';
import { useRoute, useRouter } from 'vue-router';
import StudentAdmissionForm, { type AdmissionFormSubmitPayload } from '@/components/students/StudentAdmissionForm.vue';
import AppButton from '@/components/ui/AppButton.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';
import type { StudentRecord } from '@/types/student';

const route = useRoute();
const router = useRouter();
const { t, locale } = useI18n();
const toast = useToastStore();

const studentId = computed(() => (route.params.id ? Number(route.params.id) : null));
const mode = computed<'create' | 'edit'>(() => (studentId.value ? 'edit' : 'create'));

const loading = ref(true);
const loadError = ref<string | null>(null);
const saving = ref(false);
const errors = ref<Record<string, string[]>>({});

const sessions = ref<Array<{ id: number; name: string; name_bn?: string | null; is_current: boolean }>>([]);
const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);
const sections = ref<Array<{ id: number; school_class_id: number; name: string; name_bn?: string | null }>>([]);
const settings = ref<Record<string, unknown>>({});
const initialStudent = ref<StudentRecord | null>(null);

async function loadPageData(): Promise<void> {
    loading.value = true;
    loadError.value = null;
    try {
        const requests: Array<Promise<unknown>> = [
            http.get<ApiSuccessResponse<typeof sessions.value>>('/academic-sessions'),
            http.get<ApiSuccessResponse<typeof classes.value>>('/classes'),
            http.get<ApiSuccessResponse<typeof sections.value>>('/sections', { params: { only_active: 1 } }),
            http.get<ApiSuccessResponse<Record<string, unknown>>>('/public/settings'),
        ];

        if (studentId.value) {
            requests.push(http.get<ApiSuccessResponse<StudentRecord>>(`/students/${studentId.value}`));
        }

        const results = await Promise.all(requests);
        sessions.value = (results[0] as { data: ApiSuccessResponse<typeof sessions.value> }).data.data;
        classes.value = (results[1] as { data: ApiSuccessResponse<typeof classes.value> }).data.data;
        sections.value = (results[2] as { data: ApiSuccessResponse<typeof sections.value> }).data.data;
        settings.value = (results[3] as { data: ApiSuccessResponse<Record<string, unknown>> }).data.data;

        if (studentId.value && results[4]) {
            initialStudent.value = (results[4] as { data: ApiSuccessResponse<StudentRecord> }).data.data;
        }
    } catch (err) {
        loadError.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
    }
}

async function handleSubmit(payload: AdmissionFormSubmitPayload): Promise<void> {
    saving.value = true;
    errors.value = {};
    try {
        if (mode.value === 'create') {
            const res = await http.post<ApiSuccessResponse<StudentRecord>>('/students', payload.formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            toast.success(t('common.savedSuccess'));
            await router.push(`/admin/students/${res.data.data.id}`);
        } else if (studentId.value) {
            const res = await http.post<ApiSuccessResponse<StudentRecord>>(`/students/${studentId.value}`, payload.formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
            toast.success(t('common.savedSuccess'));
            await router.push(`/admin/students/${res.data.data.id}`);
        }
    } catch (err) {
        errors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

function handleCancel(): void {
    if (studentId.value) {
        void router.push(`/admin/students/${studentId.value}`);
    } else {
        void router.push('/admin/students');
    }
}

onMounted(loadPageData);
</script>

<template>
    <PortalLayout>
        <template #title>
            {{
                mode === 'create'
                    ? locale === 'bn'
                        ? 'নতুন শিক্ষার্থী ভর্তি ফরম'
                        : 'Create Student (Admission Form)'
                    : locale === 'bn'
                      ? 'শিক্ষার্থীর ভর্তি ফরম সম্পাদনা'
                      : 'Edit Student (Admission Form)'
            }}
        </template>

        <div class="mx-auto max-w-5xl space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <AppButton variant="outline" size="sm" @click="router.push('/admin/students')">
                    <ArrowLeft class="h-4 w-4" />
                    {{ locale === 'bn' ? 'শিক্ষার্থী তালিকায় ফিরুন' : 'Back to Students' }}
                </AppButton>

                <div v-if="mode === 'edit' && studentId" class="flex flex-wrap items-center gap-2">
                    <AppButton variant="outline" size="sm" @click="router.push(`/admin/students/${studentId}`)">
                        <Eye class="h-4 w-4" />
                        {{ locale === 'bn' ? 'শিক্ষার্থী বিবরণ' : 'Student Details' }}
                    </AppButton>
                    <a
                        :href="`/api/v1/students/${studentId}/pdf`"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-primary-300 bg-primary-50 px-3 py-1.5 text-xs font-semibold text-primary-800 hover:bg-primary-100"
                    >
                        <FileText class="h-4 w-4" />
                        {{ locale === 'bn' ? 'ভর্তি ফরম PDF' : 'Admission Form PDF' }}
                    </a>
                </div>
            </div>

            <div v-if="loading" class="rounded-2xl border border-slate-200 bg-white p-12 text-center text-sm text-slate-500">
                {{ t('common.loading') }}
            </div>

            <div v-else-if="loadError" class="rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center text-sm text-rose-700">
                <p>{{ loadError }}</p>
                <AppButton class="mt-3" size="sm" variant="outline" @click="loadPageData">{{ t('common.retry') }}</AppButton>
            </div>

            <StudentAdmissionForm
                v-else
                :mode="mode"
                :sessions="sessions"
                :classes="classes"
                :sections="sections"
                :settings="settings"
                :initial-student="initialStudent"
                :errors="errors"
                :saving="saving"
                @submit="handleSubmit"
                @cancel="handleCancel"
            />
        </div>
    </PortalLayout>
</template>
