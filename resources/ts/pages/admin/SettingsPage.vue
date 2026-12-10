<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

const { t } = useI18n();
const toast = useToastStore();

const settings = ref<Record<string, unknown>>({});
const loading = ref(false);
const saving = ref(false);

interface FieldDef {
    key: string;
    label: string;
    type?: 'text' | 'number' | 'email' | 'url';
    placeholder?: string;
}

const identityFields: FieldDef[] = [
    { key: 'school.name_bn', label: 'School Name (Bangla)' },
    { key: 'school.name_en', label: 'School Name (English)' },
    { key: 'school.established_year', label: 'Established Year' },
    { key: 'school.eiin', label: 'EIIN (Optional)' },
    { key: 'school.phone', label: 'School Contact Phone' },
    { key: 'school.email', label: 'School Contact Email', type: 'email' },
    { key: 'school.short_address_bn', label: 'Short Address (Bangla)' },
    { key: 'school.address_bn', label: 'Full Address (Bangla)' },
    { key: 'school.address_en', label: 'Full Address (English)' },
];

const websiteTextFields: FieldDef[] = [
    { key: 'website.bismillah_text', label: 'Top Sacred / Motto Header Text' },
    { key: 'website.admission_badge_bn', label: 'Admission Banner Badge (Bangla)' },
    { key: 'website.admission_badge_en', label: 'Admission Banner Badge (English)' },
    { key: 'website.hero_title_bn', label: 'Landing Hero Title (Bangla)' },
    { key: 'website.hero_title_en', label: 'Landing Hero Title (English)' },
    { key: 'website.hero_subtitle_bn', label: 'Landing Hero Subtitle (Bangla)' },
    { key: 'website.hero_subtitle_en', label: 'Landing Hero Subtitle (English)' },
    { key: 'website.features_title_bn', label: 'Features Section Title (Bangla)' },
    { key: 'website.features_title_en', label: 'Features Section Title (English)' },
    { key: 'website.admission_cta_note_bn', label: 'Admission CTA Contact Line (Bangla)' },
    { key: 'website.admission_cta_note_en', label: 'Admission CTA Contact Line (English)' },
    { key: 'website.principal_name', label: 'Head / Director Designation or Name' },
    { key: 'website.principal_message_bn', label: 'Head / Director Message (Bangla)' },
    { key: 'website.principal_message_en', label: 'Head / Director Message (English)' },
    { key: 'website.about_bn', label: 'About Summary (Bangla)' },
    { key: 'website.about_en', label: 'About Summary (English)' },
];

const socialFields: FieldDef[] = [
    { key: 'social.facebook_url', label: 'Facebook Page URL', type: 'url', placeholder: 'https://facebook.com/...' },
    { key: 'social.youtube_url', label: 'YouTube Channel URL', type: 'url', placeholder: 'https://youtube.com/...' },
    { key: 'social.whatsapp_url', label: 'WhatsApp Contact URL', type: 'url', placeholder: 'https://wa.me/8801...' },
    { key: 'social.instagram_url', label: 'Instagram Profile URL', type: 'url', placeholder: 'https://instagram.com/...' },
    { key: 'social.twitter_url', label: 'X / Website URL', type: 'url', placeholder: 'https://...' },
];

const systemFields: FieldDef[] = [
    { key: 'identifiers.student_id_prefix', label: 'Student ID Prefix' },
    { key: 'identifiers.student_id_format', label: 'Student ID Format' },
    { key: 'identifiers.admission_roll_format', label: 'Admission Roll Format' },
    { key: 'finance.invoice_prefix', label: 'Invoice Prefix' },
    { key: 'finance.receipt_prefix', label: 'Receipt Prefix' },
    { key: 'library.daily_fine_bdt', label: 'Library Daily Overdue Fine (BDT)', type: 'number' },
    { key: 'security.password_min_length', label: 'Minimum Password Length', type: 'number' },
];

const landingSectionToggles: Array<{ key: string; label: string }> = [
    { key: 'website.show_stats_bar', label: 'Show Live Academic Counters Bar on Landing Page' },
    { key: 'website.show_features_section', label: 'Show School Key Features Grid on Landing Page' },
    { key: 'website.show_notices_section', label: 'Show Latest Notices Section on Landing Page' },
    { key: 'website.show_events_section', label: 'Show Upcoming Events Section on Landing Page' },
    { key: 'website.show_principal_section', label: 'Show About & Director Message Section on Landing Page' },
];

