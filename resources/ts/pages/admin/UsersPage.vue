<script setup lang="ts">
import { onMounted, reactive, ref, watch } from 'vue';
import { KeyRound, Plus, UserCheck, UserX } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppConfirmDialog from '@/components/ui/AppConfirmDialog.vue';
import AppDataTable, { type TableColumn } from '@/components/ui/AppDataTable.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse, AuthUser, PaginatedResponse, PaginationMeta } from '@/types/api';

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const columns: TableColumn[] = [
    { key: 'name', label: 'Name' },
    { key: 'phone', label: 'Phone' },
    { key: 'email', label: 'Email' },
    { key: 'roles', label: 'Roles' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const rows = ref<AuthUser[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const search = ref('');
const roleFilter = ref('');
const availableRoles = ref<string[]>([]);

const modalOpen = ref(false);
const editingUser = ref<AuthUser | null>(null);
const saving = ref(false);
const formErrors = ref<Record<string, string[]>>({});
const generatedPassword = ref<string | null>(null);

const form = reactive({
    name: '',
    name_bn: '',
    phone: '',
    email: '',
    login_id: '',
    password: '',
    roles: [] as string[],
});

const statusTarget = ref<AuthUser | null>(null);
const statusReason = ref('');
const statusSaving = ref(false);

async function fetchUsers(page = 1): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<PaginatedResponse<AuthUser>>('/users', {
            params: {
                page,
                search: search.value || undefined,
                role: roleFilter.value || undefined,
            },
        });
        rows.value = res.data.data;
        meta.value = res.data.meta;
    } catch (err) {
        error.value = extractErrorMessage(err, t('common.errorOccurred'));
    } finally {
        loading.value = false;
    }
}

async function fetchRoles(): Promise<void> {
    if (!auth.can('roles.view')) return;
    try {
        const res = await http.get<ApiSuccessResponse<Array<{ name: string }>>>('/roles');
        availableRoles.value = res.data.data.map((r) => r.name);
    } catch {
        // Fallback when user lacks roles.view
    }
}

function openCreate(): void {
    editingUser.value = null;
    form.name = '';
    form.name_bn = '';
    form.phone = '';
    form.email = '';
    form.login_id = '';
    form.password = '';
    form.roles = [];
    formErrors.value = {};
    modalOpen.value = true;
}

function openEdit(user: AuthUser): void {
    editingUser.value = user;
    form.name = user.name;
    form.name_bn = user.name_bn ?? '';
    form.phone = user.phone;
    form.email = user.email ?? '';
    form.login_id = user.login_id ?? '';
    form.password = '';
    form.roles = [...user.roles];
    formErrors.value = {};
    modalOpen.value = true;
}

function toggleRole(roleName: string): void {
    if (form.roles.includes(roleName)) {
        form.roles = form.roles.filter((r) => r !== roleName);
    } else {
        form.roles = [...form.roles, roleName];
    }
}

async function saveUser(): Promise<void> {
    saving.value = true;
    formErrors.value = {};
    try {
        if (editingUser.value) {
            await http.put(`/users/${editingUser.value.id}`, {
                name: form.name,
                name_bn: form.name_bn || null,
                phone: form.phone,
                email: form.email || null,
                login_id: form.login_id || null,
                roles: form.roles,
            });
            toast.success(t('common.savedSuccess'));
            modalOpen.value = false;
        } else {
            const res = await http.post<ApiSuccessResponse<{ user: AuthUser; temporary_password: string | null }>>('/users', {
                name: form.name,
                name_bn: form.name_bn || null,
                phone: form.phone,
                email: form.email || null,
                login_id: form.login_id || null,
                password: form.password || null,
                roles: form.roles,
            });
            toast.success(t('common.savedSuccess'));
            modalOpen.value = false;
            if (res.data.data.temporary_password) {
                generatedPassword.value = res.data.data.temporary_password;
            }
        }
        await fetchUsers(meta.value?.current_page ?? 1);
    } catch (err) {
        formErrors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

async function confirmToggleStatus(): Promise<void> {
    if (!statusTarget.value) return;
    statusSaving.value = true;
    try {
        await http.patch(`/users/${statusTarget.value.id}/status`, {
            is_active: !statusTarget.value.is_active,
            reason: statusReason.value || null,
        });
        toast.success(t('common.savedSuccess'));
        statusTarget.value = null;
        statusReason.value = '';
        await fetchUsers(meta.value?.current_page ?? 1);
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        statusSaving.value = false;
    }
}

async function issueTempPassword(user: AuthUser): Promise<void> {
    try {
        const res = await http.post<ApiSuccessResponse<{ temporary_password: string }>>(`/users/${user.id}/reset-temporary-password`);
        generatedPassword.value = res.data.data.temporary_password;
        toast.success(t('common.savedSuccess'));
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

let searchTimer: ReturnType<typeof setTimeout> | null = null;
watch([search, roleFilter], () => {
    if (searchTimer) clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        fetchUsers(1);
    }, 250);
});

onMounted(async () => {
    await Promise.all([fetchUsers(1), fetchRoles()]);
});
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.usersTitle') }}</template>

        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-slate-600">{{ t('admin.usersTitle') }}</p>
                <AppButton v-if="auth.can('users.create')" @click="openCreate">
                    <Plus class="h-4 w-4" />
                    {{ t('common.create') }}
                </AppButton>
            </div>

            <AppDataTable
                v-model:search="search"
                :columns="columns"
                :rows="rows as unknown as Record<string, unknown>[]"
                :loading="loading"
                :error="error"
                :meta="meta"
                @page-change="fetchUsers"
                @retry="fetchUsers(1)"
            >
                <template #filters>
                    <select
                        v-model="roleFilter"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700"
                    >
                        <option value="">{{ t('common.all') }}</option>
                        <option v-for="role in availableRoles" :key="role" :value="role">{{ role }}</option>
                    </select>
                </template>

                <template #cell-name="{ row }">
                    <div>
                        <p class="font-semibold text-slate-900">{{ (row as unknown as AuthUser).name_bn || (row as unknown as AuthUser).name }}</p>
                        <p v-if="(row as unknown as AuthUser).name_bn" class="text-xs text-slate-500">{{ (row as unknown as AuthUser).name }}</p>
                    </div>
                </template>

                <template #cell-email="{ value }">
                    <span class="text-xs text-slate-600">{{ value || '—' }}</span>
                </template>

                <template #cell-roles="{ row }">
                    <div class="flex flex-wrap gap-1">
                        <AppBadge v-for="role in (row as unknown as AuthUser).roles" :key="role" tone="info">
                            {{ role }}
                        </AppBadge>
                    </div>
                </template>

                <template #cell-is_active="{ value }">
                    <AppBadge :tone="value ? 'success' : 'danger'">
                        {{ value ? t('common.active') : t('common.inactive') }}
                    </AppBadge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex items-center justify-end gap-1.5">
                        <AppButton
                            v-if="auth.can('users.update')"
                            size="sm"
                            variant="outline"
                            @click="openEdit(row as unknown as AuthUser)"
                        >
                            {{ t('common.edit') }}
                        </AppButton>
                        <AppButton
                            v-if="auth.can('users.update')"
                            size="sm"
                            variant="ghost"
                            aria-label="Reset temporary password"
                            @click="issueTempPassword(row as unknown as AuthUser)"
                        >
                            <KeyRound class="h-4 w-4" />
                        </AppButton>
                        <AppButton
                            v-if="auth.can('users.deactivate') && (row as unknown as AuthUser).id !== auth.user?.id"
                            size="sm"
                            :variant="(row as unknown as AuthUser).is_active ? 'danger' : 'outline'"
                            @click="statusTarget = row as unknown as AuthUser"
                        >
                            <UserX v-if="(row as unknown as AuthUser).is_active" class="h-4 w-4" />
                            <UserCheck v-else class="h-4 w-4" />
                        </AppButton>
                    </div>
                </template>
            </AppDataTable>
        </div>

        <AppModal :open="modalOpen" :title="editingUser ? t('common.edit') : t('common.create')" size="lg" @close="modalOpen = false">
            <form class="space-y-4" @submit.prevent="saveUser">
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput v-model="form.name" :label="t('common.nameEn')" :error="formErrors.name" required />
                    <AppInput v-model="form.name_bn" :label="t('common.nameBn')" :error="formErrors.name_bn" />
                    <AppInput v-model="form.phone" :label="t('common.phone')" :error="formErrors.phone" required />
                    <AppInput v-model="form.email" type="email" :label="t('common.emailOptional')" :error="formErrors.email" />
                    <AppInput v-model="form.login_id" :label="t('common.loginIdOptional')" :error="formErrors.login_id" />
                    <AppInput
                        v-if="!editingUser"
                        v-model="form.password"
                        type="password"
                        :label="t('auth.passwordLabel')"
                        :error="formErrors.password"
                        hint="Leave blank to auto-generate temporary password"
                    />
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-medium text-slate-700">{{ t('nav.roles') }} *</label>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="role in availableRoles"
                            :key="role"
                            type="button"
                            class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition"
                            :class="
                                form.roles.includes(role)
                                    ? 'border-primary-600 bg-primary-50 text-primary-800'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'
                            "
                            @click="toggleRole(role)"
                        >
                            {{ role }}
                        </button>
                    </div>
                    <p v-if="formErrors.roles" class="text-xs text-rose-600">{{ formErrors.roles[0] }}</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <AppButton variant="outline" @click="modalOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" :loading="saving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="Boolean(generatedPassword)" :title="t('admin.tempPasswordNotice')" size="sm" @close="generatedPassword = null">
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-center">
                <p class="font-mono text-lg font-bold tracking-wider text-amber-900">{{ generatedPassword }}</p>
            </div>
            <template #footer>
                <AppButton @click="generatedPassword = null">{{ t('common.close') }}</AppButton>
            </template>
        </AppModal>

        <AppConfirmDialog
            :open="Boolean(statusTarget)"
            :title="statusTarget?.is_active ? t('common.deactivate') : t('common.activate')"
            :message="statusTarget ? `${statusTarget.name} (${statusTarget.phone})` : ''"
            :variant="statusTarget?.is_active ? 'danger' : 'primary'"
            :loading="statusSaving"
            @cancel="statusTarget = null"
            @confirm="confirmToggleStatus"
        >
            <div class="mt-4">
                <AppInput v-model="statusReason" :label="t('common.reason')" />
            </div>
        </AppConfirmDialog>
    </PortalLayout>
</template>
