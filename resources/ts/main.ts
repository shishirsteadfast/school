import { createPinia } from 'pinia';
import { createApp } from 'vue';
import App from '@/App.vue';
import { useI18n } from '@/composables/useI18n';
import router from '@/router';
import { registerHttpErrorHandler } from '@/services/http';
import { useAuthStore } from '@/stores/auth';
import { useToastStore } from '@/stores/toast';
import '../css/app.css';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);
app.use(router);

const toast = useToastStore(pinia);
const auth = useAuthStore(pinia);
const { t } = useI18n();

if (typeof document !== 'undefined') {
    document.documentElement.lang = localStorage.getItem('sms_locale') || 'bn';
}

registerHttpErrorHandler((status, payload) => {
    if (status === 401) {
        auth.clear();
        if (router.currentRoute.value.meta.requiresAuth) {
            toast.warning(payload?.message || t('errors.unauthorized'));
            router.push({ name: 'login' });
        }
        return;
    }

    if (status === 403) {
        toast.error(payload?.message || t('errors.forbiddenTitle'));
        return;
    }

    if (status === 429) {
        toast.warning(payload?.message || t('errors.rateLimited'));
        return;
    }

    if (status >= 500) {
        toast.error(payload?.message || t('errors.serverErrorDesc'));
    }
});

app.mount('#app');
