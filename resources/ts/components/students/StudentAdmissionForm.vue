<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue';
import { Trash2, Upload } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import AppSelect from '@/components/ui/AppSelect.vue';
import { useI18n } from '@/composables/useI18n';
import type { StudentRecord } from '@/types/student';

export interface AdmissionFormSubmitPayload {
    formData: FormData;
}

const props = defineProps<{
    mode: 'create' | 'edit';
    sessions: Array<{ id: number; name: string; name_bn?: string | null; is_current: boolean }>;
    classes: Array<{ id: number; name: string; name_bn?: string | null }>;
    sections: Array<{ id: number; school_class_id: number; name: string; name_bn?: string | null }>;
    settings: Record<string, unknown>;
    initialStudent?: StudentRecord | null;
    errors: Record<string, string[]>;
    saving: boolean;
}>();

const emit = defineEmits<{
    submit: [payload: AdmissionFormSubmitPayload];
    cancel: [];
}>();

const { t, locale } = useI18n();

const photoFile = ref<File | null>(null);
const photoPreviewUrl = ref<string | null>(null);
const removeExistingPhoto = ref(false);

const form = reactive({
    form_number: '',
    name_bn: '',
    name: '',
    birth_registration_no: '',
    school_class_id: '',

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

    previous_school: '',
    date_of_birth: '',
    previous_result: '',
    tc_number_date: '',

    student_signature: '',
    guardian_signature: '',

    // Supplementary ERP fields outside paper form border
    academic_session_id: '',
    section_id: '',
    class_roll: '',
    admission_roll: '',
    admission_date: new Date().toISOString().slice(0, 10),
    gender: 'male',
    blood_group: '',
    phone: '',
    email: '',
    address: '',
    restricted_notes: '',

    primary_guardian: 'father' as 'father' | 'mother' | 'other',
    guardian_name: '',
    guardian_name_bn: '',
    guardian_relationship: 'father',
    guardian_phone: '',
    guardian_email: '',
});

watch(
    () => props.sessions,
    (list) => {
        if (props.mode === 'create' && !form.academic_session_id && list.length > 0) {
            const current = list.find((s) => s.is_current) ?? list[0];
            form.academic_session_id = String(current.id);
        }
    },
    { immediate: true },
);

watch(
    () => props.initialStudent,
    (student) => {
        if (!student) return;
        form.form_number = student.form_number ?? '';
        form.name_bn = student.name_bn ?? '';
        form.name = student.name ?? '';
        form.birth_registration_no = student.birth_registration_no ?? '';
        form.school_class_id = student.active_enrollment?.school_class_id
            ? String(student.active_enrollment.school_class_id)
            : '';

        form.father_name_bn = student.father_name_bn ?? '';
        form.father_name = student.father_name ?? '';
        form.father_occupation = student.father_occupation ?? '';
        form.father_nid = student.father_nid ?? '';
        form.father_phone = student.father_phone ?? '';
        form.father_alt_phone = student.father_alt_phone ?? '';
        form.father_village = student.father_village ?? '';
        form.father_post_office = student.father_post_office ?? '';
        form.father_upazila = student.father_upazila ?? '';
        form.father_district = student.father_district ?? '';

        form.mother_name_bn = student.mother_name_bn ?? '';
        form.mother_name = student.mother_name ?? '';
        form.mother_occupation = student.mother_occupation ?? '';
        form.mother_nid = student.mother_nid ?? '';
        form.mother_phone = student.mother_phone ?? '';
        form.mother_alt_phone = student.mother_alt_phone ?? '';
        form.mother_village = student.mother_village ?? '';
        form.mother_post_office = student.mother_post_office ?? '';
        form.mother_upazila = student.mother_upazila ?? '';
        form.mother_district = student.mother_district ?? '';

        form.previous_school = student.previous_school ?? '';
        form.date_of_birth = student.date_of_birth ?? '';
        form.previous_result = student.previous_result ?? '';
        form.tc_number_date = student.tc_number_date ?? '';

        form.student_signature = student.student_signature ?? '';
        form.guardian_signature = student.guardian_signature ?? '';

        form.academic_session_id = student.active_enrollment?.academic_session_id
            ? String(student.active_enrollment.academic_session_id)
            : form.academic_session_id;
        form.section_id = student.active_enrollment?.section_id
            ? String(student.active_enrollment.section_id)
            : '';
        form.class_roll = student.active_enrollment?.class_roll
            ? String(student.active_enrollment.class_roll)
            : '';
        form.admission_roll = student.admission_roll ?? '';
        form.admission_date = student.admission_date ?? '';
        form.gender = student.gender ?? 'male';
        form.blood_group = student.blood_group ?? '';
        form.phone = student.phone ?? '';
        form.email = student.email ?? '';
        form.address = student.address ?? '';
        form.restricted_notes = student.restricted_notes ?? '';

        photoPreviewUrl.value = student.photo_url ?? null;
        photoFile.value = null;
        removeExistingPhoto.value = false;
    },
    { immediate: true },
);

