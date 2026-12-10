<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Award, Plus, Printer, XCircle } from '@lucide/vue';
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

interface TemplateItem {
    id: number;
    code: string;
    name: string;
    name_bn?: string | null;
}

interface CertificateItem {
    id: number;
    certificate_number: string;
    issue_date: string;
    status: string;
    cancellation_reason?: string | null;
    template?: { code: string; name: string; name_bn?: string | null };
    student?: { id: number; student_id_code: string; name: string; name_bn?: string | null };
}

const { t, locale } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const templates = ref<TemplateItem[]>([]);
const issuedList = ref<CertificateItem[]>([]);
const issueModal = ref(false);
const cancelId = ref<number | null>(null);
const cancelReason = ref('');

const form = reactive({
    certificate_template_id: '',
    student_id: '',
    issue_date: new Date().toISOString().slice(0, 10),
});

async function load(): Promise<void> {
    try {
        const [tRes, iRes] = await Promise.all([
            http.get<ApiSuccessResponse<TemplateItem[]>>('/certificates/templates'),
            http.get<ApiSuccessResponse<{ data: CertificateItem[] }>>('/certificates/issued'),
        ]);
        templates.value = tRes.data.data;
        issuedList.value = iRes.data.data.data ?? [];
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function issueCert(): Promise<void> {
    try {
        await http.post('/certificates/issue', {
            certificate_template_id: Number(form.certificate_template_id),
            student_id: Number(form.student_id),
            issue_date: form.issue_date,
        });
        toast.success(t('common.savedSuccess'));
        issueModal.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function confirmCancel(): Promise<void> {
    if (!cancelId.value || !cancelReason.value.trim()) return;
    try {
        await http.post(`/certificates/${cancelId.value}/cancel`, { reason: cancelReason.value });
        toast.success(t('common.savedSuccess'));
        cancelId.value = null;
        cancelReason.value = '';
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.certificates') }}</h1>
                <AppButton v-if="auth.can('certificates.issue')" @click="issueModal = true">
                    <Plus class="h-4 w-4" />
                    {{ locale === 'bn' ? 'সনদ ইস্যু করুন' : 'Issue Certificate' }}
                </AppButton>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white">
                <div class="divide-y divide-slate-100 text-sm">
                    <div v-for="cert in issuedList" :key="cert.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5">
                        <div>
                            <div class="flex items-center gap-2">
                                <Award class="h-4 w-4 text-primary-600" />
                                <span class="font-mono font-semibold text-slate-900">{{ cert.certificate_number }}</span>
                                <AppBadge :tone="cert.status === 'issued' ? 'success' : 'danger'">{{ cert.status }}</AppBadge>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-600">
                                {{ locale === 'bn' && cert.template?.name_bn ? cert.template.name_bn : cert.template?.name }} &bull;
                                {{ cert.student?.name }} ({{ cert.student?.student_id_code }}) &bull; {{ cert.issue_date }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <a :href="`/api/v1/certificates/${cert.id}/pdf`" target="_blank" rel="noopener">
                                <AppButton size="sm" variant="outline"><Printer class="h-3.5 w-3.5" /> PDF</AppButton>
                            </a>
                            <AppButton v-if="auth.can('certificates.cancel') && cert.status === 'issued'" size="sm" variant="danger" @click="cancelId = cert.id">
                                <XCircle class="h-3.5 w-3.5" /> {{ t('common.cancel') }}
                            </AppButton>
                        </div>
                    </div>
                    <p v-if="issuedList.length === 0" class="p-8 text-center text-slate-500">{{ t('common.noData') }}</p>
                </div>
            </div>
        </div>

        <AppModal :open="issueModal" title="Issue Official Certificate" @close="issueModal = false">
            <form class="space-y-3" @submit.prevent="issueCert">
                <AppSelect v-model="form.certificate_template_id" label="Template" required :options="templates.map((tpl) => ({ value: tpl.id, label: `${tpl.code} — ${tpl.name}` }))" />
                <AppInput v-model="form.student_id" type="number" label="Student ID (Numeric PK)" required />
                <AppInput v-model="form.issue_date" type="date" label="Issue Date" required />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="issueModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="cancelId !== null" title="Cancel Certificate" @close="cancelId = null">
            <form class="space-y-3" @submit.prevent="confirmCancel">
                <AppInput v-model="cancelReason" :label="t('common.reason')" required />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="cancelId = null">{{ t('common.cancel') }}</AppButton><AppButton variant="danger" type="submit">{{ t('common.confirm') }}</AppButton></div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
