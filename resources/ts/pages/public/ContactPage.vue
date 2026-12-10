<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Mail, MapPin, Phone, Send } from '@lucide/vue';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import SocialLinksRow from '@/components/ui/SocialLinksRow.vue';
import { useI18n } from '@/composables/useI18n';
import PublicLayout from '@/layouts/PublicLayout.vue';
import http, { extractErrorMessage } from '@/services/http';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse } from '@/types/api';

const { t, locale } = useI18n();
const toast = useToastStore();

const settings = ref<Record<string, unknown>>({});
const submitting = ref(false);
const sent = ref(false);

const form = reactive({
    name: '',
    phone: '',
    email: '',
    subject: '',
    message: '',
});

onMounted(async () => {
    try {
        const res = await http.get<ApiSuccessResponse<Record<string, unknown>>>('/public/settings');
        settings.value = res.data.data;
    } catch {
        // Ignore settings failure
    }
});

async function submitForm(): Promise<void> {
    submitting.value = true;
    try {
        await http.post('/public/contact', {
            name: form.name,
            phone: form.phone,
            email: form.email || null,
            subject: form.subject,
            message: form.message,
        });
        toast.success(t('common.savedSuccess'));
        sent.value = true;
        form.name = '';
        form.phone = '';
        form.email = '';
        form.subject = '';
        form.message = '';
    } catch (err) {
        toast.error(extractErrorMessage(err, t('common.errorOccurred')));
    } finally {
        submitting.value = false;
    }
}
</script>

<template>
    <PublicLayout>
        <div class="mx-auto grid max-w-6xl gap-8 px-4 py-10 sm:px-6 lg:grid-cols-3 lg:px-8">
            <div class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs">
                <h1 class="text-2xl font-bold text-primary-950">{{ t('nav.contact') }}</h1>
                <div class="space-y-3 text-sm text-slate-700">
                    <p class="flex items-start gap-2">
                        <MapPin class="mt-0.5 h-4 w-4 shrink-0 text-secondary-600" />
                        <span>{{ locale === 'bn' ? (settings['school.address_bn'] || settings['school.address_en'] || 'পান্ডুল- খোঁচাবাড়ী রোড, উলিপুর, কুড়িগ্রাম') : (settings['school.address_en'] || 'Pandul-Khochabari Road, Ulipur, Kurigram') }}</span>
                    </p>
                    <p class="flex items-center gap-2">
                        <Phone class="h-4 w-4 shrink-0 text-primary-600" />
                        <span>{{ settings['school.phone'] || '01717-728779' }}</span>
                    </p>
                    <p v-if="settings['school.email']" class="flex items-center gap-2 text-xs text-slate-600">
                        <Mail class="h-4 w-4 shrink-0 text-primary-600" />
                        <span>{{ settings['school.email'] }}</span>
                    </p>
                </div>

                <div class="border-t pt-4 empty:hidden">
                    <p v-if="settings['social.facebook_url'] || settings['social.youtube_url'] || settings['social.whatsapp_url'] || settings['social.instagram_url'] || settings['social.twitter_url']" class="mb-2 text-xs font-bold uppercase text-slate-500">
                        {{ locale === 'bn' ? 'সামাজিক যোগাযোগ মাধ্যম' : 'Social Media' }}
                    </p>
                    <SocialLinksRow :settings="settings" />
                </div>
            </div>

            <form class="space-y-4 rounded-xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2" @submit.prevent="submitForm">
                <h2 class="text-lg font-bold text-primary-950">{{ locale === 'bn' ? 'বার্তা পাঠান' : 'Send Us a Message' }}</h2>
                <div v-if="sent" class="rounded-lg border border-secondary-200 bg-secondary-50 p-3 text-sm text-secondary-800">
                    {{ locale === 'bn' ? 'আপনার বার্তা গ্রহণ করা হয়েছে। বিদ্যালয় কর্তৃপক্ষ শীঘ্রই যোগাযোগ করবে।' : 'Your message has been received. Our office will respond soon.' }}
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <AppInput v-model="form.name" :label="locale === 'bn' ? 'আপনার নাম' : 'Your Name'" required />
                    <AppInput v-model="form.phone" :label="t('common.phone')" placeholder="01717-728779" required />
                    <AppInput v-model="form.email" type="email" :label="t('common.emailOptional')" />
                    <AppInput v-model="form.subject" :label="locale === 'bn' ? 'বিষয়' : 'Subject'" required />
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-slate-700">{{ locale === 'bn' ? 'বার্তা' : 'Message' }}</label>
                    <textarea
                        v-model="form.message"
                        rows="4"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none"
                    />
                </div>
                <AppButton type="submit" :loading="submitting">
                    <Send class="h-4 w-4" />
                    {{ locale === 'bn' ? 'বার্তা পাঠান' : 'Submit Message' }}
                </AppButton>
            </form>
        </div>
    </PublicLayout>
</template>
