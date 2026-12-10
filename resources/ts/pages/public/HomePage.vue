<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { ArrowRight, Bell, BookOpen, Calendar, CheckCircle2, GraduationCap, Mail, Phone, Search, Sparkles, UserCheck, Users } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import SocialLinksRow from '@/components/ui/SocialLinksRow.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http from '@/services/http';
import type { ApiSuccessResponse } from '@/types/api';

interface HomePayload {
    settings: Record<string, unknown>;
    current_session?: { id: number; name: string; name_bn?: string | null } | null;
    highlights: {
        active_students: number;
        active_teachers: number;
        active_classes: number;
    };
    featured_notices: Array<{
        id: number;
        title: string;
        title_bn?: string | null;
        category: string;
        published_at?: string | null;
    }>;
    upcoming_events: Array<{
        id: number;
        title: string;
        title_bn?: string | null;
        event_type: string;
        start_date: string;
    }>;
    pages: Record<string, { title: string; title_bn?: string | null; body: string; body_bn?: string | null }>;
}

const { t, locale, formatNumber } = useI18n();
const data = ref<HomePayload | null>(null);
const loading = ref(true);

function settingStr(key: string, fallback = ''): string {
    const val = data.value?.settings[key];
    return typeof val === 'string' ? val : fallback;
}

function settingBool(key: string, fallback = true): boolean {
    const val = data.value?.settings[key];
    if (val === undefined || val === null) return fallback;
    return val === true || val === 1 || val === '1';
}

const logoUrl = computed(() => settingStr('school.logo_url', '/images/school-logo.jpg'));

function onLogoError(event: Event): void {
    const img = event.target as HTMLImageElement | null;
    if (img && !img.src.endsWith('/images/school-logo.jpg')) {
        img.src = '/images/school-logo.jpg';
    }
}

const featuresList = computed<string[]>(() => {
    const raw = locale.value === 'bn' ? data.value?.settings['website.features_bn'] : data.value?.settings['website.features_en'];
    if (Array.isArray(raw)) return raw.map(String).filter(Boolean);
    const alt = data.value?.settings['website.features_bn'];
    return Array.isArray(alt) ? alt.map(String).filter(Boolean) : [];
});

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<HomePayload>>('/public/home');
        data.value = res.data.data;
    } finally {
        loading.value = false;
    }
});
</script>

