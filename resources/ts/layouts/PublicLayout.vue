<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import {
    Award,
    Bell,
    BookOpen,
    CalendarDays,
    ChevronRight,
    Clock,
    Download,
    Home,
    Image,
    Info,
    LayoutDashboard,
    LogIn,
    Mail,
    MapPin,
    Menu,
    Phone,
    PhoneCall,
    UserPlus,
    Users,
    X,
} from '@lucide/vue';
import { useRoute } from 'vue-router';
import LocaleSwitcher from '@/components/ui/LocaleSwitcher.vue';
import SocialLinksRow from '@/components/ui/SocialLinksRow.vue';
import { useI18n } from '@/composables/useI18n';
import http from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { ApiSuccessResponse } from '@/types/api';

const { t, locale, formatNumber } = useI18n();
const auth = useAuthStore();
const route = useRoute();
const mobileNavOpen = ref(false);
const settings = ref<Record<string, unknown>>({});

const logoUrl = computed(() => {
    const val = settings.value['school.logo_url'];
    return typeof val === 'string' && val ? val : '/images/school-logo.jpg';
});

function onLogoError(event: Event): void {
    const img = event.target as HTMLImageElement | null;
    if (img && !img.src.endsWith('/images/school-logo.jpg')) {
        img.src = '/images/school-logo.jpg';
    }
}

const schoolName = computed(() => {
    const bnName = settings.value['school.name_bn'];
    const enName = settings.value['school.name_en'];
    return locale.value === 'bn'
        ? typeof bnName === 'string' && bnName
            ? bnName
            : t('app.name')
        : typeof enName === 'string' && enName
          ? enName
          : t('app.name');
});

const schoolPhone = computed(() => {
    const val = settings.value['school.phone'];
    if (val === undefined) return '01717-728779';
    return typeof val === 'string' ? val.trim() : '';
});

const schoolEmail = computed(() => {
    const val = settings.value['school.email'];
    if (val === undefined) return 'barnomalamodelschool@gmail.com';
    return typeof val === 'string' ? val.trim() : '';
});

const establishedYear = computed(() => {
    const val = settings.value['school.established_year'];
    if (typeof val === 'string' && val.trim()) return val.trim();
    return '2026';
});

const schoolShortAddress = computed(() => {
    const bnAddr = settings.value['school.short_address_bn'] || settings.value['school.address_bn'];
    const enAddr = settings.value['school.address_en'];
    const base =
        locale.value === 'bn'
            ? typeof bnAddr === 'string' && bnAddr
                ? bnAddr
                : 'পান্ডুল, উলিপুর, কুড়িগ্রাম'
            : typeof enAddr === 'string' && enAddr
              ? enAddr
              : 'Pandul, Ulipur, Kurigram';
    const estLabel = locale.value === 'bn' ? 'স্থাপিত:' : 'Est.';
    return establishedYear.value ? `${base} • ${estLabel} ${formatNumber(establishedYear.value)}` : base;
});

const schoolFullAddress = computed(() => {
    const bnAddr = settings.value['school.address_bn'] || settings.value['school.short_address_bn'];
    const enAddr = settings.value['school.address_en'];
    return locale.value === 'bn'
        ? typeof bnAddr === 'string' && bnAddr
            ? bnAddr
            : 'পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম।'
        : typeof enAddr === 'string' && enAddr
          ? enAddr
          : 'Pandul-Khochabari Road, Ulipur, Kurigram';
});

const footerAbout = computed(() => {
    const bnAbout = settings.value['website.about_bn'];
    const enAbout = settings.value['website.about_en'];
    if (locale.value === 'bn') {
        return typeof bnAbout === 'string' && bnAbout
            ? bnAbout
            : 'সম্পূর্ণ নিরিবিলি ও মনোরম পরিবেশে দক্ষ শিক্ষকমণ্ডলী দ্বারা পরিচালিত একটি আধুনিক শিক্ষাপ্রতিষ্ঠান।';
    }
    return typeof enAbout === 'string' && enAbout
        ? enAbout
        : 'Quality education in a peaceful environment guided by experienced teachers and structured daily learning.';
});

const currentYear = computed(() => formatNumber(new Date().getFullYear()));

const desktopNavItems = computed(() => [
    { to: '/', label: t('nav.home'), icon: Home },
    { to: '/about', label: t('nav.headerAbout'), icon: Info },
    { to: '/teachers', label: t('nav.headerTeachers'), icon: Users },
    { to: '/academics', label: t('nav.headerAcademics'), icon: BookOpen },
    { to: '/routines', label: t('nav.headerRoutine'), icon: CalendarDays },
    { to: '/notices', label: t('nav.headerNotices'), icon: Bell },
    { to: '/results', label: t('nav.headerResults'), icon: Award },
    { to: '/contact', label: t('nav.contact'), icon: PhoneCall },
]);

