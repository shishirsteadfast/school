<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import { useI18n } from '@/composables/useI18n';
import AuthLayout from '@/layouts/AuthLayout.vue';
import http, { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useToastStore } from '@/stores/toast';

const { t } = useI18n();
const toast = useToastStore();
const router = useRouter();

const form = reactive({
    identifier: '',
    token: '',
    password: '',
    password_confirmation: '',
});

const loading = ref(false);
const errors = ref<Record<string, string[]>>({});

async function submit(): Promise<void> {
    loading.value = true;
    errors.value = {};
    try {
        await http.post('/auth/password/reset', form);
        toast.success(t('common.savedSuccess'));
        await router.push('/login');
    } catch (error) {
        errors.value = extractValidationErrors(error);
        toast.error(extractErrorMessage(error, t('common.errorOccurred')));
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AuthLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ t('auth.resetTitle') }}</h1>
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <AppInput
                    v-model="form.identifier"
                    :label="t('auth.identifierLabel')"
                    :error="errors.identifier"
                    required
                />
                <AppInput
                    v-model="form.token"
                    :label="t('auth.resetTokenLabel')"
                    :error="errors.token"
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
                <AppButton type="submit" class="w-full" :loading="loading">
                    {{ t('common.confirm') }}
                </AppButton>
            </form>
        </div>
    </AuthLayout>
</template>
