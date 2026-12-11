<script setup lang="ts">
import { onMounted, ref, watch } from 'vue';
import { Edit3, Eye, FileText, Plus } from '@lucide/vue';
import { useRouter } from 'vue-router';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppDataTable, { type TableColumn } from '@/components/ui/AppDataTable.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { ApiSuccessResponse, PaginatedResponse, PaginationMeta } from '@/types/api';
import type { StudentRecord } from '@/types/student';

const { t, locale } = useI18n();
const auth = useAuthStore();
const router = useRouter();

const columns: TableColumn[] = [
    { key: 'student_id_code', label: 'Student ID / Form No' },
    { key: 'name', label: 'Student' },
    { key: 'class', label: 'Class / Roll' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Actions', align: 'right' },
];

const rows = ref<StudentRecord[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const search = ref('');
const classFilter = ref('');
const statusFilter = ref('');

const classes = ref<Array<{ id: number; name: string; name_bn?: string | null }>>([]);

async function fetchStudents(page = 1): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<PaginatedResponse<StudentRecord>>('/students', {
            params: {
                page,
                search: search.value || undefined,
                school_class_id: classFilter.value || undefined,
                status: statusFilter.value || undefined,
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

async function fetchClasses(): Promise<void> {
    try {
        const res = await http.get<ApiSuccessResponse<typeof classes.value>>('/classes');
        classes.value = res.data.data;
    } catch {
        // Ignore lookup error if limited permissions
    }
}

function statusTone(status: string): 'success' | 'warning' | 'danger' | 'info' | 'neutral' {
    switch (status) {
        case 'active':
            return 'success';
        case 'transferred':
        case 'graduated':
            return 'info';
        case 'withdrawn':
        case 'inactive':
            return 'danger';
        default:
            return 'warning';
    }
}

let timer: ReturnType<typeof setTimeout> | null = null;
watch([search, classFilter, statusFilter], () => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => fetchStudents(1), 250);
});

onMounted(async () => {
    await Promise.all([fetchStudents(1), fetchClasses()]);
});
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.students') }}</template>

        <div class="space-y-4">
            <div class="flex justify-end">
                <AppButton v-if="auth.can('students.create')" @click="router.push('/admin/students/create')">
                    <Plus class="h-4 w-4" /> {{ t('common.create') }}
                </AppButton>
            </div>

            <AppDataTable
                v-model:search="search"
                :columns="columns"
                :rows="rows as unknown as Record<string, unknown>[]"
                :loading="loading"
                :error="error"
                :meta="meta"
                @page-change="fetchStudents"
                @retry="fetchStudents(1)"
            >
                <template #filters>
                    <select v-model="classFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                        <option value="">{{ t('common.all') }}</option>
                        <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name_bn || c.name }}</option>
                    </select>
                    <select v-model="statusFilter" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-700">
                        <option value="">{{ locale === 'bn' ? 'সকল অবস্থা' : 'All Statuses' }}</option>
                        <option value="active">Active</option>
                        <option value="transferred">Transferred</option>
                        <option value="graduated">Graduated</option>
                        <option value="withdrawn">Withdrawn</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </template>

                <template #cell-student_id_code="{ row }">
                    <div class="text-xs">
                        <p class="font-mono font-bold text-slate-900">{{ (row as unknown as StudentRecord).student_id_code }}</p>
                        <p v-if="(row as unknown as StudentRecord).form_number" class="font-mono text-[11px] text-slate-500">
                            Form: {{ (row as unknown as StudentRecord).form_number }}
                        </p>
                    </div>
                </template>

                <template #cell-name="{ row }">
                    <RouterLink
                        :to="`/admin/students/${(row as unknown as StudentRecord).id}`"
                        class="block group"
                    >
                        <p class="font-semibold text-slate-900 group-hover:text-primary-700 group-hover:underline">
                            {{ (row as unknown as StudentRecord).name_bn || (row as unknown as StudentRecord).name }}
                        </p>
                        <p v-if="(row as unknown as StudentRecord).name_bn" class="text-xs text-slate-500">
                            {{ (row as unknown as StudentRecord).name }}
                        </p>
                    </RouterLink>
                </template>

                <template #cell-class="{ row }">
                    <span v-if="(row as unknown as StudentRecord).active_enrollment" class="text-xs">
                        {{
                            (row as unknown as StudentRecord).active_enrollment?.school_class?.name_bn ||
                            (row as unknown as StudentRecord).active_enrollment?.school_class?.name
                        }}
                        <span v-if="(row as unknown as StudentRecord).active_enrollment?.section">
                            ({{
                                (row as unknown as StudentRecord).active_enrollment?.section?.name_bn ||
                                (row as unknown as StudentRecord).active_enrollment?.section?.name
                            }})
                        </span>
                        <span v-if="(row as unknown as StudentRecord).active_enrollment?.class_roll">
                            &bull; Roll #{{ (row as unknown as StudentRecord).active_enrollment?.class_roll }}
                        </span>
                    </span>
                    <span v-else class="text-xs text-slate-400">—</span>
                </template>

                <template #cell-status="{ value }">
                    <AppBadge :tone="statusTone(String(value))">{{ value }}</AppBadge>
                </template>

                <template #cell-actions="{ row }">
                    <div class="flex justify-end gap-1.5">
                        <a
                            :href="`/api/v1/students/${(row as unknown as StudentRecord).id}/pdf`"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                            title="Admission Form PDF"
                        >
                            <FileText class="h-3.5 w-3.5 text-primary-700" /> PDF
                        </a>
                        <AppButton
                            v-if="auth.can('students.update')"
                            size="sm"
                            variant="outline"
                            @click="router.push(`/admin/students/${(row as unknown as StudentRecord).id}/edit`)"
                        >
                            <Edit3 class="h-3.5 w-3.5" /> {{ t('common.edit') }}
                        </AppButton>
                        <AppButton
                            size="sm"
                            variant="outline"
                            @click="router.push(`/admin/students/${(row as unknown as StudentRecord).id}`)"
                        >
                            <Eye class="h-3.5 w-3.5" /> {{ t('common.view') }}
                        </AppButton>
                    </div>
                </template>
            </AppDataTable>
        </div>
    </PortalLayout>
</template>