<template>
    <PublicLayout>
        <section class="relative overflow-hidden bg-gradient-to-br from-primary-950 via-primary-800 to-primary-700 py-12 text-white sm:py-16">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p v-if="settingStr('website.bismillah_text')" class="mb-4 text-center text-xs font-medium tracking-wide text-accent-400">
                    {{ settingStr('website.bismillah_text') }}
                </p>

                <div class="grid items-center gap-8 lg:grid-cols-12">
                    <div class="lg:col-span-8">
                        <div class="mb-4 flex flex-wrap items-center gap-2.5">
                            <span
                                v-if="settingStr(locale === 'bn' ? 'website.admission_badge_bn' : 'website.admission_badge_en')"
                                class="inline-flex items-center gap-1.5 rounded-full border border-secondary-500/60 bg-secondary-600 px-3.5 py-1 text-xs font-bold text-white shadow-xs"
                            >
                                <Sparkles class="h-3.5 w-3.5 text-accent-400" />
                                {{ settingStr(locale === 'bn' ? 'website.admission_badge_bn' : 'website.admission_badge_en') }}
                            </span>
                            <AppBadge v-if="data?.current_session" tone="neutral" class="bg-white/15! text-white! ring-white/25!">
                                {{ locale === 'bn' ? 'শিক্ষাবর্ষ' : 'Session' }}:
                                {{ locale === 'bn' && data.current_session.name_bn ? data.current_session.name_bn : data.current_session.name }}
                            </AppBadge>
                        </div>

                        <h1 class="text-3xl font-bold tracking-tight text-white sm:text-5xl">
                            {{ settingStr(locale === 'bn' ? 'website.hero_title_bn' : 'website.hero_title_en', t('app.name')) }}
                        </h1>
                        <p class="mt-4 max-w-2xl text-sm leading-relaxed text-primary-100 sm:text-base">
                            {{ settingStr(locale === 'bn' ? 'website.hero_subtitle_bn' : 'website.hero_subtitle_en', t('app.tagline')) }}
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <RouterLink
                                v-if="settingBool('portals.public_admission_enabled', true)"
                                to="/admission/apply"
                                class="inline-flex items-center gap-2 rounded-lg bg-accent-500 px-5 py-2.5 text-sm font-bold text-primary-950 shadow-sm transition hover:bg-accent-400"
                            >
                                {{ t('nav.applyOnline') }}
                                <ArrowRight class="h-4 w-4" />
                            </RouterLink>
                            <RouterLink
                                v-if="settingBool('portals.public_result_search_enabled', true)"
                                to="/results"
                                class="inline-flex items-center gap-2 rounded-lg border border-white/30 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20"
                            >
                                <Search class="h-4 w-4" />
                                {{ t('nav.results') }}
                            </RouterLink>
                            <RouterLink
                                to="/routines"
                                class="inline-flex items-center gap-2 rounded-lg border border-white/30 bg-white/10 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-white/20"
                            >
                                {{ t('nav.routine') }}
                            </RouterLink>
                        </div>
                    </div>

                    <div class="flex flex-col items-center justify-center lg:col-span-4">
                        <div class="rounded-3xl border border-white/20 bg-white/10 p-5 text-center backdrop-blur-xs">
                            <img
                                :src="logoUrl"
                                :alt="settingStr('school.name_bn', t('app.name'))"
                                class="mx-auto h-40 w-40 rounded-full border-4 border-accent-400 bg-white object-cover shadow-lg sm:h-48 sm:w-48"
                                @error="onLogoError"
                            />
                            <p class="mt-3 text-base font-bold text-white">
                                {{ locale === 'bn' ? settingStr('school.name_bn', t('app.name')) : settingStr('school.name_en', t('app.name')) }}
                            </p>
                            <p class="mt-0.5 text-xs text-primary-100">
                                {{ locale === 'bn' ? settingStr('school.address_bn') : settingStr('school.address_en') }}
                            </p>
                            <p v-if="settingStr('school.phone')" class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-secondary-600 px-3 py-1 text-xs font-bold text-white">
                                <Phone class="h-3.5 w-3.5 text-accent-400" />
                                {{ settingStr('school.phone') }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="settingBool('website.show_stats_bar', true)" class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 sm:pt-10 lg:px-8">
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl border border-primary-100 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ locale === 'bn' ? 'সক্রিয় শিক্ষার্থী' : 'Active Students' }}
                            </span>
                            <p class="mt-2 text-2xl font-bold text-primary-950 sm:text-3xl">
                                {{ formatNumber(data?.highlights.active_students ?? 0) }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                            <Users class="h-5 w-5" aria-hidden="true" />
                        </div>
                    </div>
                </div>
                <div class="rounded-xl border border-primary-100 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ locale === 'bn' ? 'দক্ষ শিক্ষকমণ্ডলী' : 'Active Teachers' }}
                            </span>
                            <p class="mt-2 text-2xl font-bold text-primary-950 sm:text-3xl">
                                {{ formatNumber(data?.highlights.active_teachers ?? 0) }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-secondary-50 text-secondary-600">
                            <UserCheck class="h-5 w-5" aria-hidden="true" />
                        </div>
                    </div>
                </div>
                <div class="rounded-xl border border-primary-100 bg-white p-5 shadow-xs transition hover:-translate-y-0.5 hover:shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                                {{ locale === 'bn' ? 'শ্রেণি কার্যক্রম' : 'Academic Classes' }}
                            </span>
                            <p class="mt-2 text-2xl font-bold text-primary-950 sm:text-3xl">
                                {{ formatNumber(data?.highlights.active_classes ?? 0) }}
                            </p>
                        </div>
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-accent-50 text-accent-600">
                            <BookOpen class="h-5 w-5" aria-hidden="true" />
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="settingBool('website.show_features_section', true) && featuresList.length > 0" class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
            <div class="rounded-2xl border border-primary-100 bg-white p-6 shadow-2xs sm:p-8">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-2xl font-bold text-primary-900">
                            {{ settingStr(locale === 'bn' ? 'website.features_title_bn' : 'website.features_title_en', locale === 'bn' ? 'প্রতিষ্ঠানের বৈশিষ্ট্যসমূহ' : 'School Highlights') }}
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ settingStr(locale === 'bn' ? 'website.admission_badge_bn' : 'website.admission_badge_en') }}
                        </p>
                    </div>
                    <RouterLink to="/admission/apply" class="rounded-lg bg-secondary-600 px-4 py-2 text-xs font-bold text-white hover:bg-secondary-700">
                        {{ t('nav.applyOnline') }} &rarr;
                    </RouterLink>
                </div>

                <div class="grid gap-3 md:grid-cols-2">
                    <div v-for="(feature, idx) in featuresList" :key="idx" class="flex items-start gap-3 rounded-xl border border-slate-100 bg-primary-50/40 p-3.5">
                        <CheckCircle2 class="mt-0.5 h-5 w-5 shrink-0 text-secondary-600" />
                        <span class="text-sm font-medium text-slate-800">{{ feature }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section
            v-if="settingBool('website.show_notices_section', true) || settingBool('website.show_events_section', true)"
            class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:px-8"
        >
            <div v-if="settingBool('website.show_notices_section', true)" class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="flex items-center gap-2 text-lg font-bold text-primary-950">
                        <Bell class="h-5 w-5 text-primary-600" />
                        {{ t('nav.notices') }}
                    </h2>
                    <RouterLink to="/notices" class="text-xs font-semibold text-primary-700 hover:underline">{{ t('common.view') }} &rarr;</RouterLink>
                </div>
                <div v-if="loading" class="py-6 text-sm text-slate-500">{{ t('common.loading') }}</div>
                <div v-else class="divide-y divide-slate-100">
                    <div v-for="notice in data?.featured_notices ?? []" :key="notice.id" class="flex items-center justify-between gap-3 py-3 text-sm">
                        <RouterLink to="/notices" class="font-medium text-slate-800 hover:text-primary-700">
                            {{ locale === 'bn' && notice.title_bn ? notice.title_bn : notice.title }}
                        </RouterLink>
                        <AppBadge tone="neutral">{{ notice.category }}</AppBadge>
                    </div>
                    <p v-if="!data?.featured_notices.length" class="py-6 text-sm text-slate-500">{{ t('common.noData') }}</p>
                </div>
            </div>

            <div v-if="settingBool('website.show_events_section', true)" class="rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="flex items-center gap-2 text-lg font-bold text-primary-950">
                        <Calendar class="h-5 w-5 text-secondary-600" />
                        {{ t('nav.events') }}
                    </h2>
                    <RouterLink to="/events" class="text-xs font-semibold text-primary-700 hover:underline">{{ t('common.view') }} &rarr;</RouterLink>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="ev in data?.upcoming_events ?? []" :key="ev.id" class="py-3 text-sm">
                        <p class="font-medium text-slate-900">{{ locale === 'bn' && ev.title_bn ? ev.title_bn : ev.title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ ev.start_date }} &bull; {{ ev.event_type }}</p>
                    </div>
                    <p v-if="!data?.upcoming_events.length" class="py-6 text-sm text-slate-500">{{ t('common.noData') }}</p>
                </div>
            </div>
        </section>

        <section v-if="settingBool('website.show_principal_section', true) && data?.pages?.['principal-message']" class="border-t border-slate-200 bg-white py-10">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="rounded-2xl border border-primary-100 bg-primary-50/60 p-6 sm:p-8">
                    <div class="flex items-center gap-2 text-primary-900">
                        <GraduationCap class="h-5 w-5 text-secondary-600" />
                        <h2 class="text-lg font-bold">
                            {{ locale === 'bn' && data.pages['principal-message'].title_bn ? data.pages['principal-message'].title_bn : data.pages['principal-message'].title }}
                        </h2>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-slate-700">
                        {{ locale === 'bn' && data.pages['principal-message'].body_bn ? data.pages['principal-message'].body_bn : data.pages['principal-message'].body }}
                    </p>
                    <RouterLink to="/about" class="mt-4 inline-block text-xs font-semibold text-primary-700 hover:underline">
                        {{ t('nav.about') }} &rarr;
                    </RouterLink>
                </div>
            </div>
        </section>

        <section class="border-t border-primary-100 bg-secondary-50/70 py-8">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div>
                    <p class="text-sm font-bold text-primary-950">
                        {{ settingStr(locale === 'bn' ? 'website.admission_cta_note_bn' : 'website.admission_cta_note_en') }}
                    </p>
                    <div class="mt-2 flex flex-wrap gap-4 text-xs font-medium text-slate-700">
                        <a v-if="settingStr('school.phone')" :href="`tel:${settingStr('school.phone')}`" class="inline-flex items-center gap-1 hover:text-primary-700">
                            <Phone class="h-3.5 w-3.5 text-secondary-600" /> {{ settingStr('school.phone') }}
                        </a>
                        <a v-if="settingStr('school.email')" :href="`mailto:${settingStr('school.email')}`" class="inline-flex items-center gap-1 hover:text-primary-700">
                            <Mail class="h-3.5 w-3.5 text-primary-600" /> {{ settingStr('school.email') }}
                        </a>
                    </div>
                </div>
                <SocialLinksRow v-if="data?.settings" :settings="data.settings" />
            </div>
        </section>
    </PublicLayout>
</template>