const toggleKeys: Array<{ key: string; label: string }> = [
    { key: 'portals.public_admission_enabled', label: 'Enable Online Public Admission Form' },
    { key: 'portals.public_result_search_enabled', label: 'Enable Public Result Search' },
    { key: 'results.show_merit_position', label: 'Show Merit Position on Public Search' },
    { key: 'portals.student_portal_enabled', label: 'Enable Student Portal' },
    { key: 'portals.parent_portal_enabled', label: 'Enable Parent / Guardian Portal' },
    { key: 'portals.teacher_portal_enabled', label: 'Enable Teacher Portal' },
];

const featuresBnText = ref('');
const featuresEnText = ref('');
const admissionFields = ref<Record<string, { enabled: boolean; required: boolean }>>({});

const logoPreviewUrl = computed(() => {
    const p = getStringValue('school.logo_path').trim();
    return p ? `/storage/${p}` : '/images/school-logo.jpg';
});

function parseArrayToLines(val: unknown): string {
    if (Array.isArray(val)) {
        return val.map(String).filter(Boolean).join('\n');
    }
    return '';
}

function linesToArray(raw: string): string[] {
    return raw
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line.length > 0);
}

async function load(): Promise<void> {
    loading.value = true;
    try {
        const res = await http.get<ApiSuccessResponse<Record<string, unknown>>>('/settings');
        settings.value = res.data.data;
        featuresBnText.value = parseArrayToLines(settings.value['website.features_bn']);
        featuresEnText.value = parseArrayToLines(settings.value['website.features_en']);
        const rawFormFields = settings.value['admissions.form_fields'];
        if (rawFormFields && typeof rawFormFields === 'object') {
            admissionFields.value = JSON.parse(JSON.stringify(rawFormFields)) as Record<string, { enabled: boolean; required: boolean }>;
        }
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}

async function save(): Promise<void> {
    saving.value = true;
    try {
        const payload: Record<string, unknown> = {};
        for (const field of [...identityFields, ...websiteTextFields, ...socialFields, ...systemFields]) {
            payload[field.key] = settings.value[field.key] ?? '';
        }
        for (const toggle of [...landingSectionToggles, ...toggleKeys]) {
            payload[toggle.key] = Boolean(settings.value[toggle.key] === '1' || settings.value[toggle.key] === true || settings.value[toggle.key] === 1);
        }
        payload['website.features_bn'] = linesToArray(featuresBnText.value);
        payload['website.features_en'] = linesToArray(featuresEnText.value);
        payload['admissions.form_fields'] = admissionFields.value;

        const res = await http.put<ApiSuccessResponse<Record<string, unknown>>>('/settings', { settings: payload });
        settings.value = res.data.data;
        featuresBnText.value = parseArrayToLines(settings.value['website.features_bn']);
        featuresEnText.value = parseArrayToLines(settings.value['website.features_en']);
        toast.success(t('common.savedSuccess'));
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        saving.value = false;
    }
}

async function uploadBranding(key: 'school.logo_path' | 'school.seal_path', e: Event): Promise<void> {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    try {
        const fd = new FormData();
        fd.append('key', key);
        fd.append('file', file);
        await http.post('/settings/branding', fd, { headers: { 'Content-Type': 'multipart/form-data' } });
        toast.success(t('common.savedSuccess'));
        await load();
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    }
}

function getStringValue(key: string): string {
    const val = settings.value[key];
    return val === null || val === undefined ? '' : String(val);
}

function setStringValue(key: string, val: string): void {
    settings.value[key] = val;
}

function getBool(key: string): boolean {
    return settings.value[key] === '1' || settings.value[key] === true || settings.value[key] === 1;
}

function setBool(key: string, checked: boolean): void {
    settings.value[key] = checked;
}

onMounted(load);
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('admin.settingsTitle') }}</template>

        <div class="mx-auto max-w-5xl space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div v-if="loading" class="text-sm text-slate-500">{{ t('common.loading') }}</div>

            <form v-else class="space-y-8" @submit.prevent="save">
                <section>
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">1. School Identity &amp; Contact</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <AppInput
                            v-for="field in identityFields"
                            :key="field.key"
                            :model-value="getStringValue(field.key)"
                            :type="field.type ?? 'text'"
                            :label="field.label"
                            @update:model-value="(val) => setStringValue(field.key, val)"
                        />
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">2. Dynamic Landing Page Content</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <AppInput
                            v-for="field in websiteTextFields"
                            :key="field.key"
                            :model-value="getStringValue(field.key)"
                            :type="field.type ?? 'text'"
                            :label="field.label"
                            @update:model-value="(val) => setStringValue(field.key, val)"
                        />
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                                School Key Features (Bangla — one bullet per line)
                            </label>
                            <textarea
                                v-model="featuresBnText"
                                rows="6"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary-600 focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-slate-700">
                                School Key Features (English — one bullet per line)
                            </label>
                            <textarea
                                v-model="featuresEnText"
                                rows="6"
                                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs text-slate-800 focus:border-primary-600 focus:outline-none"
                            />
                        </div>
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">3. Social Media Links (Header, Hero &amp; Footer)</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <AppInput
                            v-for="field in socialFields"
                            :key="field.key"
                            :model-value="getStringValue(field.key)"
                            :type="field.type ?? 'url'"
                            :placeholder="field.placeholder"
                            :label="field.label"
                            @update:model-value="(val) => setStringValue(field.key, val)"
                        />
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">4. Landing Section &amp; Portal Visibility Toggles</h3>
                    <div class="grid gap-3 text-sm text-slate-700 sm:grid-cols-2">
                        <label v-for="tg in landingSectionToggles" :key="tg.key" class="flex items-center gap-2">
                            <input :checked="getBool(tg.key)" type="checkbox" @change="(e) => setBool(tg.key, (e.target as HTMLInputElement).checked)" />
                            {{ tg.label }}
                        </label>
                        <label v-for="tg in toggleKeys" :key="tg.key" class="flex items-center gap-2">
                            <input :checked="getBool(tg.key)" type="checkbox" @change="(e) => setBool(tg.key, (e.target as HTMLInputElement).checked)" />
                            {{ tg.label }}
                        </label>
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">5. Identifiers, Finance &amp; Security</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <AppInput
                            v-for="field in systemFields"
                            :key="field.key"
                            :model-value="getStringValue(field.key)"
                            :type="field.type ?? 'text'"
                            :label="field.label"
                            @update:model-value="(val) => setStringValue(field.key, val)"
                        />
                    </div>
                </section>

                <section>
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">6. School Branding (Logo &amp; Official Seal)</h3>
                    <div class="grid gap-4 text-xs sm:grid-cols-2">
                        <div class="flex items-center gap-4">
                            <img :src="logoPreviewUrl" alt="Current School Logo" class="h-14 w-14 rounded-full border border-slate-200 object-cover" />
                            <div>
                                <label class="mb-1 block font-medium text-slate-700">School Logo</label>
                                <input type="file" accept="image/*" @change="(e) => uploadBranding('school.logo_path', e)" />
                            </div>
                        </div>
                        <div>
                            <label class="mb-1 block font-medium text-slate-700">School Official Seal</label>
                            <input type="file" accept="image/*" @change="(e) => uploadBranding('school.seal_path', e)" />
                        </div>
                    </div>
                </section>

                <section v-if="Object.keys(admissionFields).length">
                    <h3 class="mb-3 border-b border-slate-200 pb-2 text-sm font-bold text-primary-900">7. Admission Form Field Configuration (SRS §7.1)</h3>
                    <div class="grid gap-2 text-xs sm:grid-cols-3">
                        <div v-for="(cfg, fieldKey) in admissionFields" :key="fieldKey" class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2">
                            <span class="font-medium text-slate-800">{{ fieldKey }}</span>
                            <div class="flex gap-3">
                                <label class="flex items-center gap-1"><input v-model="cfg.enabled" type="checkbox" /> Show</label>
                                <label class="flex items-center gap-1"><input v-model="cfg.required" type="checkbox" /> Req</label>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="flex justify-end border-t border-slate-200 pt-4">
                    <AppButton type="submit" :loading="saving">{{ t('common.save') }}</AppButton>
                </div>
            </form>
        </div>
    </PortalLayout>
</template>
