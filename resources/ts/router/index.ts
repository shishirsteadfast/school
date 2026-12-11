import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router';
import AcademicSessionsPage from '@/pages/admin/AcademicSessionsPage.vue';
import AdmissionsPage from '@/pages/admin/AdmissionsPage.vue';
import AttendancePage from '@/pages/admin/AttendancePage.vue';
import AuditLogsPage from '@/pages/admin/AuditLogsPage.vue';
import CertificatesPage from '@/pages/admin/CertificatesPage.vue';
import ClassesAndSectionsPage from '@/pages/admin/ClassesAndSectionsPage.vue';
import CmsManagementPage from '@/pages/admin/CmsManagementPage.vue';
import ExamsAndResultsPage from '@/pages/admin/ExamsAndResultsPage.vue';
import FeesConfigPage from '@/pages/admin/FeesConfigPage.vue';
import FinancialReportsPage from '@/pages/admin/FinancialReportsPage.vue';
import HomeworkPage from '@/pages/admin/HomeworkPage.vue';
import InvoicesAndPaymentsPage from '@/pages/admin/InvoicesAndPaymentsPage.vue';
import LibraryPage from '@/pages/admin/LibraryPage.vue';
import PromotionsPage from '@/pages/admin/PromotionsPage.vue';
import ReportsHubPage from '@/pages/admin/ReportsHubPage.vue';
import RolesPage from '@/pages/admin/RolesPage.vue';
import RoutinesAndCalendarPage from '@/pages/admin/RoutinesAndCalendarPage.vue';
import SettingsPage from '@/pages/admin/SettingsPage.vue';
import StudentDetailsPage from '@/pages/admin/StudentDetailsPage.vue';
import StudentFormPage from '@/pages/admin/StudentFormPage.vue';
import StudentsPage from '@/pages/admin/StudentsPage.vue';
import SubjectsAndTeachersPage from '@/pages/admin/SubjectsAndTeachersPage.vue';
import UsersPage from '@/pages/admin/UsersPage.vue';
import ChangePasswordPage from '@/pages/auth/ChangePasswordPage.vue';
import LoginPage from '@/pages/auth/LoginPage.vue';
import ResetPasswordPage from '@/pages/auth/ResetPasswordPage.vue';
import ForbiddenPage from '@/pages/errors/ForbiddenPage.vue';
import NotFoundPage from '@/pages/errors/NotFoundPage.vue';
import ServerErrorPage from '@/pages/errors/ServerErrorPage.vue';
import DashboardPage from '@/pages/portal/DashboardPage.vue';
import ParentPortalPage from '@/pages/portal/ParentPortalPage.vue';
import StudentPortalPage from '@/pages/portal/StudentPortalPage.vue';
import TeacherPortalPage from '@/pages/portal/TeacherPortalPage.vue';
import AboutPage from '@/pages/public/AboutPage.vue';
import AcademicsPage from '@/pages/public/AcademicsPage.vue';
import AdmissionApplyPage from '@/pages/public/AdmissionApplyPage.vue';
import ContactPage from '@/pages/public/ContactPage.vue';
import DownloadsPage from '@/pages/public/DownloadsPage.vue';
import EventsPage from '@/pages/public/EventsPage.vue';
import GalleryPage from '@/pages/public/GalleryPage.vue';
import HomePage from '@/pages/public/HomePage.vue';
import NoticesPage from '@/pages/public/NoticesPage.vue';
import PolicyPage from '@/pages/public/PolicyPage.vue';
import PublicResultSearchPage from '@/pages/public/PublicResultSearchPage.vue';
import PublicRoutinePage from '@/pages/public/PublicRoutinePage.vue';
import TeachersDirectoryPage from '@/pages/public/TeachersDirectoryPage.vue';
import { useAuthStore } from '@/stores/auth';

