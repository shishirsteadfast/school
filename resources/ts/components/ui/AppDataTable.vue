<script setup lang="ts">
import { Search } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import { useI18n } from '@/composables/useI18n';
import type { PaginationMeta } from '@/types/api';

export interface TableColumn {
    key: string;
    label: string;
    sortable?: boolean;
    align?: 'left' | 'right' | 'center';
}

withDefaults(
    defineProps<{
        columns: TableColumn[];
        rows: Record<string, unknown>[];
        loading?: boolean;
        error?: string | null;
        search?: string;
        searchPlaceholder?: string;
        meta?: PaginationMeta | null;
    }>(),
    {
        loading: false,
        error: null,
        search: '',
        meta: null,
    },
);

const emit = defineEmits<{
    'update:search': [value: string];
    pageChange: [page: number];
    sort: [key: string];
    retry: [];
}>();

const { t, formatNumber } = useI18n();
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-2xs">
        <div v-if="$slots.filters || search !== undefined" class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="relative w-full sm:max-w-xs">
                <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" aria-hidden="true" />
                <input
                    type="search"
                    :value="search"
                    :placeholder="searchPlaceholder || t('common.search')"
                    class="w-full rounded-lg border border-slate-300 bg-white py-2 pl-9 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-primary-600 focus:outline-none focus:ring-2 focus:ring-primary-100"
                    @input="emit('update:search', ($event.target as HTMLInputElement).value)"
                />
            </div>
            <div v-if="$slots.filters" class="flex flex-wrap items-center gap-2">
                <slot name="filters" />
            </div>
        </div>

        <div v-if="error" class="flex flex-col items-center justify-center gap-3 px-6 py-12 text-center">
            <p class="text-sm font-medium text-rose-600">{{ error }}</p>
            <AppButton variant="outline" size="sm" @click="emit('retry')">
                {{ t('common.retry') }}
            </AppButton>
        </div>

        <div v-else class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600">
                    <tr>
                        <th
                            v-for="col in columns"
                            :key="col.key"
                            scope="col"
                            class="px-4 py-3"
                            :class="{
                                'text-right': col.align === 'right',
                                'text-center': col.align === 'center',
                            }"
                        >
                            <button
                                v-if="col.sortable"
                                type="button"
                                class="inline-flex items-center gap-1 font-semibold hover:text-primary-700"
                                @click="emit('sort', col.key)"
                            >
                                {{ col.label }}
                            </button>
                            <span v-else>{{ col.label }}</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    <template v-if="loading">
                        <tr v-for="n in 4" :key="n">
                            <td v-for="col in columns" :key="col.key" class="px-4 py-3.5">
                                <div class="h-4 w-3/4 animate-pulse rounded bg-slate-200" />
                            </td>
                        </tr>
                    </template>
                    <template v-else-if="rows.length === 0">
                        <tr>
                            <td :colspan="columns.length" class="px-6 py-12 text-center text-sm text-slate-500">
                                {{ t('common.noData') }}
                            </td>
                        </tr>
                    </template>
                    <template v-else>
                        <tr
                            v-for="(row, index) in rows"
                            :key="String(row.id ?? index)"
                            class="transition-colors hover:bg-slate-50/70"
                        >
                            <td
                                v-for="col in columns"
                                :key="col.key"
                                class="px-4 py-3 text-slate-700"
                                :class="{
                                    'text-right': col.align === 'right',
                                    'text-center': col.align === 'center',
                                }"
                            >
                                <slot :name="`cell-${col.key}`" :row="row" :value="row[col.key]">
                                    {{ row[col.key] ?? '—' }}
                                </slot>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div
            v-if="meta && meta.last_page > 1"
            class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 bg-slate-50/50 px-4 py-3 text-xs text-slate-600 sm:flex-row"
        >
            <span>
                {{ t('common.showing') }} {{ formatNumber(meta.from ?? 0) }}–{{ formatNumber(meta.to ?? 0) }}
                {{ t('common.of') }} {{ formatNumber(meta.total) }} {{ t('common.records') }}
            </span>
            <div class="flex items-center gap-2">
                <AppButton
                    variant="outline"
                    size="sm"
                    :disabled="meta.current_page <= 1"
                    @click="emit('pageChange', meta.current_page - 1)"
                >
                    {{ t('common.previous') }}
                </AppButton>
                <AppButton
                    variant="outline"
                    size="sm"
                    :disabled="meta.current_page >= meta.last_page"
                    @click="emit('pageChange', meta.current_page + 1)"
                >
                    {{ t('common.next') }}
                </AppButton>
            </div>
        </div>
    </div>
</template>
