<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { Eye, EyeOff } from '@lucide/vue';
import { useI18n } from '@/composables/useI18n';

const props = withDefaults(
    defineProps<{
        modelValue?: string | number | null;
        label?: string;
        type?: string;
        placeholder?: string;
        required?: boolean;
        disabled?: boolean;
        readonly?: boolean;
        error?: string | string[] | null;
        hint?: string;
        autocomplete?: string;
        passwordToggle?: boolean;
    }>(),
    {
        modelValue: '',
        type: 'text',
        required: false,
        disabled: false,
        readonly: false,
        error: null,
        passwordToggle: false,
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const { t } = useI18n();
const inputId = useId();
const showPassword = ref(false);

const hasPasswordToggle = computed(() => props.type === 'password' && props.passwordToggle);
const resolvedType = computed(() => (hasPasswordToggle.value && showPassword.value ? 'text' : props.type));

const errorMessage = computed(() => {
    if (Array.isArray(props.error)) {
        return props.error[0] ?? '';
    }
    return props.error ?? '';
});

function onInput(event: Event): void {
    const target = event.target as HTMLInputElement;
    emit('update:modelValue', target.value);
}

function togglePasswordVisibility(): void {
    showPassword.value = !showPassword.value;
}
</script>

<template>
    <div class="space-y-1.5">
        <label v-if="label" :for="inputId" class="block text-sm font-medium text-slate-700">
            <span>{{ label }}</span>
            <span v-if="required" class="ml-1 text-rose-600" aria-hidden="true">*</span>
        </label>
        <div class="relative">
            <input
                :id="inputId"
                :type="resolvedType"
                :value="modelValue ?? ''"
                :placeholder="placeholder"
                :required="required"
                :disabled="disabled"
                :readonly="readonly"
                :autocomplete="autocomplete"
                :aria-invalid="Boolean(errorMessage)"
                class="block w-full min-h-[42px] rounded-lg border bg-white py-2 pl-3.5 text-sm text-slate-900 shadow-2xs transition placeholder:text-slate-400 focus:outline-none focus:ring-2 disabled:cursor-not-allowed disabled:bg-slate-100"
                :class="[
                    hasPasswordToggle ? 'pr-11' : 'pr-3.5',
                    errorMessage
                        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-200'
                        : 'border-slate-300 focus:border-primary-600 focus:ring-primary-100',
                ]"
                @input="onInput"
            />
            <button
                v-if="hasPasswordToggle"
                type="button"
                :disabled="disabled"
                :aria-label="showPassword ? t('auth.hidePassword') : t('auth.showPassword')"
                :title="showPassword ? t('auth.hidePassword') : t('auth.showPassword')"
                :aria-pressed="showPassword"
                :aria-controls="inputId"
                class="absolute right-1.5 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-md text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 disabled:cursor-not-allowed disabled:opacity-50"
                @click="togglePasswordVisibility"
            >
                <EyeOff v-if="showPassword" class="h-4 w-4" aria-hidden="true" />
                <Eye v-else class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
        <p v-if="errorMessage" class="text-xs font-medium text-rose-600">{{ errorMessage }}</p>
        <p v-else-if="hint" class="text-xs text-slate-500">{{ hint }}</p>
    </div>
</template>
