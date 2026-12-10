import { defineStore } from 'pinia';
import { computed, ref } from 'vue';
import http, { ensureCsrfCookie } from '@/services/http';
import type { ApiSuccessResponse, AuthUser } from '@/types/api';

export const useAuthStore = defineStore('auth', () => {
    const user = ref<AuthUser | null>(null);
    const initialized = ref(false);

    const isAuthenticated = computed(() => user.value !== null);

    function hasRole(role: string): boolean {
        return user.value?.roles.includes(role) ?? false;
    }

    function can(permission: string): boolean {
        if (!user.value) return false;
        if (user.value.roles.includes('Super Admin')) return true;
        return user.value.permissions.includes(permission);
    }

    function canAny(permissions: string[]): boolean {
        return permissions.some((permission) => can(permission));
    }

    function setUser(nextUser: AuthUser | null): void {
        user.value = nextUser;
        initialized.value = true;
    }

    function clear(): void {
        user.value = null;
        initialized.value = true;
    }

    async function fetchMe(): Promise<AuthUser | null> {
        try {
            const response = await http.get<ApiSuccessResponse<AuthUser>>('/auth/me');
            setUser(response.data.data);
            return response.data.data;
        } catch {
            clear();
            return null;
        }
    }

    async function login(identifier: string, password: string, remember = false): Promise<AuthUser> {
        await ensureCsrfCookie();
        const response = await http.post<ApiSuccessResponse<AuthUser>>('/auth/login', {
            identifier,
            password,
            remember,
        });
        setUser(response.data.data);
        return response.data.data;
    }

    async function logout(): Promise<void> {
        try {
            await http.post('/auth/logout');
        } finally {
            clear();
        }
    }

    return {
        user,
        initialized,
        isAuthenticated,
        hasRole,
        can,
        canAny,
        setUser,
        clear,
        fetchMe,
        login,
        logout,
    };
});