const filteredSections = computed(() =>
    props.sections.filter((s) => !form.school_class_id || String(s.school_class_id) === form.school_class_id),
);

watch(
    () => form.school_class_id,
    () => {
        if (form.section_id && !filteredSections.value.some((s) => String(s.id) === form.section_id)) {
            form.section_id = '';
        }
    },
);

const logoUrl = computed(() => {
    const val = props.settings['school.logo_url'];
    return typeof val === 'string' && val ? val : '/images/school-logo.jpg';
});

const selectedClassLabel = computed(() => {
    const cls = props.classes.find((c) => String(c.id) === form.school_class_id);
    return cls ? cls.name_bn || cls.name : '..................';
});

const derivedGuardianName = computed(() => {
    if (form.primary_guardian === 'father') return (form.father_name || form.father_name_bn || form.guardian_name).trim();
    if (form.primary_guardian === 'mother') return (form.mother_name || form.mother_name_bn || form.guardian_name).trim();
    return form.guardian_name.trim();
});

const derivedGuardianNameBn = computed(() => {
    if (form.primary_guardian === 'father') return (form.father_name_bn || form.guardian_name_bn).trim();
    if (form.primary_guardian === 'mother') return (form.mother_name_bn || form.guardian_name_bn).trim();
    return form.guardian_name_bn.trim();
});

const derivedGuardianPhone = computed(() => {
    if (form.primary_guardian === 'father') return (form.father_phone || form.father_alt_phone || form.mother_phone || form.guardian_phone).trim();
    if (form.primary_guardian === 'mother') return (form.mother_phone || form.mother_alt_phone || form.father_phone || form.guardian_phone).trim();
    return form.guardian_phone.trim();
});

function handlePhoto(e: Event): void {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    photoFile.value = file;
    if (file) {
        removeExistingPhoto.value = false;
        photoPreviewUrl.value = URL.createObjectURL(file);
    }
}

function clearPhoto(): void {
    photoFile.value = null;
    photoPreviewUrl.value = null;
    removeExistingPhoto.value = true;
}