const mobileNavItems = computed(() => [
    { to: '/', label: t('nav.home'), icon: Home },
    { to: '/about', label: t('nav.about'), icon: Info },
    { to: '/teachers', label: t('nav.teachers'), icon: Users },
    { to: '/academics', label: t('nav.academics'), icon: BookOpen },
    { to: '/routines', label: t('nav.routine'), icon: CalendarDays },
    { to: '/notices', label: t('nav.notices'), icon: Bell },
    { to: '/results', label: t('nav.results'), icon: Award },
    { to: '/gallery', label: t('nav.gallery'), icon: Image },
    { to: '/downloads', label: t('nav.downloads'), icon: Download },
    { to: '/events', label: t('nav.events'), icon: CalendarDays },
    { to: '/contact', label: t('nav.contact'), icon: PhoneCall },
]);

const footerQuickLinks = computed(() => [
    { to: '/', label: t('nav.home') },
    { to: '/about', label: t('nav.about') },
    { to: '/teachers', label: t('nav.teachers') },
    { to: '/notices', label: t('nav.notices') },
    { to: '/events', label: t('nav.events') },
    { to: '/contact', label: t('nav.contact') },
]);

const footerAcademicLinks = computed(() => [
    { to: '/academics', label: t('nav.academics') },
    { to: '/routines', label: t('nav.routine') },
    { to: '/results', label: t('nav.results') },
    { to: '/admission/apply', label: t('nav.applyOnline') },
    { to: '/gallery', label: t('nav.gallery') },
    { to: '/downloads', label: t('nav.downloads') },
    { to: auth.isAuthenticated ? '/portal' : '/login', label: auth.isAuthenticated ? t('nav.dashboard') : t('nav.portalLogin') },
]);

function isNavActive(to: string): boolean {
    if (to === '/') {
        return route.path === '/';
    }
    return route.path === to || route.path.startsWith(`${to}/`);
}

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<Record<string, unknown>>>('/public/settings');
        settings.value = res.data.data;
    } catch {
        // Fallback to locale defaults cleanly
    }
});
</script>

