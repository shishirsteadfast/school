<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { BookMarked, Plus, RotateCcw } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppModal from '@/components/ui/AppModal.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface BookItem {
    id: number;
    title: string;
    title_bn?: string | null;
    author: string;
    isbn_or_code: string;
    category: string;
    shelf_location?: string | null;
    total_copies: number;
    available_copies: number;
}

interface IssueItem {
    id: number;
    borrower_type: string;
    issue_date: string;
    due_date: string;
    return_date?: string | null;
    fine_amount: string;
    status: string;
    book?: { title: string; isbn_or_code: string };
    student?: { student_id_code: string; name: string } | null;
    user?: { name: string } | null;
}

const { t, locale, formatBdt } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();

const books = ref<BookItem[]>([]);
const issues = ref<IssueItem[]>([]);
const bookModal = ref(false);
const issueModal = ref(false);

const bookForm = reactive({ title: '', title_bn: '', author: '', isbn_or_code: '', category: 'General', shelf_location: '', total_copies: '5' });
const issueForm = reactive({
    book_id: '',
    borrower_type: 'student',
    borrower_student_id: '',
    borrower_user_id: '',
    issue_date: new Date().toISOString().slice(0, 10),
    due_date: new Date(Date.now() + 86400000 * 7).toISOString().slice(0, 10),
});

async function load(): Promise<void> {
    try {
        const [bRes, iRes] = await Promise.all([
            http.get<ApiSuccessResponse<{ data: BookItem[] }>>('/library/books'),
            http.get<ApiSuccessResponse<{ data: IssueItem[] }>>('/library/issues'),
        ]);
        books.value = bRes.data.data.data ?? [];
        issues.value = iRes.data.data.data ?? [];
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function addBook(): Promise<void> {
    try {
        await http.post('/library/books', {
            ...bookForm,
            total_copies: Number(bookForm.total_copies),
        });
        toast.success(t('common.savedSuccess'));
        bookModal.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function submitIssue(): Promise<void> {
    try {
        await http.post('/library/issues', {
            book_id: Number(issueForm.book_id),
            borrower_type: issueForm.borrower_type,
            borrower_student_id: issueForm.borrower_type === 'student' ? Number(issueForm.borrower_student_id) : null,
            borrower_user_id: issueForm.borrower_type === 'staff' ? Number(issueForm.borrower_user_id) : null,
            issue_date: issueForm.issue_date,
            due_date: issueForm.due_date,
        });
        toast.success(t('common.savedSuccess'));
        issueModal.value = false;
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

async function returnBook(id: number): Promise<void> {
    try {
        await http.post(`/library/issues/${id}/return`, { return_date: new Date().toISOString().slice(0, 10) });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold text-slate-900">{{ t('nav.library') }}</h1>
                <div v-if="auth.can('library.manage')" class="flex gap-2">
                    <AppButton variant="outline" @click="bookModal = true"><Plus class="h-4 w-4" /> Add Book</AppButton>
                    <AppButton @click="issueModal = true"><BookMarked class="h-4 w-4" /> Issue Book</AppButton>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-3 text-base font-semibold">Catalog</div>
                <div class="divide-y divide-slate-100 text-sm">
                    <div v-for="b in books" :key="b.id" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
                        <div>
                            <p class="font-semibold text-slate-900">{{ locale === 'bn' && b.title_bn ? b.title_bn : b.title }}</p>
                            <p class="text-xs text-slate-500">{{ b.isbn_or_code }} &bull; {{ b.author }} &bull; {{ b.category }}</p>
                        </div>
                        <AppBadge :tone="b.available_copies > 0 ? 'success' : 'danger'">
                            {{ b.available_copies }} / {{ b.total_copies }} available
                        </AppBadge>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-5 py-3 text-base font-semibold">Issue / Return Ledger</div>
                <div class="divide-y divide-slate-100 text-sm">
                    <div v-for="iss in issues" :key="iss.id" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                        <div>
                            <p class="font-medium text-slate-900">{{ iss.book?.title }} ({{ iss.book?.isbn_or_code }})</p>
                            <p class="text-xs text-slate-500">
                                {{ iss.student ? `${iss.student.name} (${iss.student.student_id_code})` : iss.user?.name }} &bull; Due: {{ iss.due_date }}
                                <span v-if="Number(iss.fine_amount) > 0"> &bull; Fine: {{ formatBdt(iss.fine_amount) }}</span>
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <AppBadge :tone="iss.status === 'returned' ? 'success' : 'warning'">{{ iss.status }}</AppBadge>
                            <AppButton v-if="auth.can('library.manage') && iss.status === 'issued'" size="sm" variant="outline" @click="returnBook(iss.id)">
                                <RotateCcw class="h-3.5 w-3.5" /> Return
                            </AppButton>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <AppModal :open="bookModal" title="Add Library Book" @close="bookModal = false">
            <form class="space-y-3" @submit.prevent="addBook">
                <AppInput v-model="bookForm.title" :label="t('common.nameEn')" required />
                <AppInput v-model="bookForm.title_bn" :label="t('common.nameBn')" />
                <AppInput v-model="bookForm.author" label="Author" required />
                <AppInput v-model="bookForm.isbn_or_code" label="ISBN / Catalog Code" required />
                <AppInput v-model="bookForm.total_copies" type="number" label="Total Copies" required />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="bookModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>

        <AppModal :open="issueModal" title="Issue Book" @close="issueModal = false">
            <form class="space-y-3" @submit.prevent="submitIssue">
                <AppSelect v-model="issueForm.book_id" label="Book" required :options="books.map((b) => ({ value: b.id, label: `${b.title} (${b.available_copies})` }))" />
                <AppSelect v-model="issueForm.borrower_type" label="Borrower Type" :options="[{ value: 'student', label: 'Student' }, { value: 'staff', label: 'Staff User' }]" />
                <AppInput v-if="issueForm.borrower_type === 'student'" v-model="issueForm.borrower_student_id" type="number" label="Student ID (Numeric PK)" required />
                <AppInput v-else v-model="issueForm.borrower_user_id" type="number" label="Staff User ID (Numeric PK)" required />
                <AppInput v-model="issueForm.issue_date" type="date" label="Issue Date" required />
                <AppInput v-model="issueForm.due_date" type="date" label="Due Date" required />
                <div class="flex justify-end gap-2"><AppButton variant="outline" type="button" @click="issueModal = false">{{ t('common.cancel') }}</AppButton><AppButton type="submit">{{ t('common.save') }}</AppButton></div>
            </form>
        </AppModal>
    </PortalLayout>
</template>
