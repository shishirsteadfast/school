import axios, { type AxiosError, type InternalAxiosRequestConfig } from 'axios';
import type { ApiErrorResponse } from '@/types/api';

const http = axios.create({
    baseURL: '/api/v1',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export async function ensureCsrfCookie(): Promise<void> {
    await axios.get('/sanctum/csrf-cookie', {
        withCredentials: true,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
}

http.interceptors.request.use((config: InternalAxiosRequestConfig) => {
    const locale = localStorage.getItem('sms_locale') || 'bn';
    config.headers.set('Accept-Language', locale);
    return config;
});

type ErrorHandler = (status: number, payload: ApiErrorResponse | null) => void;
let errorHandler: ErrorHandler | null = null;

export function registerHttpErrorHandler(handler: ErrorHandler): void {
    errorHandler = handler;
}

http.interceptors.response.use(
    (response) => response,
    async (error: AxiosError<ApiErrorResponse>) => {
        const status = error.response?.status ?? 0;
        const originalConfig = error.config as (InternalAxiosRequestConfig & { _retriedCsrf?: boolean }) | undefined;

        if (status === 419 && originalConfig && !originalConfig._retriedCsrf) {
            originalConfig._retriedCsrf = true;
            await ensureCsrfCookie();
            return http.request(originalConfig);
        }

        if (errorHandler) {
            errorHandler(status, error.response?.data ?? null);
        }

        return Promise.reject(error);
    },
);

export function extractValidationErrors(error: unknown): Record<string, string[]> {
    if (axios.isAxiosError<ApiErrorResponse>(error)) {
        return error.response?.data?.errors ?? {};
    }
    return {};
}

export function extractErrorMessage(error: unknown, fallback = 'Something went wrong.'): string {
    if (axios.isAxiosError<ApiErrorResponse>(error)) {
        return error.response?.data?.message || error.message || fallback;
    }
    if (error instanceof Error) {
        return error.message;
    }
    return fallback;
}

export default http;
