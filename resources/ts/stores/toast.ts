import { defineStore } from 'pinia';
import { ref } from 'vue';

export type ToastType = 'success' | 'error' | 'warning' | 'info';

export interface ToastItem {
    id: number;
    type: ToastType;
    message: string;
}

export const useToastStore = defineStore('toast', () => {
    const items = ref<ToastItem[]>([]);
    let nextId = 1;

    function push(message: string, type: ToastType = 'info', durationMs = 4500): void {
        const id = nextId++;
        items.value.push({ id, type, message });

        if (durationMs > 0) {
            setTimeout(() => remove(id), durationMs);
        }
    }

    function success(message: string): void {
        push(message, 'success');
    }

    function error(message: string): void {
        push(message, 'error', 6000);
    }

    function warning(message: string): void {
        push(message, 'warning');
    }

    function remove(id: number): void {
        items.value = items.value.filter((item) => item.id !== id);
    }

    return {
        items,
        push,
        success,
        error,
        warning,
        remove,
    };
});