function onSubmit(): void {
    const fd = new FormData();

    const appendIfPresent = (key: string, val: string): void => {
        if (props.mode === 'edit' || val !== '') {
            fd.append(key, val);
        }
    };

    if (form.academic_session_id) fd.append('academic_session_id', form.academic_session_id);
    if (form.school_class_id) fd.append('school_class_id', form.school_class_id);
    if (form.section_id) {
        fd.append('section_id', form.section_id);
    } else if (props.mode === 'edit') {
        fd.append('section_id', '');
    }
    if (form.class_roll) fd.append('class_roll', form.class_roll);
    appendIfPresent('admission_roll', form.admission_roll.trim());
    appendIfPresent('form_number', form.form_number.trim());

    fd.append('name', (form.name || form.name_bn).trim().toUpperCase());
    appendIfPresent('name_bn', form.name_bn.trim());
    appendIfPresent('birth_registration_no', form.birth_registration_no.trim());
    appendIfPresent('date_of_birth', form.date_of_birth);
    appendIfPresent('gender', form.gender);
    appendIfPresent('blood_group', form.blood_group);
    appendIfPresent('admission_date', form.admission_date);
    appendIfPresent('phone', form.phone.trim());
    appendIfPresent('email', form.email.trim());
    appendIfPresent('address', form.address.trim());
    appendIfPresent('restricted_notes', form.restricted_notes.trim());

    appendIfPresent('father_name_bn', form.father_name_bn.trim());
    appendIfPresent('father_name', form.father_name.trim().toUpperCase());
    appendIfPresent('father_occupation', form.father_occupation.trim());
    appendIfPresent('father_nid', form.father_nid.trim());
    appendIfPresent('father_phone', form.father_phone.trim());
    appendIfPresent('father_alt_phone', form.father_alt_phone.trim());
    appendIfPresent('father_village', form.father_village.trim());
    appendIfPresent('father_post_office', form.father_post_office.trim());
    appendIfPresent('father_upazila', form.father_upazila.trim());
    appendIfPresent('father_district', form.father_district.trim());

    appendIfPresent('mother_name_bn', form.mother_name_bn.trim());
    appendIfPresent('mother_name', form.mother_name.trim().toUpperCase());
    appendIfPresent('mother_occupation', form.mother_occupation.trim());
    appendIfPresent('mother_nid', form.mother_nid.trim());
    appendIfPresent('mother_phone', form.mother_phone.trim());
    appendIfPresent('mother_alt_phone', form.mother_alt_phone.trim());
    appendIfPresent('mother_village', form.mother_village.trim());
    appendIfPresent('mother_post_office', form.mother_post_office.trim());
    appendIfPresent('mother_upazila', form.mother_upazila.trim());
    appendIfPresent('mother_district', form.mother_district.trim());

    appendIfPresent('previous_school', form.previous_school.trim());
    appendIfPresent('previous_result', form.previous_result.trim());
    appendIfPresent('tc_number_date', form.tc_number_date.trim());
    appendIfPresent('student_signature', form.student_signature.trim());
    appendIfPresent('guardian_signature', form.guardian_signature.trim());

    if (props.mode === 'create') {
        fd.append('primary_guardian', form.primary_guardian);
        fd.append('guardian_name', derivedGuardianName.value);
        if (derivedGuardianNameBn.value) fd.append('guardian_name_bn', derivedGuardianNameBn.value);
        fd.append(
            'guardian_relationship',
            form.primary_guardian === 'other' ? form.guardian_relationship || 'guardian' : form.primary_guardian,
        );
        fd.append('guardian_phone', derivedGuardianPhone.value);
        if (form.guardian_email.trim()) fd.append('guardian_email', form.guardian_email.trim());
    }

    if (photoFile.value) {
        fd.append('photo', photoFile.value);
    } else if (props.mode === 'edit' && removeExistingPhoto.value) {
        fd.append('remove_photo', '1');
    }

    emit('submit', { formData: fd });
}

const firstErrorList = computed(() => Object.entries(props.errors).flatMap(([field, msgs]) => msgs.map((m) => `${field}: ${m}`)));
</script>

