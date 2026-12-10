<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { CheckCircle2, Lock, Plus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface AcademicSession {
    id: number;
    name: string;
    name_bn: string | null;
    start_date: string;
    end_date: string;
    is_current: boolean;
    status: string;
    notes: string | null;
}

const { t, formatDate } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const sessions = ref<AcademicSession[]>([]);
const loading = ref(false);
const modalOpen = ref(false);
const editing = ref<AcademicSession | null>(null);
const saving = ref(false);
const errors = ref<Record<string, string[]>>({});

const form = reactive({
    name: '',
    name_bn: '',
    start_date: '',
    end_date: '',
    is_current: false,
    notes: '',
});

const closeTarget = ref<AcademicSession | null>(null);
const closeReason = ref('');
const closing = ref(false);

async function load(): Promise<void> {
    loading.value = true;
    try {
        const res = await http.get<ApiSuccessResponse<AcademicSession[]>>('/academic-sessions');
        sessions.value = res.data.data;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

function openCreate(): void {
    editing.value = null;
    form.name = '';
    form.name_bn = '';
    form.start_date = '';
    form.end_date = '';
    form.is_current = false;
    form.notes = '';
    errors.value = {};
    modalOpen.value = true;
}

function openEdit(session: AcademicSession): void {
    editing.value = session;
    form.name = session.name;
    form.name_bn = session.name_bn ?? '';
    form.start_date = session.start_date;
    form.end_date = session.end_date;
    form.is_current = session.is_current;
    form.notes = session.notes ?? '';
    errors.value = {};
    modalOpen.value = true;
}

async function save(): Promise<void> {
    saving.value = true;
    errors.value = {};
    try {
        if (editing.value) {
            await http.put(`/academic-sessions/${editing.value.id}`, form);
        } else {
            await http.post('/academic-sessions', form);
        }
        toast.success(t('common.savedSuccess'));
        modalOpen.value = false;
        await load();
    } catch (err) {
        errors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

async function activate(session: AcademicSession): Promise<void> {
    try {
        await http.post(`/academic-sessions/${session.id}/activate`);
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function confirmClose(): Promise<void> {
    if (!closeTarget.value) return;
    closing.value = true;
    try {
        await http.post(`/academic-sessions/${closeTarget.value.id}/close`, {
            reason: closeReason.value,
        });
        toast.success(t('common.savedSuccess'));
        closeTarget.value = null;
        closeReason.value = '';
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        closing.value = false;
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.sessionsTitle') }}</template>

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <p class="text-sm text-slate-600">{{ t('admin.sessionsTitle') }}</p>
                <AppButton v-if="auth.can('sessions.manage')" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    {{ t('common.create') }}
                </AppButton>
            </div>

            <div v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</div>

            <div v-else class="grid gap-4 md:grid-cols-2">
                <div
                    v-for="session in sessions"
                    :key="session.id"
                    class="rounded-xl border bg-white p-5 shadow-2xs"
                    :class="session.is_current ? 'border-primary-400 ring-1 ring-primary-200' : 'border-slate-200'"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ session.name_bn || session.name }}</h3>
                            <p class="text-xs text-slate-500">{{ session.name }} &bull; {{ formatDate(session.start_date) }} – {{ formatDate(session.end_date) }}</p>
                        </div>
                        <div class="flex gap-1.5">
                            <AppBadge v-if="session.is_current" tone="success">{{ t('admin.currentSession') }}</AppBadge>
                            <AppBadge :tone="session.status === 'active' ? 'info' : 'neutral'">{{ session.status }}</AppBadge>
                        </div>
                    </div>

                    <div v-if="auth.can('sessions.manage')" class="mt-4 flex flex-wrap gap-2">
                        <AppButton size="sm" variant="outline" @click="openEdit(session)">{{ t('common.edit') }}</AppButton>
                        <AppButton v-if="!session.is_current && session.status !== 'archived'" size="sm" @click="activate(session)">
                            <CheckCircle2 class="h-4 w-4" />
                            {{ t('admin.makeCurrent') }}
                        </AppButton>
                        <AppButton
                            v-if="!session.is_current && session.status === 'active'"
                            size="sm"
                            variant="danger"
                            @click="closeTarget = session"
                        >
                            <Lock class="h-4 w-4" />
                            {{ t('admin.closeSession') }}
                        </AppButton>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="modalOpen" :title="editing ? t('common.edit') : t('common.create')" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="save">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput v-model="form.name" :label="t('common.nameEn')" :error="errors.name" required />
                    <AppInput v-model="form.name_bn" :label="t('common.nameBn')" :error="errors.name_bn" />
                    <AppInput v-model="form.start_date" type="date" label="Start Date" :error="errors.start_date" required />
                    <AppInput v-model="form.end_date" type="date" label="End Date" :error="errors.end_date" required />
                </div>
                <label v-if="!editing" class="inline-flex items-center gap-2 text-sm text-slate-700">
                    <input v-model="form.is_current" type="checkbox" class="rounded border-slate-300 text-primary-600" />
                    <span>{{ t('admin.makeCurrent') }}</span>
                </label>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="modalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="saving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppConfirmDialog
            :open="Boolean(closeTarget)"
            :title="t('admin.closeSession')"
            :message="closeTarget ? `Close ${closeTarget.name}? Historical records will remain preserved.` : ''"
            :loading="closing"
            @cancel="closeTarget = null"
            @confirm="confirmClose"
        >
            <div class="mt-4">
                <AppInput v-model="closeReason" :label="t('common.reason')" required />
            </div>
        </AppConfirmDialog>
    </PortalLayout>
</template>
