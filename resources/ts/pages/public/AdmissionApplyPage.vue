<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue';
import { CheckCircle2, Printer, Upload } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

interface FormFieldRule {
    enabled: boolean;
    required: boolean;
}

interface AdmissionConfig {
    enabled: boolean;
    current_session: { id: number; name: string; name_bn?: string | null } | null;
    classes: Array<{ id: number; name: string; name_bn?: string | null }>;
    form_fields: Record<string, FormFieldRule>;
}

const { t } = useI18n();
const toast = useToastStore();

const config = ref<AdmissionConfig | null>(null);
const settings = ref<Record<string, unknown>>({});
const loadingConfig = ref(true);
const submitting = ref(false);
const errors = ref<Record<string, string[]>>({});
const submittedApplicationNo = ref<string | null>(null);

const photoFile = ref<File | null>(null);
const photoPreviewUrl = ref<string | null>(null);
const docFiles = ref<File[]>([]);

// Matches the exact paper admission form fields (ভর্তি ফরম)
const form = reactive({
    requested_class_id: '',
    student_name_bn: '',
    student_name: '',
    birth_registration_no: '',
    gender: 'male',
    date_of_birth: '',
    student_phone: '',

    father_name_bn: '',
    father_name: '',
    father_occupation: '',
    father_nid: '',
    father_phone: '',
    father_alt_phone: '',
    father_village: '',
    father_post_office: '',
    father_upazila: '',
    father_district: '',

    mother_name_bn: '',
    mother_name: '',
    mother_occupation: '',
    mother_nid: '',
    mother_phone: '',
    mother_alt_phone: '',
    mother_village: '',
    mother_post_office: '',
    mother_upazila: '',
    mother_district: '',

    primary_guardian: 'father' as 'father' | 'mother' | 'other',
    guardian_name: '',
    guardian_name_bn: '',
    guardian_relationship: 'father',
    guardian_phone: '',
    guardian_email: '',
    address: '',

    previous_school: '',
    previous_result: '',
    tc_number_date: '',

    student_signature: '',
    guardian_signature: '',
    declaration_accepted: false,
});

function fieldEnabled(key: string): boolean {
    return config.value?.form_fields[key]?.enabled ?? true;
}

function fieldRequired(key: string): boolean {
    return config.value?.form_fields[key]?.required ?? false;
}

const logoUrl = computed(() => {
    const val = settings.value['school.logo_url'];
    return typeof val === 'string' && val ? val : '/images/school-logo.jpg';
});

const selectedClassLabel = computed(() => {
    const cls = config.value?.classes.find((c) => String(c.id) === form.requested_class_id);
    return cls ? cls.name_bn || cls.name : '..................';
});

const computedAddress = computed(() => {
    if (form.address.trim()) return form.address.trim();
    const village = form.father_village || form.mother_village;
    const po = form.father_post_office || form.mother_post_office;
    const upazila = form.father_upazila || form.mother_upazila;
    const district = form.father_district || form.mother_district;
    return [
        village ? `গ্রাম: ${village}` : '',
        po ? `ডাকঘর: ${po}` : '',
        upazila ? `উপজেলা: ${upazila}` : '',
        district ? `জেলা: ${district}` : '',
    ]
        .filter(Boolean)
        .join(', ');
});

const derivedGuardianName = computed(() => {
    if (form.primary_guardian === 'father') return form.father_name || form.father_name_bn || form.guardian_name;
    if (form.primary_guardian === 'mother') return form.mother_name || form.mother_name_bn || form.guardian_name;
    return form.guardian_name;
});

const derivedGuardianNameBn = computed(() => {
    if (form.primary_guardian === 'father') return form.father_name_bn || form.guardian_name_bn;
    if (form.primary_guardian === 'mother') return form.mother_name_bn || form.guardian_name_bn;
    return form.guardian_name_bn;
});

