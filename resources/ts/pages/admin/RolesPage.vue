<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Plus } from '@lucide/vue';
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

interface RoleItem {
    id: number;
    name: string;
    permissions: string[];
    users_count: number;
}

const { t, formatNumber } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const roles = ref<RoleItem[]>([]);
const allPermissions = ref<string[]>([]);
const loading = ref(false);

const modalOpen = ref(false);
const editingRole = ref<RoleItem | null>(null);
const saving = ref(false);
const errors = ref<Record<string, string[]>>({});
const form = reactive({
    name: '',
    permissions: [] as string[],
});

async function load(): Promise<void> {
    loading.value = true;
    try {
        const [rolesRes, permRes] = await Promise.all([
            http.get<ApiSuccessResponse<RoleItem[]>>('/roles'),
            http.get<ApiSuccessResponse<string[]>>('/permissions'),
        ]);
        roles.value = rolesRes.data.data;
        allPermissions.value = permRes.data.data;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

function openCreate(): void {
    editingRole.value = null;
    form.name = '';
    form.permissions = [];
    errors.value = {};
    modalOpen.value = true;
}

function openEdit(role: RoleItem): void {
    editingRole.value = role;
    form.name = role.name;
    form.permissions = [...role.permissions];
    errors.value = {};
    modalOpen.value = true;
}

function togglePermission(permission: string): void {
    if (form.permissions.includes(permission)) {
        form.permissions = form.permissions.filter((p) => p !== permission);
    } else {
        form.permissions = [...form.permissions, permission];
    }
}

async function save(): Promise<void> {
    saving.value = true;
    errors.value = {};
    try {
        if (editingRole.value) {
            await http.put(`/roles/${editingRole.value.id}`, form);
        } else {
            await http.post('/roles', form);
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

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.rolesTitle') }}</template>

        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <p class="text-sm text-slate-600">{{ t('admin.rolesTitle') }}</p>
                <AppButton v-if="auth.can('roles.manage')" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    {{ t('common.create') }}
                </AppButton>
            </div>

            <div v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</div>

            <div v-else class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                <div v-for="role in roles" :key="role.id" class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-base font-bold text-slate-900">{{ role.name }}</h3>
                            <AppBadge tone="neutral">{{ formatNumber(role.users_count) }} users</AppBadge>
                        </div>
                        <p class="mt-2 text-xs text-slate-500">
                            {{ formatNumber(role.permissions.length) }} permissions assigned
                        </p>
                    </div>
                    <div class="mt-4 flex justify-end">
                        <AppButton
                            v-if="auth.can('roles.manage') && role.name !== 'Super Admin'"
                            size="sm"
                            variant="outline"
                            @click="openEdit(role)"
                        >
                            {{ t('common.edit') }}
                        </AppButton>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="modalOpen" :title="editingRole ? editingRole.name : t('common.create')" size="xl" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="save">
                <AppInput v-model="form.name" :label="t('common.nameEn')" :error="errors.name" required />

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700">{{ t('nav.roles') }}</label>
                    <div class="grid max-h-72 grid-cols-1 gap-2 overflow-y-auto rounded-xl border border-slate-200 p-3 sm:grid-cols-2 md:grid-cols-3">
                        <label
                            v-for="perm in allPermissions"
                            :key="perm"
                            class="flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-xs hover:bg-slate-50"
                        >
                            <input
                                type="checkbox"
                                :checked="form.permissions.includes(perm)"
                                class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                @change="togglePermission(perm)"
                            />
                            <span class="font-mono text-slate-700">{{ perm }}</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <AppButton variant="outline" @click="modalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="saving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
