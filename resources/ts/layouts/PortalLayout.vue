<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue';
import {
    ArrowUpCircle,
    Award,
    Banknote,
    BarChart3,
    BookMarked,
    BookOpen,
    BookOpenCheck,
    CalendarDays,
    CalendarRange,
    ChevronDown,
    ClipboardCheck,
    FileClock,
    FileSpreadsheet,
    Globe,
    GraduationCap,
    KeyRound,
    LayoutDashboard,
    Layers,
    LogOut,
    Menu,
    Receipt,
    Settings,
    ShieldCheck,
    UserCheck,
    UserPlus,
    Users,
    X,
} from '@lucide/vue';
import { useRoute, useRouter } from 'vue-router';
import LocaleSwitcher from '@/components/ui/LocaleSwitcher.vue';
import { useI18n } from '@/composables/useI18n';
import http from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import type { ApiSuccessResponse } from '@/types/api';

const { t, locale } = useI18n();
const auth = useAuthStore();
const route = useRoute();
const router = useRouter();
const sidebarOpen = ref(false);
const logoUrl = ref('/images/school-logo.jpg');
const schoolNameBn = ref('');
const schoolNameEn = ref('');

interface NavItem {
    to: string;
    label: string;
    permission?: string;
    permissions?: string[];
    role?: string;
    icon: unknown;
}

interface NavGroup {
    id: string;
    label: string;
    icon: unknown;
    children: NavItem[];
}

function canViewItem(item: NavItem): boolean {
    return (
        (!item.permission || auth.can(item.permission)) &&
        (!item.permissions || auth.canAny(item.permissions)) &&
        (!item.role || auth.hasRole(item.role))
    );
}

const topItems = computed<NavItem[]>(() =>
    [
        { to: '/portal', label: t('nav.dashboard'), icon: LayoutDashboard },
        { to: '/portal/teacher', label: t('nav.teacherPortal'), role: 'Teacher', icon: BookOpen },
        { to: '/portal/student', label: t('nav.studentPortal'), role: 'Student', icon: GraduationCap },
        { to: '/portal/parent', label: t('nav.parentPortal'), role: 'Parent / Guardian', icon: Users },
    ].filter(canViewItem),
);

const menuGroups = computed<NavGroup[]>(() => {
    const groups: NavGroup[] = [
        {
            id: 'admissions-students',
            label: t('nav.menuAdmissionsStudents'),
            icon: UserCheck,
            children: [
                { to: '/admin/admissions', label: t('nav.admissions'), permission: 'admissions.view', icon: UserPlus },
                { to: '/admin/students', label: t('nav.students'), permission: 'students.view', icon: UserCheck },
                { to: '/admin/promotions', label: t('nav.promotions'), permissions: ['promotion.configure', 'promotion.execute'], icon: ArrowUpCircle },
            ],
        },
        {
            id: 'academics',
            label: t('nav.menuAcademics'),
            icon: Layers,
            children: [
                { to: '/admin/sessions', label: t('nav.sessions'), permission: 'sessions.view', icon: CalendarRange },
                { to: '/admin/classes', label: t('nav.classesSections'), permission: 'classes.view', icon: Layers },
                { to: '/admin/subjects-teachers', label: t('nav.subjectsTeachers'), permission: 'subjects.view', icon: BookOpen },
                { to: '/admin/routines', label: t('nav.routinesCalendar'), permission: 'routines.view', icon: CalendarDays },
            ],
        },
        {
            id: 'classroom-exams',
            label: t('nav.menuExamsClassroom'),
            icon: FileSpreadsheet,
            children: [
                { to: '/admin/attendance', label: t('nav.attendance'), permission: 'attendance.view', icon: ClipboardCheck },
                { to: '/admin/homework', label: t('nav.homework'), permission: 'homework.view', icon: BookOpenCheck },
                { to: '/admin/exams', label: t('nav.examsResults'), permission: 'marks.enter', icon: FileSpreadsheet },
            ],
        },
        {
            id: 'accounts-fees',
            label: t('nav.menuAccountsFees'),
            icon: Banknote,
            children: [
                { to: '/admin/fees-config', label: t('nav.feesConfig'), permission: 'fees.view', icon: Banknote },
                { to: '/admin/invoices-payments', label: t('nav.invoicesPayments'), permission: 'invoices.view', icon: Receipt },
                { to: '/admin/finance-reports', label: t('nav.financeReports'), permission: 'reports.view', icon: BarChart3 },
            ],
        },
        {
            id: 'campus-services',
            label: t('nav.menuCampusServices'),
            icon: BookMarked,
            children: [
                { to: '/admin/library', label: t('nav.library'), permission: 'library.view', icon: BookMarked },
                { to: '/admin/certificates', label: t('nav.certificates'), permission: 'certificates.view', icon: Award },
                { to: '/admin/reports', label: t('nav.reportsHub'), permission: 'reports.view', icon: BarChart3 },
            ],
        },
        {
            id: 'website-settings',
            label: t('nav.menuWebsiteSettings'),
            icon: Globe,
            children: [
                { to: '/admin/cms', label: t('nav.cms'), permissions: ['notices.manage', 'gallery.manage', 'downloads.manage', 'pages.manage'], icon: Globe },
                { to: '/admin/settings', label: t('nav.settings'), permission: 'settings.manage', icon: Settings },
            ],
        },
        {
            id: 'security-access',
            label: t('nav.menuSecurityAccess'),
            icon: ShieldCheck,
            children: [
                { to: '/admin/users', label: t('nav.users'), permission: 'users.view', icon: Users },
                { to: '/admin/roles', label: t('nav.roles'), permission: 'roles.view', icon: ShieldCheck },
                { to: '/admin/audit-logs', label: t('nav.auditLogs'), permission: 'audit_logs.view', icon: FileClock },
            ],
        },
    ];

    return groups
        .map((group) => ({
            ...group,
            children: group.children.filter(canViewItem),
        }))
        .filter((group) => group.children.length > 0);
});

