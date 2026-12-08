<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import SeoHead from '@/Components/SeoHead.vue';
import PublicGridBackground from '@/Components/PublicGridBackground.vue';
import PublicSiteHeader from '@/Components/PublicSiteHeader.vue';
import PublicSiteFooter from '@/Components/PublicSiteFooter.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';

// Página legal compartida: 'privacy' | 'terms' (rutas /privacidad y /terminos).
const props = defineProps({
    doc: { type: String, required: true },
});

const { t } = useI18n();

const isPrivacy = computed(() => props.doc === 'privacy');
const docKey = computed(() => (isPrivacy.value ? 'legal.privacy' : 'legal.terms'));
const seoKey = computed(() => (isPrivacy.value ? 'seo.privacy' : 'seo.terms'));

// Claves planas (convención del proyecto): vue-i18n aquí no resuelve objetos
// intermedios con t(), así que las secciones se ensamblan clave a clave.
const doc = computed(() => ({
    head_title: t(`${docKey.value}.head_title`),
    badge: t(`${docKey.value}.badge`),
    title1: t(`${docKey.value}.title1`),
    title2: t(`${docKey.value}.title2`),
    subtitle: t(`${docKey.value}.subtitle`),
    updated: t(`${docKey.value}.updated`),
}));

// Párrafos por sección (es/en idénticos). Conteos fijos para no sondear claves
// inexistentes con t() — eso dispara warnings de intlify en consola.
const SECTION_PARAGRAPHS = {
    privacy: [2, 3, 2, 2, 2, 2, 1],
    terms: [1, 2, 2, 2, 2, 1, 1, 1],
};

const sections = computed(() => {
    const counts = SECTION_PARAGRAPHS[props.doc] ?? [];
    const base = docKey.value;
    return counts.map((n, i) => ({
        h: t(`${base}.s${i + 1}h`),
        ps: Array.from({ length: n }, (_, j) => t(`${base}.s${i + 1}p${j + 1}`)),
    }));
});
</script>

<template>
    <SeoHead :title="doc.head_title" :description="t(seoKey)" />

    <div class="min-h-screen overflow-x-hidden bg-white font-sans text-black selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
        <PublicGridBackground />
        <PublicSiteHeader />

        <main class="relative px-6 pb-32 pt-48">
            <div class="relative z-10 mx-auto max-w-[1400px]">
                <header class="mb-20 max-w-5xl">
                    <Badge class="mb-8 inline-block -rotate-1 border-4 border-black bg-brutalist-blue px-4 py-2 text-xl font-black text-white">
                        {{ doc.badge }}
                    </Badge>
                    <h1 class="text-[clamp(3rem,8vw,6rem)] font-display font-black uppercase italic leading-[0.85] tracking-tighter">
                        {{ doc.title1 }} <br />
                        <span class="ml-[-1rem] inline-block bg-brutalist-yellow px-4 text-black">{{ doc.title2 }}</span>
                    </h1>
                    <p class="mt-8 max-w-3xl border-l-8 border-black pl-6 text-2xl font-black uppercase italic leading-tight dark:border-white">
                        {{ doc.subtitle }}
                    </p>
                    <p class="mt-6 text-xs font-black uppercase tracking-[0.28em] text-black/50 dark:text-white/50">
                        {{ doc.updated }}
                    </p>
                </header>

                <div class="max-w-4xl space-y-8">
                    <section
                        v-for="section in sections"
                        :key="section.h"
                        class="border-4 border-black bg-white p-8 shadow-brutalist md:p-10 dark:border-white dark:bg-zinc-950 dark:shadow-brutalist-white"
                    >
                        <h2 class="mb-6 inline-block bg-black px-4 py-2 text-xl font-black uppercase italic tracking-wide text-white dark:bg-white dark:text-black">
                            {{ section.h }}
                        </h2>
                        <p
                            v-for="paragraph in section.ps"
                            :key="paragraph"
                            class="mb-5 text-base font-bold uppercase leading-relaxed last:mb-0"
                        >
                            {{ paragraph }}
                        </p>
                    </section>
                </div>

                <div class="mt-20">
                    <Button
                        as-child
                        class="h-auto rounded-none border-4 border-black bg-brutalist-pink px-12 py-6 text-2xl font-black text-white shadow-brutalist transition-all hover:translate-x-[4px] hover:translate-y-[4px] hover:shadow-brutalist-hover dark:border-white"
                    >
                        <Link :href="route('contacto')">
                            {{ t('legal.cta') }} ->
                        </Link>
                    </Button>
                </div>
            </div>
        </main>

        <PublicSiteFooter />
    </div>
</template>

<style>
.font-display { font-family: 'Space Grotesk', sans-serif; }
</style>