<template>
    <form class="space-y-6" @submit.prevent="onSubmit">
        <div
            v-if="firstErrorList.length"
            class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800"
        >
            <p class="font-bold">{{ locale === 'bn' ? 'দয়া করে নিচের তথ্যগুলো যাচাই করুন:' : 'Please fix the following validation errors:' }}</p>
            <ul class="mt-1 list-disc pl-5">
                <li v-for="(msg, idx) in firstErrorList" :key="idx">{{ msg }}</li>
            </ul>
        </div>

        <!-- Exact Paper Admission Form Replica (ভর্তি ফরম) -->
        <div class="relative overflow-hidden border-2 border-slate-900 bg-[#ddf3fc] shadow-md">
            <!-- Header Banner matching exact paper form gradient -->
            <div class="border-b-2 border-slate-900 bg-gradient-to-r from-[#d4effa] via-[#f9e1f0] to-[#e2ebfc] px-5 py-4">
                <div class="flex flex-col items-center gap-3 sm:flex-row sm:justify-between">
                    <img
                        :src="logoUrl"
                        alt="School Emblem"
                        class="h-20 w-20 shrink-0 rounded-full border-2 border-secondary-600 bg-white object-cover"
                    />
                    <div class="flex-1 text-center">
                        <h1
                            class="text-3xl font-extrabold tracking-tight text-[#00b820] sm:text-4xl"
                            style="text-shadow: 1px 1px 0 #0f5727"
                        >
                            {{ settings['school.name_bn'] || 'বর্ণমালা মডেল স্কুল' }}
                        </h1>
                        <p class="mt-0.5 text-xl font-bold tracking-wide text-slate-900 sm:text-2xl">
                            {{ settings['school.name_en'] || 'Barnomala Model School' }}
                        </p>
                        <p class="mt-0.5 text-sm font-medium text-slate-900">
                            {{ settings['school.short_address_bn'] || 'পান্ডুল, উলিপুর, কুড়িগ্রাম' }}, মোবাইল :
                            {{ settings['school.phone'] || '০১৭১৭-৭২৮৭৭৯' }}
                        </p>
                    </div>
                    <div class="hidden sm:block sm:w-20" />
                </div>
            </div>

            <!-- Centered Watermark Emblem -->
            <img
                :src="logoUrl"
                alt=""
                aria-hidden="true"
                class="pointer-events-none absolute top-1/2 left-1/2 w-80 -translate-x-1/2 -translate-y-1/2 opacity-[0.08]"
            />

            <div class="relative z-10 space-y-3.5 p-5 sm:p-8 text-sm text-slate-900">
                <!-- Top Section: ফরম নং | ভর্তি ফরম | ছবি + Item 1 beside photo -->
                <div class="flex flex-col-reverse gap-4 md:flex-row md:items-start md:justify-between">
                    <div class="flex-1 space-y-2.5">
                        <div class="flex flex-wrap items-center gap-4 pb-1">
                            <div class="flex items-center gap-1.5">
                                <label class="font-semibold">ফরম নং :</label>
                                <input
                                    v-model="form.form_number"
                                    type="text"
                                    :placeholder="mode === 'create' ? 'স্বয়ংক্রিয়' : 'ফরম নং'"
                                    class="w-36 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 font-mono text-xs font-semibold focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="mx-auto rounded-full border-2 border-slate-900 bg-[#eef9fe] px-7 py-1 text-base font-extrabold text-slate-900">
                                ভর্তি ফরম
                            </div>
                        </div>

                        <div v-if="initialStudent?.student_id_code" class="text-xs text-slate-700">
                            শিক্ষার্থী আইডি : <strong class="font-mono">{{ initialStudent.student_id_code }}</strong>
                        </div>

                        <!-- ১। শিক্ষার্থীর নাম -->
                        <div class="space-y-2 pt-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <label class="w-56 shrink-0 font-semibold">১। শিক্ষার্থীর নাম (বাংলায়) :</label>
                                <input
                                    v-model="form.name_bn"
                                    type="text"
                                    placeholder="শিক্ষার্থীর নাম বাংলায় লিখুন"
                                    class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pl-5">
                                <label class="w-51 shrink-0 font-medium">(ইংরেজি বড় অক্ষরে) :</label>
                                <input
                                    v-model="form.name"
                                    type="text"
                                    required
                                    placeholder="STUDENT FULL NAME IN BLOCK LETTERS"
                                    class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 uppercase focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pl-5">
                                <label class="w-51 shrink-0 font-medium">জন্ম নিবন্ধন নাম্বার :</label>
                                <input
                                    v-model="form.birth_registration_no"
                                    type="text"
                                    placeholder="১৭ সংখ্যার জন্ম নিবন্ধন নম্বর"
                                    class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>

                    <!-- ছবি box -->
                    <div class="shrink-0 self-end md:self-start">
                        <label
                            class="flex h-36 w-28 cursor-pointer flex-col items-center justify-center overflow-hidden border border-slate-900 bg-[#eef9fe] text-center text-xs font-semibold text-slate-800 hover:bg-white/70"
                        >
                            <img v-if="photoPreviewUrl" :src="photoPreviewUrl" alt="Student Photo" class="h-full w-full object-cover" />
                            <template v-else>
                                <Upload class="mb-1 h-4 w-4 text-primary-700" />
                                <span>ছবি</span>
                            </template>
                            <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="handlePhoto" />
                        </label>
                        <button
                            v-if="photoPreviewUrl"
                            type="button"
                            class="mt-1 flex w-full items-center justify-center gap-1 text-[11px] font-medium text-rose-700 hover:underline"
                            @click="clearPhoto"
                        >
                            <Trash2 class="h-3 w-3" /> ছবি সরান
                        </button>
                    </div>
                </div>

                <!-- ২। কোন শ্রেণিতে ভর্তি হইতে ইচ্ছুক -->
                <div class="flex flex-wrap items-center gap-2">
                    <label class="w-56 shrink-0 font-semibold">২। কোন শ্রেণিতে ভর্তি হইতে ইচ্ছুক :</label>
                    <select
                        v-model="form.school_class_id"
                        required
                        class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 font-medium focus:border-primary-700 focus:outline-none"
                    >
                        <option value="">শ্রেণি নির্বাচন করুন</option>
                        <option v-for="cls in classes" :key="cls.id" :value="String(cls.id)">
                            {{ cls.name_bn || cls.name }}
                        </option>
                    </select>
                </div>

                <!-- ৩। পিতার তথ্য -->
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="w-56 shrink-0 font-semibold">৩। পিতার নাম (বাংলায়) :</label>
                        <input
                            v-model="form.father_name_bn"
                            type="text"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2 pl-5">
                        <label class="w-51 shrink-0 font-medium">(ইংরেজি বড় অক্ষরে) :</label>
                        <input
                            v-model="form.father_name"
                            type="text"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 uppercase focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="grid gap-3 pl-5 sm:grid-cols-2">
                        <div class="flex items-center gap-2">
                            <label class="w-51 shrink-0 sm:w-32">পেশা :</label>
                            <input
                                v-model="form.father_occupation"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="w-28 shrink-0">এনআইডি নং :</label>
                            <input
                                v-model="form.father_nid"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="w-51 shrink-0 sm:w-32">মোবাইল নাম্বার :</label>
                            <input
                                v-model="form.father_phone"
                                type="text"
                                placeholder="017XXXXXXXX"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="w-40 shrink-0">বিকল্প মোবাইল নাম্বার :</label>
                            <input
                                v-model="form.father_alt_phone"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                    </div>
                    <div class="flex flex-col gap-2 pl-5 sm:flex-row sm:items-start">
                        <label class="w-51 shrink-0 pt-0.5 font-medium">পূর্ণ ঠিকানা :</label>
                        <div class="grid flex-1 gap-2 sm:grid-cols-2">
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">গ্রাম :</label>
                                <input
                                    v-model="form.father_village"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">ডাকঘর :</label>
                                <input
                                    v-model="form.father_post_office"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">উপজেলা :</label>
                                <input
                                    v-model="form.father_upazila"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">জেলা :</label>
                                <input
                                    v-model="form.father_district"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ৪। মাতার তথ্য -->
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="w-56 shrink-0 font-semibold">৪। মাতার নাম (বাংলায়) :</label>
                        <input
                            v-model="form.mother_name_bn"
                            type="text"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2 pl-5">
                        <label class="w-51 shrink-0 font-medium">(ইংরেজি বড় অক্ষরে) :</label>
                        <input
                            v-model="form.mother_name"
                            type="text"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 uppercase focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="grid gap-3 pl-5 sm:grid-cols-2">
                        <div class="flex items-center gap-2">
                            <label class="w-51 shrink-0 sm:w-32">পেশা :</label>
                            <input
                                v-model="form.mother_occupation"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="w-28 shrink-0">এনআইডি নং :</label>
                            <input
                                v-model="form.mother_nid"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="w-51 shrink-0 sm:w-32">মোবাইল নাম্বার :</label>
                            <input
                                v-model="form.mother_phone"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="w-40 shrink-0">বিকল্প মোবাইল নাম্বার :</label>
                            <input
                                v-model="form.mother_alt_phone"
                                type="text"
                                class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                            />
                        </div>
                    </div>
                    <div class="flex flex-col gap-2 pl-5 sm:flex-row sm:items-start">
                        <label class="w-51 shrink-0 pt-0.5 font-medium">পূর্ণ ঠিকানা :</label>
                        <div class="grid flex-1 gap-2 sm:grid-cols-2">
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">গ্রাম :</label>
                                <input
                                    v-model="form.mother_village"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">ডাকঘর :</label>
                                <input
                                    v-model="form.mother_post_office"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">উপজেলা :</label>
                                <input
                                    v-model="form.mother_upazila"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                            <div class="flex items-center gap-2">
                                <label class="w-16 shrink-0">জেলা :</label>
                                <input
                                    v-model="form.mother_district"
                                    type="text"
                                    class="w-full border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ৫–৮। পূর্বের বিদ্যালয়, জন্ম তারিখ, ফলাফল, টি.সি -->
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="w-56 shrink-0 font-semibold">৫। পূর্বে অধ্যয়নরত বিদ্যালয়ের নাম :</label>
                        <input
                            v-model="form.previous_school"
                            type="text"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="w-56 shrink-0 font-semibold">৬। জন্ম তারিখ :</label>
                        <input
                            v-model="form.date_of_birth"
                            type="date"
                            class="min-w-48 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="w-56 shrink-0 font-semibold">৭। প্রাপ্ত বিভাগ/জিপিএ :</label>
                        <input
                            v-model="form.previous_result"
                            type="text"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="w-56 shrink-0 font-semibold">৮। টি.সি নং ও তারিখ :</label>
                        <input
                            v-model="form.tc_number_date"
                            type="text"
                            placeholder="উদা: TC-2026-11, ১০-০১-২০২৬"
                            class="min-w-48 flex-1 border-b border-dotted border-slate-700 bg-transparent px-1 py-0.5 focus:border-primary-700 focus:outline-none"
                        />
                    </div>
                </div>

                <!-- অঙ্গীকারনামা -->
                <div class="space-y-3 pt-3">
                    <h2 class="text-center text-lg font-extrabold text-slate-900">অঙ্গীকারনামা</h2>
                    <p class="leading-relaxed">
                        আমি প্রতিজ্ঞা করিতেছি যে, উপরোক্ত তথ্যের ভিত্তিতে আমি অত্র বিদ্যালয়ের শিক্ষার্থী হিসেবে ভর্তি হলে প্রতিষ্ঠানের নিয়ম ও শৃঙ্খলা মানিয়া চলিতে বাধ্য থাকিব ।
                    </p>
                    <div class="flex justify-end">
                        <div class="text-center">
                            <input
                                v-model="form.student_signature"
                                type="text"
                                placeholder="শিক্ষার্থীর নাম / স্বাক্ষর"
                                class="w-56 border-b border-dotted border-slate-700 bg-transparent text-center text-xs focus:border-primary-700 focus:outline-none"
                            />
                            <p class="mt-1 text-xs font-semibold">শিক্ষার্থীর স্বাক্ষর</p>
                        </div>
                    </div>

                    <p class="leading-relaxed">
                        আমার ছেলে/মেয়ে
                        <span class="mx-1 inline-block min-w-40 border-b border-dotted border-slate-800 px-2 text-center font-bold">
                            {{ form.name_bn || form.name || '................................' }}
                        </span>
                        এর উপরোক্ত বিবরণ সমূহ সত্য। তাহাকে আপনার বিদ্যালয়ে ভর্তির সুযোগ দিলে সে বিদ্যালয়ের শৃঙ্খলা পরিপন্থী কোন কার্যকলাপ করিলে কর্তৃপক্ষ তাহার বিরুদ্ধে প্রয়োজনীয় আইনানুগ ব্যবস্থা গ্রহণ করিলে আমার কোন আপত্তি থাকিবে না ।
                    </p>
                    <div class="flex justify-end">
                        <div class="text-center">
                            <input
                                v-model="form.guardian_signature"
                                type="text"
                                placeholder="অভিভাবকের নাম / স্বাক্ষর"
                                class="w-56 border-b border-dotted border-slate-700 bg-transparent text-center text-xs focus:border-primary-700 focus:outline-none"
                            />
                            <p class="mt-1 text-xs font-semibold">অভিভাবকের স্বাক্ষর</p>
                        </div>
                    </div>
                </div>

                <!-- অফিস আদেশ -->
                <div class="space-y-3 pt-3">
                    <h2 class="text-center text-lg font-extrabold text-slate-900">অফিস আদেশ</h2>
                    <p class="leading-relaxed">
                        উপরোল্লিখিত শিক্ষার্থীর আবেদনের প্রেক্ষিতে ভর্তি পরীক্ষা গ্রহণের মাধ্যমে ও তাহার অভিভাবকের অঙ্গীকারের ভিত্তিতে অত্র বিদ্যালয়ের
                        <span class="mx-1 inline-block min-w-28 border-b border-dotted border-slate-800 px-2 text-center font-bold">
                            {{ selectedClassLabel }}
                        </span>
                        শ্রেণিতে ভর্তির অনুমতি প্রদান করা হইল ।
                    </p>
                    <div class="grid grid-cols-2 pt-8 text-xs font-semibold text-slate-900">
                        <div>
                            <p>শ্রেণি শিক্ষক</p>
                            <p>{{ settings['school.name_bn'] || 'বর্ণমালা মডেল স্কুল' }}</p>
                            <p>{{ settings['school.short_address_bn'] || 'পান্ডুল, উলিপুর, কুড়িগ্রাম' }} ।</p>
                        </div>
                        <div class="text-right">
                            <p>প্রধান শিক্ষক</p>
                            <p>{{ settings['school.name_bn'] || 'বর্ণমালা মডেল স্কুল' }}</p>
                            <p>{{ settings['school.short_address_bn'] || 'পান্ডুল, উলিপুর, কুড়িগ্রাম' }} ।</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Supplementary ERP Administrative Settings (Outside Paper Form Border) -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">
                    {{ locale === 'bn' ? 'প্রাতিষ্ঠানিক এনরোলমেন্ট ও পোর্টাল তথ্য (ERP সেটিংস)' : 'Academic Enrollment & Portal Settings' }}
                </h3>
                <p class="text-xs text-slate-500">
                    {{
                        locale === 'bn'
                            ? 'সেশন, শাখা, ক্লাস রোল এবং পোর্টাল লগইন অভিভাবক নির্ধারণ করুন।'
                            : 'Configure academic session, section, class roll, and primary portal guardian.'
                    }}
                </p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <AppSelect
                    v-model="form.academic_session_id"
                    :label="locale === 'bn' ? 'শিক্ষাবর্ষ' : 'Academic Session'"
                    :options="sessions.map((s) => ({ value: s.id, label: s.name_bn || s.name }))"
                    required
                />
                <AppSelect
                    v-model="form.section_id"
                    :label="locale === 'bn' ? 'শাখা (ঐচ্ছিক)' : 'Section (Optional)'"
                    :placeholder="locale === 'bn' ? 'শাখা নেই / নির্বাচন করুন' : 'None / Select Section'"
                    :options="filteredSections.map((s) => ({ value: s.id, label: s.name_bn || s.name }))"
                />
                <AppInput
                    v-model="form.class_roll"
                    type="number"
                    :label="locale === 'bn' ? 'শ্রেণি রোল (ফাঁকা = স্বয়ংক্রিয়)' : 'Class Roll (blank = auto)'"
                    :error="errors.class_roll"
                />
                <AppInput
                    v-model="form.admission_roll"
                    :label="locale === 'bn' ? 'ভর্তি রোল (ঐচ্ছিক)' : 'Admission Roll (Optional)'"
                    :error="errors.admission_roll"
                />
                <AppInput
                    v-model="form.admission_date"
                    type="date"
                    :label="locale === 'bn' ? 'ভর্তির তারিখ' : 'Admission Date'"
                />
                <AppSelect
                    v-model="form.gender"
                    :label="locale === 'bn' ? 'লিঙ্গ' : 'Gender'"
                    :options="[
                        { value: 'male', label: locale === 'bn' ? 'ছাত্র (Male)' : 'Male' },
                        { value: 'female', label: locale === 'bn' ? 'ছাত্রী (Female)' : 'Female' },
                        { value: 'other', label: locale === 'bn' ? 'অন্যান্য (Other)' : 'Other' },
                    ]"
                />
                <AppSelect
                    v-model="form.blood_group"
                    :label="locale === 'bn' ? 'রক্তের গ্রুপ (ঐচ্ছিক)' : 'Blood Group'"
                    :placeholder="locale === 'bn' ? 'নির্বাচন করুন' : 'Select'"
                    :options="['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'].map((g) => ({ value: g, label: g }))"
                />
                <AppInput
                    v-model="form.phone"
                    :label="locale === 'bn' ? 'শিক্ষার্থীর মোবাইল (ঐচ্ছিক)' : 'Student Phone (Optional)'"
                    :error="errors.phone"
                />
                <AppInput
                    v-model="form.email"
                    type="email"
                    :label="t('common.emailOptional')"
                    :error="errors.email"
                />
                <AppInput
                    v-model="form.address"
                    :label="locale === 'bn' ? 'সংক্ষিপ্ত ঠিকানা (ফাঁকা = পিতা/মাতার ঠিকানা)' : 'Summary Address (Optional)'"
                />
                <div class="sm:col-span-2">
                    <AppInput
                        v-model="form.restricted_notes"
                        :label="locale === 'bn' ? 'অফিস নোট (গোপনীয়)' : 'Restricted Office Notes'"
                    />
                </div>
            </div>

            <div v-if="mode === 'create'" class="rounded-xl border border-primary-100 bg-primary-50/50 p-4 space-y-3 text-xs">
                <div class="flex flex-wrap items-center gap-4">
                    <span class="font-bold text-primary-900">
                        {{ locale === 'bn' ? 'পোর্টাল লগইন অভিভাবক / প্রাথমিক যোগাযোগ:' : 'Primary Portal Guardian:' }}
                    </span>
                    <label class="flex items-center gap-1.5">
                        <input v-model="form.primary_guardian" type="radio" value="father" /> পিতা (Father)
                    </label>
                    <label class="flex items-center gap-1.5">
                        <input v-model="form.primary_guardian" type="radio" value="mother" /> মাতা (Mother)
                    </label>
                    <label class="flex items-center gap-1.5">
                        <input v-model="form.primary_guardian" type="radio" value="other" /> অন্যান্য অভিভাবক (Other)
                    </label>
                </div>

                <div v-if="form.primary_guardian === 'other'" class="grid gap-3 sm:grid-cols-3">
                    <AppInput v-model="form.guardian_name" label="অভিভাবকের নাম *" required />
                    <AppInput v-model="form.guardian_relationship" label="সম্পর্ক *" required />
                    <AppInput v-model="form.guardian_phone" label="অভিভাবকের মোবাইল *" required />
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <AppInput
                        v-model="form.guardian_email"
                        type="email"
                        :label="locale === 'bn' ? 'অভিভাবকের ইমেইল (ঐচ্ছিক)' : 'Guardian Email (Optional)'"
                    />
                    <div class="flex items-end pb-1 text-slate-600">
                        <span>
                            {{ locale === 'bn' ? 'নির্বাচিত প্রাথমিক অভিভাবক:' : 'Resolved primary contact:' }}
                            <strong class="text-slate-900">{{ derivedGuardianName || '—' }}</strong>
                            <span v-if="derivedGuardianPhone"> ({{ derivedGuardianPhone }})</span>
                        </span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-4">
                <AppButton type="button" variant="outline" @click="emit('cancel')">
                    {{ t('common.cancel') }}
                </AppButton>
                <AppButton type="submit" :loading="saving">
                    {{ mode === 'create' ? (locale === 'bn' ? 'শিক্ষার্থী ভর্তি সংরক্ষণ করুন' : 'Create Student') : (locale === 'bn' ? 'তথ্য হালনাগাদ করুন' : 'Save Changes') }}
                </AppButton>
            </div>
        </div>
    </form>
</template>