const openGroups = reactive<Record<string, boolean>>({});

function isGroupActive(group: NavGroup): boolean {
    return group.children.some((item) => route.path === item.to || route.path.startsWith(`${item.to}/`));
}

function syncActiveGroup(currentPath: string): void {
    for (const group of menuGroups.value) {
        if (group.children.some((item) => currentPath === item.to || currentPath.startsWith(`${item.to}/`))) {
            openGroups[group.id] = true;
        }
    }
}

function toggleGroup(groupId: string): void {
    openGroups[groupId] = !openGroups[groupId];
}

const brandLabel = computed(() => {
    if (locale.value === 'bn') return schoolNameBn.value || t('app.shortName');
    return schoolNameEn.value || t('app.shortName');
});

watch(
    () => route.path,
    (newPath) => {
        syncActiveGroup(newPath);
    },
    { immediate: true },
);

onMounted(async () => {
    syncActiveGroup(route.path);
    try {
        const res = await http.get<ApiSuccessResponse<Record<string, unknown>>>('/public/settings');
        const s = res.data.data;
        if (typeof s['school.logo_url'] === 'string' && s['school.logo_url']) {
            logoUrl.value = s['school.logo_url'];
        }
        if (typeof s['school.name_bn'] === 'string') schoolNameBn.value = s['school.name_bn'];
        if (typeof s['school.name_en'] === 'string') schoolNameEn.value = s['school.name_en'];
    } catch {
        // Keep localized fallback branding if public settings fail silently
    }
});

async function handleLogout(): Promise<void> {
    await auth.logout();
    await router.push('/login');
}
</script>

