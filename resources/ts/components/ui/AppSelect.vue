<script setup lang="ts">
import { computed, useId } from 'vue';

export interface SelectOption {
    value: string | number;
    label: string;
    disabled?: boolean;
}

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        label?: string;
        options: SelectOption[];
        placeholder?: string;
        required?: boolean;
        disabled?: boolean;
        error?: string | string[] | null;
    }>(),
    {
        modelValue: '',
        required: false,
        disabled: false,
        error: null,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const selectId = useId();

const errorMessage = computed(() => {
    if (Array.isArray(props.error)) {
        return props.error[0] ?? '';
    }
    return props.error ?? '';
});

function onChange(event: Event): void {
    const target = event.target as HTMLSelectElement;
    emit('update:modelValue', target.value);
}
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="selectId" class="block text-sm font-medium text-slate-700">
            <span>{{ label }}</span>
            <span v-if="required" class="ml-1 text-rose-600" aria-hidden="true">*</span>
        </label>
        <select
            :id="selectId"
            :value="modelValue ?? ''"
            :required="required"
            :disabled="disabled"
            :aria-invalid="Boolean(errorMessage)"
            class="block w-full min-h-[42px] rounded-lg border bg-white px-3.5 py-2 text-sm text-slate-900 shadow-2xs transition focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-100"
            :class="
                errorMessage
                    ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                    : 'border-slate-300 focus:border-primary-600 focus:ring-primary-100'
            "
            @change="onChange"
        >
            <option v-if="placeholder" value="">{{ placeholder }}</option>
            <option
                v-for="option in options"
                :key="String(option.value)"
                :value="option.value"
                :disabled="option.disabled"
            >
                {{ option.label }}
            </option>
        </select>
        <p v-if="errorMessage" class="text-xs font-medium text-rose-600">{{ errorMessage }}</p>
    </div>
</template>