<template>
    <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
        <!-- Top Utility Bar -->
        <div class="no-print border-b border-primary-900 bg-primary-950 text-xs text-primary-100">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-1.5 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3 sm:gap-5">
                    <a
                        v-if="schoolPhone"
                        :href="`tel:${schoolPhone}`"
                        class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap transition hover:text-accent-400"
                    >
                        <Phone class="h-3.5 w-3.5 shrink-0 text-accent-400" aria-hidden="true" />
                        <span>{{ schoolPhone }}</span>
                    </a>
                    <a
                        v-if="schoolEmail"
                        :href="`mailto:${schoolEmail}`"
                        class="hidden min-w-0 items-center gap-1.5 whitespace-nowrap transition hover:text-accent-400 sm:inline-flex"
                    >
                        <Mail class="h-3.5 w-3.5 shrink-0 text-accent-400" aria-hidden="true" />
                        <span class="truncate">{{ schoolEmail }}</span>
                    </a>
                </div>
                <div class="ml-auto flex shrink-0 items-center">
                    <SocialLinksRow :settings="settings" variant="dark-bar" icon-only fallback-to-defaults />
                </div>
            </div>
        </div>

        <!-- Sticky Institutional Header -->
        <header class="no-print sticky top-0 z-30 border-b border-slate-200 bg-white/95 shadow-2xs backdrop-blur-xs">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-1.5 px-3 py-2.5 sm:gap-4 sm:px-6 lg:px-8">
                <RouterLink to="/" class="flex min-w-0 items-center gap-2 sm:gap-3">
                    <img
                        :src="logoUrl"
                        :alt="schoolName"
                        class="h-8 w-8 shrink-0 rounded-full border-2 border-primary-600 bg-white object-cover shadow-xs sm:h-11 sm:w-11"
                        @error="onLogoError"
                    />
                    <div class="min-w-0">
                        <p class="truncate whitespace-nowrap text-[13px] font-bold leading-tight text-primary-950 sm:text-base lg:text-lg">
                            {{ schoolName }}
                        </p>
                        <p class="hidden truncate whitespace-nowrap text-xs text-slate-600 sm:block">
                            {{ schoolShortAddress }}
                        </p>
                    </div>
                </RouterLink>

                <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
                    <LocaleSwitcher />
                    <RouterLink
                        :to="auth.isAuthenticated ? '/portal' : '/login'"
                        class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-lg bg-primary-600 px-2 py-1.5 text-[11px] font-semibold text-white shadow-xs transition hover:bg-primary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 sm:gap-1.5 sm:px-3.5 sm:py-2 sm:text-sm"
                    >
                        <LayoutDashboard v-if="auth.isAuthenticated" class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" aria-hidden="true" />
                        <LogIn v-else class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" aria-hidden="true" />
                        <span v-if="auth.isAuthenticated">{{ t('nav.dashboard') }}</span>
                        <template v-else>
                            <span class="sm:hidden">{{ t('nav.login') }}</span>
                            <span class="hidden sm:inline">{{ t('nav.portalLogin') }}</span>
                        </template>
                    </RouterLink>
                    <button
                        type="button"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-100 lg:hidden"
                        :aria-expanded="mobileNavOpen"
                        aria-label="Toggle navigation menu"
                        @click="mobileNavOpen = !mobileNavOpen"
                    >
                        <X v-if="mobileNavOpen" class="h-5 w-5" />
                        <Menu v-else class="h-5 w-5" />
                    </button>
                </div>
            </div>

            <!-- Desktop Icon Navigation Bar -->
            <nav aria-label="Primary Navigation" class="hidden border-t border-slate-100 bg-slate-50/90 lg:block">
                <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-1.5 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-0.5 xl:gap-1">
                        <RouterLink
                            v-for="item in desktopNavItems"
                            :key="item.to"
                            :to="item.to"
                            class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-[13px] font-medium transition xl:px-3 xl:text-sm"
                            :class="
                                isNavActive(item.to)
                                    ? 'bg-white font-semibold text-primary-700 shadow-2xs ring-1 ring-primary-100'
                                    : 'text-slate-700 hover:bg-white hover:text-primary-700'
                            "
                        >
                            <component
                                :is="item.icon"
                                class="h-4 w-4 shrink-0"
                                :class="isNavActive(item.to) ? 'text-primary-600' : 'text-slate-500'"
                                aria-hidden="true"
                            />
                            <span>{{ item.label }}</span>
                        </RouterLink>
                    </div>

                    <RouterLink
                        to="/admission/apply"
                        class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg bg-secondary-600 px-3 py-1.5 text-[13px] font-semibold text-white shadow-2xs transition hover:bg-secondary-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-secondary-500 focus-visible:ring-offset-2 xl:px-3.5 xl:text-sm"
                    >
                        <UserPlus class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ t('nav.headerAdmission') }}</span>
                    </RouterLink>
                </div>
            </nav>

            <!-- Mobile / Tablet Navigation Drawer -->
            <div v-if="mobileNavOpen" class="border-t border-slate-200 bg-white px-4 py-3 shadow-md lg:hidden">
                <div class="grid gap-1.5 text-sm font-medium sm:grid-cols-2">
                    <RouterLink
                        v-for="item in mobileNavItems"
                        :key="item.to"
                        :to="item.to"
                        class="flex items-center gap-2.5 whitespace-nowrap rounded-lg px-3 py-2.5 transition"
                        :class="isNavActive(item.to) ? 'bg-primary-50 font-semibold text-primary-700' : 'text-slate-700 hover:bg-slate-100'"
                        @click="mobileNavOpen = false"
                    >
                        <component
                            :is="item.icon"
                            class="h-4 w-4 shrink-0"
                            :class="isNavActive(item.to) ? 'text-primary-600' : 'text-slate-500'"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </RouterLink>
                    <RouterLink
                        to="/admission/apply"
                        class="flex items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-secondary-600 px-3 py-2.5 font-semibold text-white transition hover:bg-secondary-700 sm:col-span-2"
                        @click="mobileNavOpen = false"
                    >
                        <UserPlus class="h-4 w-4 shrink-0" aria-hidden="true" />
                        <span>{{ t('nav.applyOnline') }}</span>
                    </RouterLink>
                </div>
            </div>
        </header>

        <main class="flex-1">
            <slot />
        </main>

        <!-- Standard Structured Institutional Footer -->
        <footer class="no-print border-t border-primary-900 bg-primary-950 text-primary-100">
            <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-12">
                    <!-- Column 1: School Identity & Social Icons -->
                    <div class="space-y-4 lg:col-span-4">
                        <RouterLink to="/" class="flex items-center gap-3">
                            <img
                                :src="logoUrl"
                                :alt="schoolName"
                                class="h-12 w-12 shrink-0 rounded-full border-2 border-accent-400 bg-white object-cover shadow-xs"
                                @error="onLogoError"
                            />
                            <div>
                                <p class="text-base font-bold leading-snug text-white">{{ schoolName }}</p>
                                <p class="text-xs text-accent-400">
                                    {{ locale === 'bn' ? 'স্থাপিত:' : 'Established' }} {{ formatNumber(establishedYear) }}
                                </p>
                            </div>
                        </RouterLink>

                        <p class="text-sm leading-relaxed text-primary-200">
                            {{ footerAbout }}
                        </p>

                        <div class="pt-1">
                            <p class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-primary-300">
                                {{ t('footer.followUs') }}
                            </p>
                            <SocialLinksRow :settings="settings" variant="dark-icon" icon-only fallback-to-defaults />
                        </div>
                    </div>

                    <!-- Column 2: Quick Links -->
                    <div class="lg:col-span-2">
                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-accent-400">
                            {{ t('footer.quickLinks') }}
                        </h3>
                        <ul class="space-y-2.5 text-sm">
                            <li v-for="link in footerQuickLinks" :key="link.to">
                                <RouterLink
                                    :to="link.to"
                                    class="inline-flex items-center gap-1.5 text-primary-200 transition hover:translate-x-0.5 hover:text-white"
                                >
                                    <ChevronRight class="h-3.5 w-3.5 shrink-0 text-accent-400/80" aria-hidden="true" />
                                    <span>{{ link.label }}</span>
                                </RouterLink>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 3: Academics & Portal -->
                    <div class="lg:col-span-3">
                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-accent-400">
                            {{ t('footer.academicsPortal') }}
                        </h3>
                        <ul class="space-y-2.5 text-sm">
                            <li v-for="link in footerAcademicLinks" :key="link.to">
                                <RouterLink
                                    :to="link.to"
                                    class="inline-flex items-center gap-1.5 text-primary-200 transition hover:translate-x-0.5 hover:text-white"
                                >
                                    <ChevronRight class="h-3.5 w-3.5 shrink-0 text-accent-400/80" aria-hidden="true" />
                                    <span>{{ link.label }}</span>
                                </RouterLink>
                            </li>
                        </ul>
                    </div>

                    <!-- Column 4: Contact Information -->
                    <div class="lg:col-span-3">
                        <h3 class="mb-4 text-xs font-bold uppercase tracking-wider text-accent-400">
                            {{ t('footer.contactUs') }}
                        </h3>
                        <ul class="space-y-3 text-sm text-primary-200">
                            <li class="flex items-start gap-2.5">
                                <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-accent-400" aria-hidden="true" />
                                <span class="leading-relaxed">{{ schoolFullAddress }}</span>
                            </li>
                            <li v-if="schoolPhone" class="flex items-center gap-2.5">
                                <Phone class="h-4 w-4 shrink-0 text-accent-400" aria-hidden="true" />
                                <a :href="`tel:${schoolPhone}`" class="transition hover:text-white">
                                    {{ schoolPhone }}
                                </a>
                            </li>
                            <li v-if="schoolEmail" class="flex items-center gap-2.5">
                                <Mail class="h-4 w-4 shrink-0 text-accent-400" aria-hidden="true" />
                                <a :href="`mailto:${schoolEmail}`" class="break-all transition hover:text-white">
                                    {{ schoolEmail }}
                                </a>
                            </li>
                            <li class="flex items-center gap-2.5">
                                <Clock class="h-4 w-4 shrink-0 text-accent-400" aria-hidden="true" />
                                <span>{{ t('footer.officeHours') }}</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Bottom Legal & Copyright Bar -->
            <div class="border-t border-white/10 bg-black/20">
                <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-4 text-xs text-primary-300 sm:flex-row sm:px-6 lg:px-8">
                    <p>&copy; {{ currentYear }} {{ schoolName }}. {{ t('footer.rightsReserved') }}</p>
                    <div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-1">
                        <RouterLink to="/policy/privacy-policy" class="transition hover:text-white">
                            {{ t('footer.privacyPolicy') }}
                        </RouterLink>
                        <span aria-hidden="true" class="text-primary-600">&bull;</span>
                        <RouterLink to="/policy/terms" class="transition hover:text-white">
                            {{ t('footer.terms') }}
                        </RouterLink>
                        <span aria-hidden="true" class="text-primary-600">&bull;</span>
                        <span>{{ t('app.timezoneLabel') }} | BDT ({{ t('app.currencySymbol') }})</span>
                    </div>
                </div>
            </div>
        </footer>
    </div>
</template>
