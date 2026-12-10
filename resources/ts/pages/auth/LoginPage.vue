<script setup lang="ts">
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppButton from '@/components/ui/AppButton.vue';
import AppInput from '@/components/ui/AppInput.vue';
import { useI18n } from '@/composables/useI18n';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { extractErrorMessage, extractValidationErrors } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';

const { t } = useI18n();
const auth = useAuthStore();
const toast = useToastStore();
const router = useRouter();
const route = useRoute();

const form = reactive({
    identifier: '',
    password: '',
    remember: false,
});

const loading = ref(false);
const errors = ref<Record<string, string[]>>({});
const formError = ref('');

async function submit(): Promise<void> {
    loading.value = true;
    errors.value = {};
    formError.value = '';

    try {
        const user = await auth.login(form.identifier, form.password, form.remember);
        if (user.must_change_password) {
            await router.push('/portal/change-password');
            return;
        }
        const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/portal';
        await router.push(redirect);
    } catch (error) {
        errors.value = extractValidationErrors(error);
        formError.value = extractErrorMessage(error, t('common.errorOccurred'));
        toast.error(formError.value);
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <AuthLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ t('auth.loginTitle') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ t('auth.loginSubtitle') }}</p>
            </div>

            <div v-if="formError" class="rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-700">
                {{ formError }}
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <AppInput
                    v-model="form.identifier"
                    :label="t('auth.identifierLabel')"
                    :placeholder="t('auth.identifierPlaceholder')"
                    :error="errors.identifier"
                    autocomplete="username"
                    required
                />

                <AppInput
                    v-model="form.password"
                    type="password"
                    :label="t('auth.passwordLabel')"
                    :error="errors.password"
                    autocomplete="current-password"
                    password-toggle
                    required
                />

                <div class="flex items-center justify-between text-xs">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input v-model="form.remember" type="checkbox" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" />
                        <span>{{ t('auth.rememberMe') }}</span>
                    </label>
                    <RouterLink to="/reset-password" class="font-medium text-primary-700 hover:underline">
                        {{ t('auth.forgotPassword') }}
                    </RouterLink>
                </div>

                <AppButton type="submit" class="w-full" :loading="loading">
                    {{ t('auth.signIn') }}
                </AppButton>
            </form>
        </div>
    </AuthLayout>
</template>