<template>
    <div class="flex min-h-screen bg-slate-50 text-slate-900">
        <aside
            class="no-print fixed inset-y-0 left-0 z-40 flex w-68 flex-col border-r border-primary-900 bg-primary-950 text-white transition-transform lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
        >
            <div class="flex h-16 items-center justify-between border-b border-primary-900 px-4">
                <RouterLink to="/portal" class="flex min-w-0 items-center gap-2.5">
                    <img
                        :src="logoUrl"
                        :alt="brandLabel"
                        class="h-9 w-9 shrink-0 rounded-full bg-white object-cover ring-2 ring-accent-400/80"
                    />
                    <span class="truncate text-sm font-bold tracking-tight text-white">{{ brandLabel }}</span>
                </RouterLink>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-primary-200 hover:bg-primary-900 lg:hidden"
                    aria-label="Close sidebar"
                    @click="sidebarOpen = false"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <nav class="flex-1 space-y-1.5 overflow-y-auto p-3 text-sm" aria-label="Portal Navigation">
                <RouterLink
                    v-for="item in topItems"
                    :key="item.to"
                    :to="item.to"
                    class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-primary-100 transition hover:bg-primary-900"
                    active-class="bg-primary-800 text-white shadow-2xs ring-1 ring-accent-400/30"
                    @click="sidebarOpen = false"
                >
                    <component :is="item.icon" class="h-4 w-4 shrink-0 text-accent-400" aria-hidden="true" />
                    <span class="truncate">{{ item.label }}</span>
                </RouterLink>

                <div v-if="menuGroups.length" class="pt-2 space-y-1">
                    <div v-for="group in menuGroups" :key="group.id" class="rounded-xl transition-colors" :class="isGroupActive(group) ? 'bg-primary-900/40' : ''">
                        <button
                            type="button"
                            class="flex w-full items-center justify-between rounded-lg px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide transition hover:bg-primary-900"
                            :class="isGroupActive(group) ? 'text-accent-400' : 'text-primary-200'"
                            :aria-expanded="Boolean(openGroups[group.id])"
                            @click="toggleGroup(group.id)"
                        >
                            <span class="flex min-w-0 items-center gap-2.5">
                                <component :is="group.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                <span class="truncate">{{ group.label }}</span>
                            </span>
                            <ChevronDown
                                class="h-4 w-4 shrink-0 transition-transform duration-150"
                                :class="openGroups[group.id] ? 'rotate-180' : ''"
                                aria-hidden="true"
                            />
                        </button>

                        <div v-show="openGroups[group.id]" class="mt-0.5 mb-1.5 ml-3 space-y-0.5 border-l border-primary-800 pl-2.5">
                            <RouterLink
                                v-for="sub in group.children"
                                :key="sub.to"
                                :to="sub.to"
                                class="flex items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium text-primary-100/90 transition hover:bg-primary-900 hover:text-white"
                                active-class="bg-secondary-700 text-white font-semibold shadow-2xs"
                                @click="sidebarOpen = false"
                            >
                                <component :is="sub.icon" class="h-3.5 w-3.5 shrink-0 text-primary-300" aria-hidden="true" />
                                <span class="truncate">{{ sub.label }}</span>
                            </RouterLink>
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <RouterLink
                        to="/portal/change-password"
                        class="flex items-center gap-3 rounded-lg px-3 py-2 font-medium text-primary-100 transition hover:bg-primary-900"
                        active-class="bg-primary-800 text-white shadow-2xs"
                        @click="sidebarOpen = false"
                    >
                        <KeyRound class="h-4 w-4 shrink-0 text-primary-300" aria-hidden="true" />
                        <span>{{ t('nav.changePassword') }}</span>
                    </RouterLink>
                </div>
            </nav>

            <div class="border-t border-primary-900 p-3">
                <button
                    type="button"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-primary-200 transition hover:bg-primary-900 hover:text-white"
                    @click="handleLogout"
                >
                    <LogOut class="h-4 w-4" aria-hidden="true" />
                    <span>{{ t('nav.logout') }}</span>
                </button>
            </div>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="no-print sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 text-slate-700 lg:hidden"
                        aria-label="Open sidebar"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>
                    <h1 class="text-base font-bold text-slate-900">
                        <slot name="title">{{ t('nav.dashboard') }}</slot>
                    </h1>
                </div>

                <div class="flex items-center gap-3">
                    <LocaleSwitcher />
                    <div v-if="auth.user" class="hidden text-right sm:block">
                        <p class="text-xs font-semibold text-slate-800">{{ auth.user.name_bn || auth.user.name }}</p>
                        <p class="text-[11px] text-slate-500">{{ auth.user.roles.join(', ') }}</p>
                    </div>
                </div>
            </header>

            <div
                v-if="auth.user?.must_change_password"
                class="no-print border-b border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-medium text-amber-900 sm:px-6"
            >
                {{ t('auth.mustChangeNotice') }}
                <RouterLink to="/portal/change-password" class="ml-2 font-bold underline">
                    {{ t('nav.changePassword') }}
                </RouterLink>
            </div>

            <main class="flex-1 p-4 sm:p-6">
                <slot />
            </main>
        </div>
    </div>
</template>
