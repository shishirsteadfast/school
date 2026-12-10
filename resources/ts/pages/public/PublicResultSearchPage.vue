<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Printer, Search } from '@lucide/vue';
import AppBadge from '@/components/ui/AppBadge.vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface PublicExam {
    id: number;
    name: string;
    name_bn?: string | null;
}

interface SearchResult {
    exam: { id: number; name: string; name_bn?: string | null; session: string; class: string };
    student: { student_id_code: string; name: string; name_bn?: string | null; exam_roll?: string | null };
    summary: {
        total_marks_obtained: string;
        total_full_marks: string;
        percentage: string;
        gpa: string;
        letter_grade: string;
        result_status: string;
        merit_position: number | null;
    };
    subjects: Array<{
        subject: string;
        is_optional: boolean;
        is_absent: boolean;
        marks_obtained: string;
        full_marks: string;
        letter_grade: string;
        grade_point: string;
        is_passed: boolean;
    }>;
}

const { t, locale } = useI18n();
const toast = useToastStore();

const exams = ref<PublicExam[]>([]);
const result = ref<SearchResult | null>(null);
const loading = ref(false);

const form = reactive({
    exam_id: '',
    lookup_value: '',
});

function triggerPrint(): void {
    window.print();
}

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<PublicExam[]>>('/public/results/exams');
        exams.value = res.data.data;
        if (exams.value.length > 0) {
            form.exam_id = String(exams.value[0].id);
        }
    } catch {
        // Ignore empty published exams on boot
    }
});

async function searchResult(): Promise<void> {
    if (!form.exam_id || !form.lookup_value.trim()) return;
    loading.value = true;
    result.value = null;
    try {
        const res = await http.post<ApiSuccessResponse<SearchResult>>('/public/results/search', {
            exam_id: Number(form.exam_id),
            lookup_value: form.lookup_value.trim(),
        });
        result.value = res.data.data;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.noData')));
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-4xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">{{ t('nav.results') }}</h1>
                <p class="mt-1 text-sm text-slate-600">
                    {{ locale === 'bn' ? 'প্রকাশিত পরীক্ষার ফলাফল দেখতে পরীক্ষা নির্বাচন করে স্টুডেন্ট আইডি বা পরীক্ষার রোল দিন।' : 'Select a published exam and enter your Student ID or Exam Roll number.' }}
                </p>
            </div>

            <form class="grid gap-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs md:grid-cols-3" @submit.prevent="searchResult">
                <AppSelect
                    v-model="form.exam_id"
                    :label="locale === 'bn' ? 'পরীক্ষা' : 'Published Exam'"
                    required
                    :options="exams.map((e) => ({ value: e.id, label: locale === 'bn' && e.name_bn ? e.name_bn : e.name }))"
                />
                <AppInput
                    v-model="form.lookup_value"
                    :label="locale === 'bn' ? 'আইডি / রোল নম্বর' : 'Student ID / Roll'"
                    placeholder="STU-2026-0001"
                    required
                />
                <div class="flex items-end">
                    <AppButton type="submit" :loading="loading" class="w-full justify-center">
                        <Search class="h-4 w-4" />
                        {{ locale === 'bn' ? 'ফলাফল দেখুন' : 'Search Result' }}
                    </AppButton>
                </div>
            </form>

            <div v-if="result" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-xl font-bold text-slate-900">
                            {{ locale === 'bn' && result.student.name_bn ? result.student.name_bn : result.student.name }}
                        </h2>
                        <p class="text-sm text-slate-600">
                            ID: {{ result.student.student_id_code }} | {{ result.exam.class }} ({{ result.exam.session }})
                        </p>
                        <p class="text-xs text-slate-500">{{ locale === 'bn' && result.exam.name_bn ? result.exam.name_bn : result.exam.name }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <AppBadge :tone="result.summary.result_status === 'passed' ? 'success' : 'danger'">
                            {{ result.summary.result_status.toUpperCase() }} ({{ result.summary.letter_grade }} / GPA {{ result.summary.gpa }})
                        </AppBadge>
                        <AppButton variant="outline" size="sm" @click="triggerPrint">
                            <Printer class="h-4 w-4" />
                        </AppButton>
                    </div>
                </div>

                <div class="grid gap-3 text-sm sm:grid-cols-4">
                    <div class="rounded-lg bg-slate-50 p-3">
                        <span class="text-xs text-slate-500">{{ locale === 'bn' ? 'মোট নম্বর' : 'Total Marks' }}</span>
                        <p class="font-bold text-slate-900">{{ result.summary.total_marks_obtained }} / {{ result.summary.total_full_marks }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <span class="text-xs text-slate-500">{{ locale === 'bn' ? 'শতকরা' : 'Percentage' }}</span>
                        <p class="font-bold text-slate-900">{{ result.summary.percentage }}%</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <span class="text-xs text-slate-500">GPA / Grade</span>
                        <p class="font-bold text-primary-700">{{ result.summary.gpa }} ({{ result.summary.letter_grade }})</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <span class="text-xs text-slate-500">{{ locale === 'bn' ? 'মেধাক্রম' : 'Merit Position' }}</span>
                        <p class="font-bold text-slate-900">{{ result.summary.merit_position ?? '-' }}</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold text-slate-600 uppercase">
                            <tr>
                                <th class="px-4 py-2.5">{{ locale === 'bn' ? 'বিষয়' : 'Subject' }}</th>
                                <th class="px-4 py-2.5">{{ locale === 'bn' ? 'প্রাপ্ত / পূর্ণ নম্বর' : 'Marks' }}</th>
                                <th class="px-4 py-2.5">Grade (GP)</th>
                                <th class="px-4 py-2.5">{{ t('common.status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr v-for="(sub, i) in result.subjects" :key="i">
                                <td class="px-4 py-2.5 font-medium text-slate-900">
                                    {{ sub.subject }}
                                    <span v-if="sub.is_optional" class="text-xs text-slate-500">(Opt)</span>
                                </td>
                                <td class="px-4 py-2.5">{{ sub.is_absent ? 'Absent' : `${sub.marks_obtained} / ${sub.full_marks}` }}</td>
                                <td class="px-4 py-2.5">{{ sub.letter_grade }} ({{ sub.grade_point }})</td>
                                <td class="px-4 py-2.5">
                                    <AppBadge :tone="sub.is_passed ? 'success' : 'danger'">
                                        {{ sub.is_passed ? 'PASS' : 'FAIL' }}
                                    </AppBadge>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
