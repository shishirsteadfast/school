<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import { useI18n } from '@/composables/useI18n';
import PortalLayout from '@/layouts/PortalLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import type { ApiSuccessResponse, AuthUser } from '@/types/api';

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();

const form = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const loading = ref(false);
const errors = ref<Record<string, string[]>>({});

async function submit(): Promise<void> {
    loading.value = true;
    errors.value = {};
    try {
        const res = await http.post<ApiSuccessResponse<AuthUser>>('/auth/password/change', form);
        auth.setUser(res.data.data);
        toast.success(t('common.savedSuccess'));
        form.current_password = '';
        form.password = '';
        form.password_confirmation = '';
        await router.push('/portal');
    } catch (error) {
        errors.value = extractValidationErrors(error);
        toast.error(extractErrorMessage(error, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <PortalLayout>
        <template #title>{{ t('nav.changePassword') }}</template>

        <div class="mx-auto max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <form class="space-y-4" @submit.prevent="submit">
                <AppInput
                    v-model="form.current_password"
                    type="password"
                    :label="t('auth.currentPasswordLabel')"
                    :error="errors.current_password"
                    required
                />
                <AppInput
                    v-model="form.password"
                    type="password"
                    :label="t('auth.newPasswordLabel')"
                    :error="errors.password"
                    required
                />
                <AppInput
                    v-model="form.password_confirmation"
                    type="password"
                    :label="t('auth.confirmPasswordLabel')"
                    required
                />
                <AppButton type="submit" :loading="loading">
                    {{ t('common.save') }}
                </AppButton>
            </form>
        </div>
    </PortalLayout>
</template>
