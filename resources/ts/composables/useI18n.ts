import { computed, ref } from 'vue';
import { bn } from '@/locales/bn';
import { en } from '@/locales/en';
import type { AppLocale } from '@/types/api';

const dictionaries = { bn, en } as const;
const storedLocale = (typeof window !== 'undefined' ? localStorage.getItem('sms_locale') : null) as AppLocale | null;
const currentLocale = ref<AppLocale>(storedLocale === 'en' || storedLocale === 'bn' ? storedLocale : 'bn');

const banglaDigits = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

export function toBanglaDigits(value: string | number): string {
    return String(value).replace(/\d/g, (digit) => banglaDigits[Number(digit)] ?? digit);
}

export function useI18n() {
    const locale = computed(() => currentLocale.value);

    function setLocale(next: AppLocale): void {
        currentLocale.value = next;
        if (typeof window !== 'undefined') {
            localStorage.setItem('sms_locale', next);
            document.documentElement.lang = next;
        }
    }

    function toggleLocale(): void {
        setLocale(currentLocale.value === 'bn' ? 'en' : 'bn');
    }

    function t(key: string): string {
        const segments = key.split('.');
        let cursor: unknown = dictionaries[currentLocale.value];
        for (const segment of segments) {
            if (cursor && typeof cursor === 'object' && segment in cursor) {
                cursor = (cursor as Record<string, unknown>)[segment];
            } else {
                return key;
            }
        }
        return typeof cursor === 'string' ? cursor : key;
    }

    function formatNumber(value: string | number): string {
        const text = String(value);
        return currentLocale.value === 'bn' ? toBanglaDigits(text) : text;
    }

    function formatBdt(amount: string | number, showDecimals = true): string {
        const numeric = Number(amount);
        const formatted = Number.isFinite(numeric)
            ? numeric.toLocaleString('en-US', {
                  minimumFractionDigits: showDecimals ? 2 : 0,
                  maximumFractionDigits: showDecimals ? 2 : 0,
              })
            : String(amount);

        const display = currentLocale.value === 'bn' ? toBanglaDigits(formatted) : formatted;
        return `৳ ${display}`;
    }

    function formatDate(dateString: string | null | undefined): string {
        if (!dateString) return '—';
        const date = new Date(dateString);
        if (Number.isNaN(date.getTime())) return dateString;
        return new Intl.DateTimeFormat(currentLocale.value === 'bn' ? 'bn-BD' : 'en-GB', {
            timeZone: 'Asia/Dhaka',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
        }).format(date);
    }

    function formatDateTime(dateString: string | null | undefined): string {
        if (!dateString) return '—';
        const date = new Date(dateString);
        if (Number.isNaN(date.getTime())) return dateString;
        return new Intl.DateTimeFormat(currentLocale.value === 'bn' ? 'bn-BD' : 'en-GB', {
            timeZone: 'Asia/Dhaka',
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
        }).format(date);
    }

    return {
        locale,
        setLocale,
        toggleLocale,
        t,
        formatNumber,
        formatBdt,
        formatDate,
        formatDateTime,
    };
}
