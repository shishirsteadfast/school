<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppDataTable, { type TableColumn } from '@/components/ui/AppDataTable.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import type { AuditActivityItem, PaginatedResponse, PaginationMeta } from '@/types/api';

const { t, locale, formatDateTime } = useI18n();

const columns = computed<TableColumn[]>(() => [
    { key: 'event', label: locale.value === 'bn' ? 'কার্যক্রম' : 'Activity' },
    { key: 'detail', label: locale.value === 'bn' ? 'বিবরণ' : 'Details' },
    { key: 'actor', label: locale.value === 'bn' ? 'সম্পাদনকারী' : 'Actor' },
    { key: 'ip_address', label: locale.value === 'bn' ? 'আইপি' : 'IP' },
    { key: 'created_at', label: locale.value === 'bn' ? 'সময়' : 'Timestamp' },
]);

const rows = ref<AuditActivityItem[]>([]);
const meta = ref<PaginationMeta | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);
const eventSearch = ref('');

async function load(page = 1): Promise<void> {
    loading.value = true;
    error.value = null;
    try {
        const res = await http.get<PaginatedResponse<AuditActivityItem>>('/audit-logs', {
            params: {
                page,
                event: eventSearch.value || undefined,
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

function asAuditRow(row: Record<string, unknown>): AuditActivityItem {
    return row as unknown as AuditActivityItem;
}

let timer: ReturnType<typeof setTimeout> | null = null;
watch(eventSearch, () => {
    if (timer) clearTimeout(timer);
    timer = setTimeout(() => load(1), 250);
});

onMounted(() => load(1));
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.auditLogsTitle') }}</template>

        <AppDataTable
            v-model:search="eventSearch"
            :columns="columns"
            :rows="rows as unknown as Record<string, unknown>[]"
            :loading="loading"
            :error="error"
            :meta="meta"
            :search-placeholder="locale === 'bn' ? 'কার্যক্রম, কারণ বা ব্যবহারকারী খুঁজুন...' : 'Filter by event, reason, or actor...'"
            @page-change="load"
            @retry="load(1)"
        >
            <template #cell-event="{ row }">
                <div class="space-y-1">
                    <AppBadge :tone="asAuditRow(row).tone">
                        {{ (locale === 'bn' ? asAuditRow(row).title_bn : asAuditRow(row).title) || asAuditRow(row).event }}
                    </AppBadge>
                    <p class="font-mono text-[11px] text-slate-400">{{ asAuditRow(row).event }}</p>
                </div>
            </template>
            <template #cell-detail="{ row }">
                <span class="text-xs text-slate-700">
                    {{ (locale === 'bn' ? asAuditRow(row).detail_bn : asAuditRow(row).detail) || asAuditRow(row).reason || '—' }}
                </span>
            </template>
            <template #cell-actor="{ row }">
                <span class="text-xs font-medium text-slate-700">
                    {{ (locale === 'bn' ? asAuditRow(row).actor_label_bn : asAuditRow(row).actor_label) || asAuditRow(row).actor?.name || 'System' }}
                </span>
                <span
                    v-if="asAuditRow(row).actor?.phone && asAuditRow(row).event !== 'auth.login.failed'"
                    class="ml-1 text-xs text-slate-500"
                >
                    ({{ asAuditRow(row).actor?.phone }})
                </span>
            </template>
            <template #cell-created_at="{ value }">
                <span class="text-xs text-slate-600">{{ formatDateTime(String(value || '')) }}</span>
            </template>
        </AppDataTable>
    </PortalLayout>
</template>