const routes: RouteRecordRaw[] = [
    { path: '/', name: 'home', component: HomePage },
    { path: '/about', name: 'public.about', component: AboutPage },
    { path: '/teachers', name: 'public.teachers', component: TeachersDirectoryPage },
    { path: '/academics', name: 'public.academics', component: AcademicsPage },
    { path: '/notices', name: 'public.notices', component: NoticesPage },
    { path: '/gallery', name: 'public.gallery', component: GalleryPage },
    { path: '/routines', name: 'public.routines', component: PublicRoutinePage },
    { path: '/results', name: 'public.results', component: PublicResultSearchPage },
    { path: '/downloads', name: 'public.downloads', component: DownloadsPage },
    { path: '/events', name: 'public.events', component: EventsPage },
    { path: '/contact', name: 'public.contact', component: ContactPage },
    { path: '/policy/:slug', name: 'public.policy', component: PolicyPage },
    { path: '/admission/apply', name: 'public.admission.apply', component: AdmissionApplyPage },
    { path: '/login', name: 'login', component: LoginPage, meta: { guestOnly: true } },
    { path: '/reset-password', name: 'reset-password', component: ResetPasswordPage, meta: { guestOnly: true } },
    { path: '/portal', name: 'portal', component: DashboardPage, meta: { requiresAuth: true } },
    { path: '/portal/teacher', name: 'portal.teacher', component: TeacherPortalPage, meta: { requiresAuth: true } },
    { path: '/portal/student', name: 'portal.student', component: StudentPortalPage, meta: { requiresAuth: true } },
    { path: '/portal/parent', name: 'portal.parent', component: ParentPortalPage, meta: { requiresAuth: true } },
    { path: '/portal/change-password', name: 'change-password', component: ChangePasswordPage, meta: { requiresAuth: true } },
    { path: '/admin/admissions', name: 'admin.admissions', component: AdmissionsPage, meta: { requiresAuth: true, permission: 'admissions.view' } },
    { path: '/admin/students', name: 'admin.students', component: StudentsPage, meta: { requiresAuth: true, permission: 'students.view' } },
    { path: '/admin/students/create', name: 'admin.students.create', component: StudentFormPage, meta: { requiresAuth: true, permission: 'students.create' } },
    { path: '/admin/students/:id', name: 'admin.students.show', component: StudentDetailsPage, meta: { requiresAuth: true, permission: 'students.view' } },
    { path: '/admin/students/:id/edit', name: 'admin.students.edit', component: StudentFormPage, meta: { requiresAuth: true, permission: 'students.update' } },
    { path: '/admin/fees-config', name: 'admin.fees-config', component: FeesConfigPage, meta: { requiresAuth: true, permission: 'fees.view' } },
    { path: '/admin/invoices-payments', name: 'admin.invoices-payments', component: InvoicesAndPaymentsPage, meta: { requiresAuth: true, permission: 'invoices.view' } },
    { path: '/admin/finance-reports', name: 'admin.finance-reports', component: FinancialReportsPage, meta: { requiresAuth: true, permission: 'reports.view' } },
    { path: '/admin/attendance', name: 'admin.attendance', component: AttendancePage, meta: { requiresAuth: true, permission: 'attendance.view' } },
    { path: '/admin/routines', name: 'admin.routines', component: RoutinesAndCalendarPage, meta: { requiresAuth: true, permission: 'routines.view' } },
    { path: '/admin/exams', name: 'admin.exams', component: ExamsAndResultsPage, meta: { requiresAuth: true, permission: 'marks.enter' } },
    { path: '/admin/promotions', name: 'admin.promotions', component: PromotionsPage, meta: { requiresAuth: true, permissions: ['promotion.configure', 'promotion.execute'] } },
    { path: '/admin/homework', name: 'admin.homework', component: HomeworkPage, meta: { requiresAuth: true, permission: 'homework.view' } },
    { path: '/admin/library', name: 'admin.library', component: LibraryPage, meta: { requiresAuth: true, permission: 'library.view' } },
    { path: '/admin/certificates', name: 'admin.certificates', component: CertificatesPage, meta: { requiresAuth: true, permission: 'certificates.view' } },
    { path: '/admin/reports', name: 'admin.reports', component: ReportsHubPage, meta: { requiresAuth: true, permission: 'reports.view' } },
    { path: '/admin/cms', name: 'admin.cms', component: CmsManagementPage, meta: { requiresAuth: true, permissions: ['notices.manage', 'gallery.manage', 'downloads.manage', 'pages.manage'] } },
    { path: '/admin/users', name: 'admin.users', component: UsersPage, meta: { requiresAuth: true, permission: 'users.view' } },
    { path: '/admin/roles', name: 'admin.roles', component: RolesPage, meta: { requiresAuth: true, permission: 'roles.view' } },
    { path: '/admin/sessions', name: 'admin.sessions', component: AcademicSessionsPage, meta: { requiresAuth: true, permission: 'sessions.view' } },
    { path: '/admin/classes', name: 'admin.classes', component: ClassesAndSectionsPage, meta: { requiresAuth: true, permission: 'classes.view' } },
    { path: '/admin/subjects-teachers', name: 'admin.subjects-teachers', component: SubjectsAndTeachersPage, meta: { requiresAuth: true, permission: 'subjects.view' } },
    { path: '/admin/settings', name: 'admin.settings', component: SettingsPage, meta: { requiresAuth: true, permission: 'settings.manage' } },
    { path: '/admin/audit-logs', name: 'admin.audit-logs', component: AuditLogsPage, meta: { requiresAuth: true, permission: 'audit_logs.view' } },
    { path: '/403', name: 'forbidden', component: ForbiddenPage },
    { path: '/500', name: 'server-error', component: ServerErrorPage },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundPage },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior() {
        return { top: 0 };
    },
});

router.beforeEach(async (to) => {
    const auth = useAuthStore();
    if (!auth.initialized) {
        await auth.fetchMe();
    }

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (auth.isAuthenticated && auth.user?.must_change_password && to.name !== 'change-password') {
        return { name: 'change-password' };
    }

    if (to.meta.guestOnly && auth.isAuthenticated) {
        return { name: 'portal' };
    }

    if (typeof to.meta.permission === 'string' && !auth.can(to.meta.permission)) {
        return { name: 'forbidden' };
    }

    if (Array.isArray(to.meta.permissions) && !auth.canAny(to.meta.permissions as string[])) {
        return { name: 'forbidden' };
    }

    return true;
});

export default router;
