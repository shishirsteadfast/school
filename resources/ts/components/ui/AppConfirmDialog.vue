<script setup lang="ts">
import AppButton from '@/components/ui/AppButton.vue';
import AppModal from '@/components/ui/AppModal.vue';
import { useI18n } from '@/composables/useI18n';

withDefaults(
    defineProps<{
        open: boolean;
        title: string;
        message: string;
        confirmLabel?: string;
        variant?: 'primary' | 'danger';
        loading?: boolean;
    }>(),
    {
        variant: 'danger',
        loading: false,
    },
);

const emit = defineEmits<{
    confirm: [];
    cancel: [];
}>();

const { t } = useI18n();
</script>

<template>
    <AppModal :open="open" :title="title" size="sm" @close="emit('cancel')">
        <p class="text-sm leading-relaxed text-slate-600">{{ message }}</p>
        <slot />
        <template #footer>
            <AppButton variant="outline" :disabled="loading" @click="emit('cancel')">
                {{ t('common.cancel') }}
            </AppButton>
            <AppButton :variant="variant" :loading="loading" @click="emit('confirm')">
                {{ confirmLabel || t('common.confirm') }}
            </AppButton>
        </template>
    </AppModal>
</template>