const derivedGuardianPhone = computed(() => {
    if (form.primary_guardian === 'father') return form.father_phone || form.mother_phone || form.guardian_phone;
    if (form.primary_guardian === 'mother') return form.mother_phone || form.father_phone || form.guardian_phone;
    return form.guardian_phone;
});

function handlePhoto(e: Event): void {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    photoFile.value = file;
    photoPreviewUrl.value = file ? URL.createObjectURL(file) : null;
}

function handleDocuments(e: Event): void {
    const files = (e.target as HTMLInputElement).files;
    docFiles.value = files ? Array.from(files) : [];
}

function printReplica(): void {
    window.print();
}

onMounted(async () => {
    try {
        const [cfgRes, setRes] = await Promise.all([
            http.get<ApiSuccessResponse<AdmissionConfig>>('/public/admissions/config'),
            http.get<ApiSuccessResponse<Record<string, unknown>>>('/public/settings'),
        ]);
        config.value = cfgRes.data.data;
        settings.value = setRes.data.data;
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loadingConfig.value = false;
    }
});

async function submit(): Promise<void> {
    submitting.value = true;
    errors.value = {};
    try {
        const fd = new FormData();
        if (config.value?.current_session?.id) fd.append('academic_session_id', String(config.value.current_session.id));
        fd.append('requested_class_id', form.requested_class_id);
        fd.append('student_name', (form.student_name || form.student_name_bn).toUpperCase());
        if (form.student_name_bn) fd.append('student_name_bn', form.student_name_bn);
        if (form.date_of_birth) fd.append('date_of_birth', form.date_of_birth);
        if (form.gender) fd.append('gender', form.gender);
        if (form.student_phone) fd.append('student_phone', form.student_phone);

        fd.append('guardian_name', derivedGuardianName.value);
        if (derivedGuardianNameBn.value) fd.append('guardian_name_bn', derivedGuardianNameBn.value);
        fd.append('guardian_relationship', form.primary_guardian === 'other' ? form.guardian_relationship : form.primary_guardian);
        fd.append('guardian_phone', derivedGuardianPhone.value);
        if (form.guardian_email) fd.append('guardian_email', form.guardian_email);
        if (computedAddress.value) fd.append('address', computedAddress.value);
        if (form.previous_school) fd.append('previous_school', form.previous_school);
        fd.append('declaration_accepted', form.declaration_accepted ? '1' : '0');

        const extraEntries: Record<string, string> = {
            birth_registration_no: form.birth_registration_no,
            father_name_bn: form.father_name_bn,
            father_name: form.father_name.toUpperCase(),
            father_occupation: form.father_occupation,
            father_nid: form.father_nid,
            father_phone: form.father_phone,
            father_alt_phone: form.father_alt_phone,
            father_village: form.father_village,
            father_post_office: form.father_post_office,
            father_upazila: form.father_upazila,
            father_district: form.father_district,
            mother_name_bn: form.mother_name_bn,
            mother_name: form.mother_name.toUpperCase(),
            mother_occupation: form.mother_occupation,
            mother_nid: form.mother_nid,
            mother_phone: form.mother_phone,
            mother_alt_phone: form.mother_alt_phone,
            mother_village: form.mother_village,
            mother_post_office: form.mother_post_office,
            mother_upazila: form.mother_upazila,
            mother_district: form.mother_district,
            previous_result: form.previous_result,
            tc_number_date: form.tc_number_date,
            student_signature: form.student_signature,
            guardian_signature: form.guardian_signature,
        };
        Object.entries(extraEntries).forEach(([k, v]) => {
            if (v) fd.append(`extra_data[${k}]`, v);
        });

        if (photoFile.value) fd.append('photo', photoFile.value);
        docFiles.value.forEach((file) => {
            fd.append('documents[]', file);
            fd.append('document_types[]', 'admission_attachment');
        });

        const res = await http.post<ApiSuccessResponse<{ application_no: string }>>('/public/admissions/apply', fd, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
        submittedApplicationNo.value = res.data.data.application_no;
        toast.success(t('common.savedSuccess'));
    } catch (err) {
        errors.value = extractValidationErrors(err);
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <PublicLayout>
        <div class="mx-auto max-w-4xl px-3 py-6 sm:px-6 lg:px-8">
            <div v-if="loadingConfig" class="rounded-xl border border-slate-200 bg-white py-12 text-center text-sm text-slate-500">
                {{ t('common.loading') }}
            </div>

            <div v-else-if="config && !config.enabled" class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-center text-sm text-amber-800">
                অনলাইন ভর্তি আবেদন সাময়িকভাবে বন্ধ রয়েছে।
            </div>

            <div v-else class="space-y-4">
                <div v-if="submittedApplicationNo" class="no-print flex flex-wrap items-center justify-between gap-4 rounded-xl border border-secondary-300 bg-secondary-50 p-5">
                    <div class="flex items-center gap-3">
                        <CheckCircle2 class="h-10 w-10 text-secondary-600" />
                        <div>
                            <h2 class="text-base font-bold text-secondary-900">ভর্তি আবেদন সফলভাবে জমা হয়েছে!</h2>
                            <p class="text-sm text-secondary-800">
                                ফরম নং / Reference No: <span class="font-mono font-bold">{{ submittedApplicationNo }}</span>
                            </p>
                        </div>
                    </div>
                    <AppButton variant="outline" @click="printReplica">
                        <Printer class="h-4 w-4" /> ফরম প্রিন্ট করুন
                    </AppButton>
                </div>

                <!-- Exact Visual Replica of Barnomala Model School Paper Admission Form -->
                <div class="relative overflow-hidden border-2 border-slate-900 bg-[#ddf3fc] shadow-md">
                    <!-- Top Header Banner matching scanned paper layout -->
                    <div class="border-b-2 border-slate-900 bg-gradient-to-r from-[#d4effa] via-[#f9e1f0] to-[#e2ebfc] px-5 py-4">
                        <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
                            <img :src="logoUrl" alt="School Emblem" class="h-20 w-20 shrink-0 rounded-full border-2 border-secondary-600 bg-white object-cover" />
                            <div class="flex-1 text-center">
                                <h1 class="text-3xl font-extrabold tracking-tight text-[#00b820] sm:text-4xl" style="text-shadow: 1px 1px 0 #0f5727">
                                    {{ settings['school.name_bn'] || 'বর্ণমালা মডেল স্কুল' }}
                                </h1>
                                <p class="text-xl font-bold tracking-wide text-slate-900 sm:text-2xl">
                                    {{ settings['school.name_en'] || 'Barnomala Model School' }}
                                </p>
                                <p class="mt-0.5 text-sm font-medium text-slate-900">
                                    {{ settings['school.short_address_bn'] || 'পান্ডুল, উলিপুর, কুড়িগ্রাম' }}, মোবাইল : {{ settings['school.phone'] || '০১৭১৭-৭২৮৭৭৯' }}
                                </p>
                            </div>
                            <div class="no-print hidden sm:block sm:w-20" />
                        </div>
                    </div>

                    <!-- Subtle watermark emblem matching paper form -->
                    <img
                        :src="logoUrl"
                        alt=""
                        aria-hidden="true"
                        class="pointer-events-none absolute top-1/2 left-1/2 w-80 -translate-x-1/2 -translate-y-1/2 opacity-[0.08]"
                    />

                    <form class="relative z-10 space-y-5 p-5 sm:p-8" @submit.prevent="submit">
                        <!-- Top Row: ফরম নং | ভর্তি ফরম | ছবি -->
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="text-sm font-semibold text-slate-900">
                                ফরম নং :
                                <span class="ml-1 inline-block min-w-28 border-b border-dotted border-slate-700 font-mono text-primary-900">
                                    {{ submittedApplicationNo || 'স্বয়ংক্রিয়' }}
                                </span>
                                <p v-if="config?.current_session" class="mt-1 text-xs font-normal text-slate-600">
                                    শিক্ষাবর্ষ: {{ config.current_session.name_bn || config.current_session.name }}
                                </p>
                            </div>

                            <div class="mx-auto rounded-full border-2 border-slate-900 bg-[#eef9fe] px-7 py-1 text-lg font-extrabold text-slate-900 shadow-2xs">
                                ভর্তি ফরম
                            </div>

                            <label
                                v-if="fieldEnabled('photo')"
                                class="flex h-32 w-28 cursor-pointer flex-col items-center justify-center overflow-hidden border border-slate-900 bg-[#eef9fe] text-center text-xs font-semibold text-slate-800 hover:bg-white/70"
                            >
                                <img v-if="photoPreviewUrl" :src="photoPreviewUrl" alt="Applicant Photo" class="h-full w-full object-cover" />
                                <template v-else>
                                    <Upload class="no-print mb-1 h-4 w-4 text-primary-600" />
                                    <span>ছবি</span>
                                </template>
                                <input type="file" accept="image/*" class="hidden" :required="fieldRequired('photo')" @change="handlePhoto" />
                            </label>
                        </div>

                        <!-- Item 1 -->
                        <div class="space-y-2 text-sm text-slate-900">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">১। শিক্ষার্থীর নাম (বাংলায়) :</label>
                                <input
                                    v-model="form.student_name_bn"
                                    type="text"
                                    :required="fieldRequired('student_name_bn')"
                                    placeholder="শিক্ষার্থীর বাংলা নাম লিখুন"
                                    class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none"
                                />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pl-5">
                                <label class="w-52 font-medium">(ইংরেজি বড় অক্ষরে) :</label>
                                <input
                                    v-model="form.student_name"
                                    type="text"
                                    required
                                    placeholder="STUDENT FULL NAME IN BLOCK LETTERS"
                                    class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 uppercase focus:border-primary-600 focus:outline-none"
                                />
                            </div>
                            <div v-if="fieldEnabled('birth_registration_no')" class="flex flex-wrap items-center gap-2 pl-5">
                                <label class="w-52 font-medium">জন্ম নিবন্ধন নাম্বার :</label>
                                <input
                                    v-model="form.birth_registration_no"
                                    type="text"
                                    placeholder="১৭ সংখ্যার জন্ম নিবন্ধন নম্বর"
                                    class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none"
                                />
                            </div>
                        </div>

                        <!-- Item 2 -->
                        <div class="grid gap-3 text-sm text-slate-900 sm:grid-cols-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="font-semibold">২। কোন শ্রেণিতে ভর্তি হইতে ইচ্ছুক :</label>
                                <select
                                    v-model="form.requested_class_id"
                                    required
                                    class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 font-medium focus:border-primary-600 focus:outline-none"
                                >
                                    <option value="">শ্রেণি নির্বাচন করুন</option>
                                    <option v-for="cls in config?.classes ?? []" :key="cls.id" :value="String(cls.id)">
                                        {{ cls.name_bn || cls.name }}
                                    </option>
                                </select>
                            </div>
                            <div v-if="fieldEnabled('gender')" class="flex items-center gap-2">
                                <label class="font-medium">লিঙ্গ :</label>
                                <select
                                    v-model="form.gender"
                                    :required="fieldRequired('gender')"
                                    class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none"
                                >
                                    <option value="male">ছাত্র (Male)</option>
                                    <option value="female">ছাত্রী (Female)</option>
                                    <option value="other">অন্যান্য (Other)</option>
                                </select>
                            </div>
                        </div>

                        <!-- Item 3: Father -->
                        <div v-if="fieldEnabled('father_details')" class="space-y-2 text-sm text-slate-900">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">৩। পিতার নাম (বাংলায়) :</label>
                                <input v-model="form.father_name_bn" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pl-5">
                                <label class="w-52 font-medium">(ইংরেজি বড় অক্ষরে) :</label>
                                <input v-model="form.father_name" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 uppercase focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div class="grid gap-3 pl-5 sm:grid-cols-2">
                                <div class="flex items-center gap-2">
                                    <label class="w-32">পেশা :</label>
                                    <input v-model="form.father_occupation" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="w-28">এনআইডি নং :</label>
                                    <input v-model="form.father_nid" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="w-32 font-medium">মোবাইল নাম্বার :</label>
                                    <input v-model="form.father_phone" type="text" placeholder="017XXXXXXXX" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="w-40 shrink-0">বিকল্প মোবাইল নাম্বার :</label>
                                    <input v-model="form.father_alt_phone" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                            </div>
                            <div class="flex flex-col gap-2 pl-5 sm:flex-row sm:items-start">
                                <label class="w-52 shrink-0 pt-0.5 font-medium">পূর্ণ ঠিকানা :</label>
                                <div class="grid flex-1 gap-2 sm:grid-cols-2">
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">গ্রাম :</label>
                                        <input v-model="form.father_village" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">ডাকঘর :</label>
                                        <input v-model="form.father_post_office" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">উপজেলা :</label>
                                        <input v-model="form.father_upazila" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">জেলা :</label>
                                        <input v-model="form.father_district" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Item 4: Mother -->
                        <div v-if="fieldEnabled('mother_details')" class="space-y-2 text-sm text-slate-900">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">৪। মাতার নাম (বাংলায়) :</label>
                                <input v-model="form.mother_name_bn" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pl-5">
                                <label class="w-52 font-medium">(ইংরেজি বড় অক্ষরে) :</label>
                                <input v-model="form.mother_name" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 uppercase focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div class="grid gap-3 pl-5 sm:grid-cols-2">
                                <div class="flex items-center gap-2">
                                    <label class="w-32">পেশা :</label>
                                    <input v-model="form.mother_occupation" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="w-28">এনআইডি নং :</label>
                                    <input v-model="form.mother_nid" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="w-32">মোবাইল নাম্বার :</label>
                                    <input v-model="form.mother_phone" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                                <div class="flex items-center gap-2">
                                    <label class="w-40 shrink-0">বিকল্প মোবাইল নাম্বার :</label>
                                    <input v-model="form.mother_alt_phone" type="text" class="flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                </div>
                            </div>
                            <div class="flex flex-col gap-2 pl-5 sm:flex-row sm:items-start">
                                <label class="w-52 shrink-0 pt-0.5 font-medium">পূর্ণ ঠিকানা :</label>
                                <div class="grid flex-1 gap-2 sm:grid-cols-2">
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">গ্রাম :</label>
                                        <input v-model="form.mother_village" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">ডাকঘর :</label>
                                        <input v-model="form.mother_post_office" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">উপজেলা :</label>
                                        <input v-model="form.mother_upazila" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <label class="w-16 shrink-0">জেলা :</label>
                                        <input v-model="form.mother_district" type="text" class="w-full border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Portal Account & Primary Guardian Contact Verification Box -->
                        <div class="no-print rounded-lg border border-primary-100 bg-primary-50/50 p-3 text-xs">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="font-bold text-primary-900">পোর্টাল লগইন অভিভাবক / প্রাথমিক যোগাযোগ:</span>
                                <label class="flex items-center gap-1"><input v-model="form.primary_guardian" type="radio" value="father" /> পিতা (Father)</label>
                                <label class="flex items-center gap-1"><input v-model="form.primary_guardian" type="radio" value="mother" /> মাতা (Mother)</label>
                                <label class="flex items-center gap-1"><input v-model="form.primary_guardian" type="radio" value="other" /> অন্যান্য অভিভাবক</label>
                            </div>
                            <div v-if="form.primary_guardian === 'other'" class="mt-2 grid gap-2 sm:grid-cols-3">
                                <input v-model="form.guardian_name" type="text" placeholder="অভিভাবকের নাম" class="rounded border border-slate-300 bg-white px-2 py-1" required />
                                <input v-model="form.guardian_relationship" type="text" placeholder="সম্পর্ক (যেমন: চাচা/মামা)" class="rounded border border-slate-300 bg-white px-2 py-1" required />
                                <input v-model="form.guardian_phone" type="text" placeholder="অভিভাবকের মোবাইল নম্বর" class="rounded border border-slate-300 bg-white px-2 py-1" required />
                            </div>
                            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                <input v-model="form.address" type="text" placeholder="অতিরিক্ত / পূর্ণ ঠিকানা (যদি উপরে না লেখা হয়)" class="rounded border border-slate-300 bg-white px-2 py-1" />
                                <input v-model="form.guardian_email" type="email" placeholder="ইমেইল (ঐচ্ছিক)" class="rounded border border-slate-300 bg-white px-2 py-1" />
                                <label v-if="fieldEnabled('documents')" class="flex items-center gap-2 rounded border border-slate-300 bg-white px-2 py-1">
                                    <span>কাগজপত্র:</span>
                                    <input type="file" multiple accept=".pdf,image/*" class="w-full text-[11px]" @change="handleDocuments" />
                                </label>
                            </div>
                            <p v-if="errors.guardian_phone || errors.guardian_name || errors.address" class="mt-1 font-medium text-rose-600">
                                {{ (errors.guardian_phone || errors.guardian_name || errors.address)?.[0] }}
                            </p>
                        </div>

                        <!-- Items 5 - 8 matching paper form -->
                        <div class="space-y-2 text-sm text-slate-900">
                            <div v-if="fieldEnabled('previous_school')" class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">৫। পূর্বে অধ্যয়নরত বিদ্যালয়ের নাম :</label>
                                <input v-model="form.previous_school" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div v-if="fieldEnabled('date_of_birth')" class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">৬। জন্ম তারিখ :</label>
                                <input v-model="form.date_of_birth" type="date" :required="fieldRequired('date_of_birth')" class="border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div v-if="fieldEnabled('previous_result')" class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">৭। প্রাপ্ত বিভাগ/জিপিএ :</label>
                                <input v-model="form.previous_result" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                            </div>
                            <div v-if="fieldEnabled('tc_details')" class="flex flex-wrap items-center gap-2">
                                <label class="w-56 font-semibold">৮। টি.সি নং ও তারিখ :</label>
                                <input v-model="form.tc_number_date" type="text" class="min-w-48 flex-1 border-b border-dotted border-slate-600 bg-transparent px-1 py-0.5 focus:border-primary-600 focus:outline-none" />
                            </div>
                        </div>

                        <!-- অঙ্গীকারনামা exact wording -->
                        <div class="space-y-3 border-t border-slate-300 pt-4 text-sm text-slate-900">
                            <h2 class="text-center text-lg font-extrabold text-slate-900">অঙ্গীকারনামা</h2>
                            <p class="leading-relaxed">
                                আমি প্রতিজ্ঞা করিতেছি যে, উপরোক্ত তথ্যের ভিত্তিতে আমি অত্র বিদ্যালয়ের শিক্ষার্থী হিসেবে ভর্তি হলে প্রতিষ্ঠানের নিয়ম ও শৃঙ্খলা মানিয়া চলিতে বাধ্য থাকিব।
                            </p>
                            <div class="flex justify-end">
                                <div class="text-center">
                                    <input
                                        v-model="form.student_signature"
                                        type="text"
                                        placeholder="শিক্ষার্থীর নাম / স্বাক্ষর"
                                        class="w-56 border-b border-dotted border-slate-600 bg-transparent text-center text-xs focus:border-primary-600 focus:outline-none"
                                    />
                                    <p class="mt-1 text-xs font-semibold">শিক্ষার্থীর স্বাক্ষর</p>
                                </div>
                            </div>

                            <p class="leading-relaxed">
                                আমার ছেলে/মেয়ে
                                <span class="mx-1 inline-block min-w-40 border-b border-dotted border-slate-700 px-2 text-center font-bold text-primary-900">
                                    {{ form.student_name_bn || form.student_name || '................................' }}
                                </span>
                                এর উপরোক্ত বিবরণ সমূহ সত্য। তাহাকে আপনার বিদ্যালয়ে ভর্তির সুযোগ দিলে সে বিদ্যালয়ের শৃঙ্খলা পরিপন্থী কোন কার্যকলাপ করিলে কর্তৃপক্ষ তাহার বিরুদ্ধে প্রয়োজনীয় আইনানুগ ব্যবস্থা গ্রহণ করিলে আমার কোন আপত্তি থাকিবে না।
                            </p>
                            <div class="flex justify-end">
                                <div class="text-center">
                                    <input
                                        v-model="form.guardian_signature"
                                        type="text"
                                        placeholder="অভিভাবকের নাম / স্বাক্ষর"
                                        class="w-56 border-b border-dotted border-slate-600 bg-transparent text-center text-xs focus:border-primary-600 focus:outline-none"
                                    />
                                    <p class="mt-1 text-xs font-semibold">অভিভাবকের স্বাক্ষর</p>
                                </div>
                            </div>
                        </div>

                        <!-- অফিস আদেশ exact wording & signatures -->
                        <div class="space-y-3 border-t border-slate-300 pt-4 text-sm text-slate-900">
                            <h2 class="text-center text-lg font-extrabold text-slate-900">অফিস আদেশ</h2>
                            <p class="leading-relaxed">
                                উপরোল্লিখিত শিক্ষার্থীর আবেদনের প্রেক্ষিতে ভর্তি পরীক্ষা গ্রহণের মাধ্যমে ও তাহার অভিভাবকের অঙ্গীকারের ভিত্তিতে অত্র বিদ্যালয়ের
                                <span class="mx-1 inline-block min-w-28 border-b border-dotted border-slate-700 px-2 text-center font-semibold">
                                    {{ selectedClassLabel }}
                                </span>
                                শ্রেণিতে ভর্তির অনুমতি প্রদান করা হইল।
                            </p>
                            <div class="grid grid-cols-2 pt-8 text-xs font-semibold text-slate-800">
                                <div>
                                    <p>শ্রেণি শিক্ষক</p>
                                    <p>{{ settings['school.name_bn'] || 'বর্ণমালা মডেল স্কুল' }}</p>
                                    <p>{{ settings['school.short_address_bn'] || 'পান্ডুল, উলিপুর, কুড়িগ্রাম' }}।</p>
                                </div>
                                <div class="text-right">
                                    <p>প্রধান শিক্ষক</p>
                                    <p>{{ settings['school.name_bn'] || 'বর্ণমালা মডেল স্কুল' }}</p>
                                    <p>{{ settings['school.short_address_bn'] || 'পান্ডুল, উলিপুর, কুড়িগ্রাম' }}।</p>
                                </div>
                            </div>
                        </div>

                        <div class="no-print flex flex-wrap items-center justify-between gap-4 border-t border-slate-200 pt-4">
                            <label class="flex items-start gap-2 text-xs font-medium text-slate-700">
                                <input v-model="form.declaration_accepted" type="checkbox" required class="mt-0.5 rounded border-slate-300 text-primary-600 focus:ring-primary-500" />
                                <span>আমি উপরের অঙ্গীকারনামা পাঠ করেছি এবং প্রদত্ত সকল তথ্য সঠিক বলে নিশ্চিত করছি।</span>
                            </label>
                            <div class="flex gap-2">
                                <AppButton type="button" variant="outline" @click="printReplica">
                                    <Printer class="h-4 w-4" /> প্রিন্ট প্রিভিউ
                                </AppButton>
                                <AppButton type="submit" :loading="submitting">আবেদন জমা দিন</AppButton>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </PublicLayout>
</template>
