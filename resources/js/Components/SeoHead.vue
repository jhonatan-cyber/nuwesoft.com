<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';

/**
 * SEO por página: <title>, meta description y Open Graph / Twitter cards.
 * El title entra en el callback de Inertia (se le añade " - NUWESOFT").
 */
const props = defineProps({
    title: { type: String, required: true },
    description: { type: String, required: true },
    image: { type: String, default: '/apple-touch-icon.png' },
    type: { type: String, default: 'website' },
});

const { locale } = useI18n();

const siteName = 'NUWESOFT';

const ogLocale = computed(() => (locale.value === 'es' ? 'es_ES' : 'en_US'));

const origin = computed(() =>
    typeof window !== 'undefined' ? window.location.origin : '',
);

const path = computed(() =>
    typeof window !== 'undefined' ? window.location.pathname : '/',
);

const url = computed(() => origin.value + path.value);

const imageUrl = computed(() =>
    props.image.startsWith('http') ? props.image : origin.value + props.image,
);
</script>

<template>
    <Head>
        <title>{{ title }}</title>
        <meta name="description" :content="description" />
        <meta property="og:title" :content="title" />
        <meta property="og:description" :content="description" />
        <meta property="og:type" :content="type" />
        <meta property="og:url" :content="url" />
        <meta property="og:image" :content="imageUrl" />
        <meta property="og:site_name" :content="siteName" />
        <meta property="og:locale" :content="ogLocale" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="title" />
        <meta name="twitter:description" :content="description" />
        <meta name="twitter:image" :content="imageUrl" />
    </Head>
</template>
