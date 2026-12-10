<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { ArrowDown, ArrowUp, Plus } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface SectionItem {
    id: number;
    school_class_id: number;
    academic_session_id: number | null;
    name: string;
    name_bn: string | null;
    code: string;
    capacity: number | null;
    is_active: boolean;
}

interface SchoolClassItem {
    id: number;
    name: string;
    name_bn: string | null;
    code: string;
    sequence: number;
    level_category: string | null;
    capacity: number | null;
    is_active: boolean;
    sections: SectionItem[];
}

const { t, formatNumber } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const classes = ref<SchoolClassItem[]>([]);
const loading = ref(false);
const savingOrder = ref(false);

const classModalOpen = ref(false);
const editingClass = ref<SchoolClassItem | null>(null);
const classSaving = ref(false);
const classErrors = ref<Record<string, string[]>>({});
const classForm = reactive({
    name: '',
    name_bn: '',
    code: '',
    level_category: '',
    capacity: '',
});

const sectionModalOpen = ref(false);
const sectionSaving = ref(false);
const sectionErrors = ref<Record<string, string[]>>({});
const sectionForm = reactive({
    school_class_id: 0,
    name: '',
    name_bn: '',
    code: '',
    capacity: '',
});

async function load(): Promise<void> {
    loading.value = true;
    try {
        const res = await http.get<ApiSuccessResponse<SchoolClassItem[]>>('/classes');
        classes.value = res.data.data;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

function openCreateClass(): void {
    editingClass.value = null;
    classForm.name = '';
    classForm.name_bn = '';
    classForm.code = '';
    classForm.level_category = '';
    classForm.capacity = '';
    classErrors.value = {};
    classModalOpen.value = true;
}

function openEditClass(item: SchoolClassItem): void {
    editingClass.value = item;
    classForm.name = item.name;
    classForm.name_bn = item.name_bn ?? '';
    classForm.code = item.code;
    classForm.level_category = item.level_category ?? '';
    classForm.capacity = item.capacity ? String(item.capacity) : '';
    classErrors.value = {};
    classModalOpen.value = true;
}

async function saveClass(): Promise<void> {
    classSaving.value = true;
    classErrors.value = {};
    try {
        const payload = {
            name: classForm.name,
            name_bn: classForm.name_bn || null,
            code: classForm.code,
            level_category: classForm.level_category || null,
            capacity: classForm.capacity ? Number(classForm.capacity) : null,
        };
        if (editingClass.value) {
            await http.put(`/classes/${editingClass.value.id}`, payload);
        } else {
            await http.post('/classes', payload);
        }
        toast.success(t('common.savedSuccess'));
        classModalOpen.value = false;
        await load();
    } catch (err) {
        classErrors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        classSaving.value = false;
    }
}

function moveClass(index: number, delta: number): void {
    const target = index + delta;
    if (target < 0 || target >= classes.value.length) return;
    const copy = [...classes.value];
    const [removed] = copy.splice(index, 1);
    copy.splice(target, 0, removed);
    classes.value = copy;
}

async function saveOrder(): Promise<void> {
    savingOrder.value = true;
    try {
        await http.post('/classes/reorder', {
            ordered_ids: classes.value.map((c) => c.id),
        });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        savingOrder.value = false;
    }
}

async function toggleClassStatus(item: SchoolClassItem): Promise<void> {
    try {
        await http.patch(`/classes/${item.id}/status`, { is_active: !item.is_active });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function openAddSection(classId: number): void {
    sectionForm.school_class_id = classId;
    sectionForm.name = '';
    sectionForm.name_bn = '';
    sectionForm.code = '';
    sectionForm.capacity = '';
    sectionErrors.value = {};
    sectionModalOpen.value = true;
}

async function saveSection(): Promise<void> {
    sectionSaving.value = true;
    sectionErrors.value = {};
    try {
        await http.post('/sections', {
            school_class_id: sectionForm.school_class_id,
            name: sectionForm.name,
            name_bn: sectionForm.name_bn || null,
            code: sectionForm.code,
            capacity: sectionForm.capacity ? Number(sectionForm.capacity) : null,
        });
        toast.success(t('common.savedSuccess'));
        sectionModalOpen.value = false;
        await load();
    } catch (err) {
        sectionErrors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        sectionSaving.value = false;
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.classesTitle') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-slate-600">{{ t('admin.classesTitle') }}</p>
                <div class="flex gap-2">
                    <AppButton v-if="auth.can('classes.manage')" variant="outline" :loading="savingOrder" @click="saveOrder">
                        {{ t('admin.reorderSave') }}
                    </AppButton>
                    <AppButton v-if="auth.can('classes.manage')" @click="openCreateClass">
                        <Plus class="h-4 w-4" />
                        {{ t('common.create') }}
                    </AppButton>
                </div>
            </div>

            <div v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</div>

            <div v-else class="space-y-3">
                <div
                    v-for="(item, index) in classes"
                    :key="item.id"
                    class="rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-700">
                                {{ formatNumber(index + 1) }}
                            </span>
                            <div>
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-bold text-slate-900">{{ item.name_bn || item.name }}</h3>
                                    <span class="text-xs text-slate-500">({{ item.name }} / {{ item.code }})</span>
                                    <AppBadge :tone="item.is_active ? 'success' : 'danger'">
                                        {{ item.is_active ? t('common.active') : t('common.inactive') }}
                                    </AppBadge>
                                </div>
                                <div class="mt-1.5 flex flex-wrap gap-1.5">
                                    <AppBadge v-for="sec in item.sections" :key="sec.id" tone="neutral">
                                        {{ sec.name_bn || sec.name }} ({{ sec.code }})
                                    </AppBadge>
                                </div>
                            </div>
                        </div>

                        <div v-if="auth.can('classes.manage')" class="flex flex-wrap items-center gap-1.5">
                            <AppButton size="sm" variant="ghost" aria-label="Move up" @click="moveClass(index, -1)">
                                <ArrowUp class="h-4 w-4" />
                            </AppButton>
                            <AppButton size="sm" variant="ghost" aria-label="Move down" @click="moveClass(index, 1)">
                                <ArrowDown class="h-4 w-4" />
                            </AppButton>
                            <AppButton v-if="auth.can('sections.manage')" size="sm" variant="outline" @click="openAddSection(item.id)">
                                {{ t('admin.addSection') }}
                            </AppButton>
                            <AppButton size="sm" variant="outline" @click="openEditClass(item)">
                                {{ t('common.edit') }}
                            </AppButton>
                            <AppButton size="sm" :variant="item.is_active ? 'danger' : 'outline'" @click="toggleClassStatus(item)">
                                {{ item.is_active ? t('common.deactivate') : t('common.activate') }}
                            </AppButton>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="classModalOpen" :title="editingClass ? t('common.edit') : t('common.create')" @close="classModalOpen = false">
            <form class="space-y-4" @submit.prevent="saveClass">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput v-model="classForm.name" :label="t('common.nameEn')" :error="classErrors.name" required />
                    <AppInput v-model="classForm.name_bn" :label="t('common.nameBn')" :error="classErrors.name_bn" />
                    <AppInput v-model="classForm.code" :label="t('common.code')" :error="classErrors.code" required />
                    <AppInput v-model="classForm.level_category" label="Level Category" :error="classErrors.level_category" />
                    <AppInput v-model="classForm.capacity" type="number" label="Capacity" :error="classErrors.capacity" />
                </div>
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="classModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="classSaving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="sectionModalOpen" :title="t('admin.addSection')" size="sm" @close="sectionModalOpen = false">
            <form class="space-y-4" @submit.prevent="saveSection">
                <AppInput v-model="sectionForm.name" :label="t('common.nameEn')" :error="sectionErrors.name" required />
                <AppInput v-model="sectionForm.name_bn" :label="t('common.nameBn')" :error="sectionErrors.name_bn" />
                <AppInput v-model="sectionForm.code" :label="t('common.code')" :error="sectionErrors.code" required />
                <AppInput v-model="sectionForm.capacity" type="number" label="Capacity" :error="sectionErrors.capacity" />
                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="sectionModalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="sectionSaving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
