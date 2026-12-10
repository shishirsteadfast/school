<script setup lang="ts">
import { computed } from 'vue';

type SocialPlatform = 'facebook' | 'youtube' | 'whatsapp' | 'instagram' | 'twitter';

const props = withDefaults(
    defineProps<{
        settings: Record<string, unknown>;
        variant?: 'dark-bar' | 'dark-pill' | 'dark-icon' | 'light-pill';
        hideLabelOnMobile?: boolean;
        iconOnly?: boolean;
        fallbackToDefaults?: boolean;
    }>(),
    {
        variant: 'light-pill',
        hideLabelOnMobile: false,
        iconOnly: false,
        fallbackToDefaults: false,
    },
);

const defaultWhatsappUrl = computed(() => {
    const rawPhone = typeof props.settings['school.phone'] === 'string' ? props.settings['school.phone'] : '01717-728779';
    const digits = rawPhone.replace(/\D/g, '');
    if (!digits) {
        return 'https://wa.me/8801717728779';
    }
    const normalized = digits.startsWith('88') ? digits : `88${digits}`;
    return `https://wa.me/${normalized}`;
});

const links = computed(() => {
    const definitions: Array<{ key: string; label: string; platform: SocialPlatform; fallbackUrl: string }> = [
        { key: 'social.facebook_url', label: 'Facebook', platform: 'facebook', fallbackUrl: 'https://facebook.com/barnomalamodelschool' },
        { key: 'social.youtube_url', label: 'YouTube', platform: 'youtube', fallbackUrl: 'https://youtube.com/@barnomalamodelschool' },
        { key: 'social.whatsapp_url', label: 'WhatsApp', platform: 'whatsapp', fallbackUrl: defaultWhatsappUrl.value },
        { key: 'social.instagram_url', label: 'Instagram', platform: 'instagram', fallbackUrl: 'https://instagram.com/barnomalamodelschool' },
        { key: 'social.twitter_url', label: 'X (Twitter)', platform: 'twitter', fallbackUrl: 'https://x.com/barnomalaschool' },
    ];

    const configured = definitions
        .map((def) => ({
            ...def,
            url: typeof props.settings[def.key] === 'string' ? String(props.settings[def.key]).trim() : '',
        }))
        .filter((item) => item.url !== '');

    if (configured.length > 0 || !props.fallbackToDefaults) {
        return configured;
    }

    return definitions.map((def) => ({
        ...def,
        url: def.fallbackUrl,
    }));
});

const itemClasses = computed(() => {
    switch (props.variant) {
        case 'dark-bar':
            return props.iconOnly
                ? 'inline-flex h-6 w-6 items-center justify-center rounded-full bg-white/10 text-primary-100 transition hover:bg-accent-400 hover:text-primary-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-400'
                : 'inline-flex items-center gap-1 text-primary-100 transition hover:text-accent-400';
        case 'dark-icon':
            return 'inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/15 bg-white/10 text-primary-100 transition hover:border-accent-400 hover:bg-accent-400 hover:text-primary-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-400';
        case 'dark-pill':
            return props.iconOnly
                ? 'inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/15 bg-white/10 text-primary-100 transition hover:border-accent-400 hover:bg-accent-400 hover:text-primary-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent-400'
                : 'inline-flex items-center gap-1.5 rounded-full bg-primary-900 px-2.5 py-1 text-xs text-primary-100 transition hover:bg-primary-800 hover:text-accent-400';
        default:
            return 'inline-flex items-center gap-1.5 rounded-lg border border-primary-200 bg-white px-3 py-1.5 text-xs font-semibold text-primary-800 transition hover:bg-primary-50';
    }
});

const iconSizeClass = computed(() => (props.variant === 'dark-bar' ? 'h-3.5 w-3.5' : 'h-4 w-4'));
</script>

<template>
    <div v-if="links.length > 0" class="flex flex-wrap items-center gap-1.5 sm:gap-2">
        <a
            v-for="item in links"
            :key="item.key"
            :href="item.url"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="item.label"
            :title="item.label"
            :class="itemClasses"
        >
            <svg v-if="item.platform === 'facebook'" viewBox="0 0 24 24" :class="[iconSizeClass, 'shrink-0 fill-current']" aria-hidden="true">
                <path d="M13.5 9H16V6h-2.5C11.6 6 10 7.6 10 9.5V11H8v3h2v7h3v-7h2.4l.6-3H13v-1.5c0-.3.2-.5.5-.5Z" />
            </svg>
            <svg v-else-if="item.platform === 'youtube'" viewBox="0 0 24 24" :class="[iconSizeClass, 'shrink-0 fill-current']" aria-hidden="true">
                <path d="M21.6 7.2a2.7 2.7 0 0 0-1.9-1.9C18 4.8 12 4.8 12 4.8s-6 0-7.7.5A2.7 2.7 0 0 0 2.4 7.2 28.4 28.4 0 0 0 2 12a28.4 28.4 0 0 0 .4 4.8 2.7 2.7 0 0 0 1.9 1.9c1.7.5 7.7.5 7.7.5s6 0 7.7-.5a2.7 2.7 0 0 0 1.9-1.9c.3-1.6.4-3.2.4-4.8s-.1-3.2-.4-4.8ZM10 15V9l5.2 3-5.2 3Z" />
            </svg>
            <svg v-else-if="item.platform === 'whatsapp'" viewBox="0 0 24 24" :class="[iconSizeClass, 'shrink-0 fill-current']" aria-hidden="true">
                <path d="M12.04 2a9.9 9.9 0 0 0-8.48 15l-1.13 4.12 4.23-1.1a9.9 9.9 0 1 0 5.38-18.02Zm5.78 13.97c-.24.68-1.4 1.3-1.94 1.38-.5.07-1.14.1-1.84-.12-.42-.14-.97-.32-1.67-.62-2.94-1.27-4.86-4.24-5-4.43-.15-.2-1.2-1.6-1.2-3.04 0-1.45.76-2.16 1.03-2.46.27-.3.59-.37.79-.37h.57c.18 0 .43-.07.67.51.24.59.84 2.04.91 2.19.07.15.12.32.02.52-.1.2-.15.32-.3.5-.15.17-.31.38-.44.51-.15.15-.3.31-.13.61.17.3.76 1.25 1.63 2.02 1.12 1 2.07 1.31 2.37 1.46.3.15.47.13.64-.07.17-.2.74-.86.94-1.16.2-.3.4-.25.67-.15.27.1 1.72.81 2.02.96.3.15.5.22.57.34.07.12.07.7-.17 1.38Z" />
            </svg>
            <svg v-else-if="item.platform === 'instagram'" viewBox="0 0 24 24" :class="[iconSizeClass, 'shrink-0 fill-none stroke-current']" stroke-width="2" aria-hidden="true">
                <rect x="3" y="3" width="18" height="18" rx="5" />
                <circle cx="12" cy="12" r="4" />
                <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" />
            </svg>
            <svg v-else viewBox="0 0 24 24" :class="[iconSizeClass, 'shrink-0 fill-current']" aria-hidden="true">
                <path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24H16.17l-5.21-6.82-5.97 6.82H1.68l7.73-8.84L1.25 2.25H8.08l4.71 6.23 5.45-6.23Zm-1.16 17.52h1.83L7.08 4.13H5.11l11.97 15.64Z" />
            </svg>
            <span v-if="!iconOnly" :class="hideLabelOnMobile ? 'hidden sm:inline' : ''">{{ item.label }}</span>
        </a>
    </div>
</template>
