<script setup lang="ts">
import { computed, ref } from 'vue';
import { TrendingDown, TrendingUp } from '@lucide/vue';
import { useI18n } from '@/composables/useI18n';
import type { MonthlyCollectionPoint } from '@/types/dashboard';

const props = defineProps<{
    series: MonthlyCollectionPoint[];
    monthBilled: string;
    monthCollected: string;
    monthDiscount: string;
    momChangePct: number | null;
}>();

const { t, locale, formatBdt, formatNumber } = useI18n();
const hoveredIndex = ref<number | null>(null);

const points = computed(() =>
    props.series.map((item) => {
        const numeric = Number(item.total);
        return {
            month: item.month,
            value: Number.isFinite(numeric) ? numeric : 0,
            count: item.count ?? 0,
            label: formatMonthLabel(item.month),
        };
    }),
);

const maxVal = computed(() => {
    const m = Math.max(...points.value.map((p) => p.value), 0);
    return m > 0 ? m : 1000;
});

const activePoint = computed(() => {
    if (hoveredIndex.value !== null && points.value[hoveredIndex.value]) {
        return points.value[hoveredIndex.value];
    }
    return points.value[points.value.length - 1] ?? null;
});

function formatMonthLabel(yyyyMm: string): string {
    const [year, month] = yyyyMm.split('-').map(Number);
    if (!year || !month) return yyyyMm;
    const date = new Date(Date.UTC(year, month - 1, 15));
    return new Intl.DateTimeFormat(locale.value === 'bn' ? 'bn-BD' : 'en-US', {
        month: 'short',
    }).format(date);
}

function barHeight(val: number): number {
    if (val <= 0) return 4;
    return Math.max(8, Math.round((val / maxVal.value) * 110));
}
</script>

<template>
    <section
        class="flex flex-col rounded-2xl border border-slate-200/90 bg-white p-5 shadow-2xs"
        aria-labelledby="collection-trend-heading"
    >
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 id="collection-trend-heading" class="text-sm font-bold tracking-tight text-slate-900">
                    {{ t('dashboard.collectionTrendTitle') }}
                </h2>
                <p v-if="activePoint" class="mt-0.5 text-xs text-slate-500 tabular-nums">
                    {{ activePoint.label }}:
                    <strong class="font-semibold text-primary-700">{{ formatBdt(activePoint.value) }}</strong>
                    <span>
                        ({{ formatNumber(activePoint.count) }}
                        {{
                            locale === 'bn'
                                ? t('dashboard.receiptsIssued')
                                : activePoint.count === 1
                                  ? 'receipt'
                                  : t('dashboard.receiptsIssued')
                        }})
                    </span>
                </p>
            </div>

            <div
                v-if="momChangePct !== null"
                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold tabular-nums"
                :class="momChangePct >= 0 ? 'bg-secondary-50 text-secondary-700' : 'bg-rose-50 text-rose-700'"
            >
                <TrendingUp v-if="momChangePct >= 0" class="h-3.5 w-3.5" aria-hidden="true" />
                <TrendingDown v-else class="h-3.5 w-3.5" aria-hidden="true" />
                {{ momChangePct >= 0 ? '+' : '' }}{{ formatNumber(momChangePct) }}% {{ t('dashboard.vsLastMonth') }}
            </div>
        </div>

        <!-- SVG 6-Month Bar Chart -->
        <div class="mt-4">
            <svg
                v-if="points.length > 0"
                viewBox="0 0 420 154"
                class="h-44 w-full overflow-visible"
                role="img"
                :aria-label="t('dashboard.collectionTrendTitle')"
            >
                <!-- Baseline & mid gridlines -->
                <line x1="10" y1="20" x2="410" y2="20" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1" />
                <line x1="10" y1="75" x2="410" y2="75" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1" />
                <line x1="10" y1="130" x2="410" y2="130" stroke="#cbd5e1" stroke-width="1" />

                <g
                    v-for="(pt, idx) in points"
                    :key="pt.month"
                    tabindex="0"
                    class="cursor-pointer outline-none"
                    :aria-label="`${pt.label}: ${formatBdt(pt.value)}`"
                    @mouseenter="hoveredIndex = idx"
                    @mouseleave="hoveredIndex = null"
                    @focus="hoveredIndex = idx"
                    @blur="hoveredIndex = null"
                >
                    <rect
                        :x="22 + idx * 64"
                        y="12"
                        width="44"
                        height="122"
                        rx="6"
                        fill="transparent"
                    />
                    <rect
                        :x="28 + idx * 64"
                        :y="130 - barHeight(pt.value)"
                        width="32"
                        :height="barHeight(pt.value)"
                        rx="5"
                        class="transition-all duration-200"
                        :fill="
                            hoveredIndex === idx || (hoveredIndex === null && idx === points.length - 1)
                                ? pt.value > 0
                                    ? '#1e3a9a'
                                    : '#cbd5e1'
                                : pt.value > 0
                                    ? '#5c7cf6'
                                    : '#e2e8f0'
                        "
                    />
                    <text
                        :x="44 + idx * 64"
                        y="147"
                        text-anchor="middle"
                        class="fill-slate-500 text-[11px] font-medium"
                    >
                        {{ pt.label }}
                    </text>
                </g>
            </svg>
        </div>

        <!-- Monthly Financial Ledger Summary Strip -->
        <div class="mt-3 grid grid-cols-3 gap-2 border-t border-slate-100 pt-3 text-xs tabular-nums">
            <div class="rounded-xl bg-slate-50 px-3 py-2">
                <p class="text-[11px] text-slate-500">{{ t('dashboard.billedThisMonth') }}</p>
                <p class="mt-0.5 font-bold text-slate-900">{{ formatBdt(monthBilled, false) }}</p>
            </div>
            <div class="rounded-xl bg-secondary-50/70 px-3 py-2">
                <p class="text-[11px] text-secondary-700">{{ t('dashboard.thisMonth') }}</p>
                <p class="mt-0.5 font-bold text-secondary-800">{{ formatBdt(monthCollected, false) }}</p>
            </div>
            <div class="rounded-xl bg-amber-50/70 px-3 py-2">
                <p class="text-[11px] text-amber-800">{{ t('dashboard.discountsThisMonth') }}</p>
                <p class="mt-0.5 font-bold text-amber-900">{{ formatBdt(monthDiscount, false) }}</p>
            </div>
        </div>
    </section>
</template>
