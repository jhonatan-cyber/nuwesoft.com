<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import PublicGridBackground from '@/Components/PublicGridBackground.vue';
import PublicSiteHeader from '@/Components/PublicSiteHeader.vue';
import PublicSiteFooter from '@/Components/PublicSiteFooter.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Card, CardContent } from '@/Components/ui/card';
import { 
    Rocket, Shield, Zap, Target, Users, Globe, 
    Award, Heart, ArrowRight, Star, Code2, Building2
} from 'lucide-vue-next';

const { t } = useI18n();

const props = defineProps({
    testimonials: Array,
    technologies: Array,
});

const isVisible = ref(false);
onMounted(() => { isVisible.value = true; });

const teamValues = [
    { icon: Rocket, titleKey: 'about.values.v1.title', descKey: 'about.values.v1.desc', accent: 'bg-brutalist-yellow text-black' },
    { icon: Shield, titleKey: 'about.values.v2.title', descKey: 'about.values.v2.desc', accent: 'bg-brutalist-pink text-white' },
    { icon: Target, titleKey: 'about.values.v3.title', descKey: 'about.values.v3.desc', accent: 'bg-black text-white dark:bg-white dark:text-black' },
    { icon: Zap, titleKey: 'about.values.v4.title', descKey: 'about.values.v4.desc', accent: 'bg-brutalist-blue text-white' },
];

const milestones = [
    { year: '2022', titleKey: 'about.timeline.m1.title', descKey: 'about.timeline.m1.desc' },
    { year: '2023', titleKey: 'about.timeline.m2.title', descKey: 'about.timeline.m2.desc' },
    { year: '2024', titleKey: 'about.timeline.m3.title', descKey: 'about.timeline.m3.desc' },
    { year: '2025', titleKey: 'about.timeline.m4.title', descKey: 'about.timeline.m4.desc' },
    { year: '2026', titleKey: 'about.timeline.m5.title', descKey: 'about.timeline.m5.desc' },
];
</script>

<template>
    <Head :title="t('about.head_title')" />

    <div class="min-h-screen overflow-x-hidden bg-white font-sans text-black selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
        <PublicGridBackground />
        <PublicSiteHeader />

        <main class="relative pt-48 pb-32 px-6">
            <div class="max-w-[1400px] mx-auto relative z-10">
                <!-- Hero -->
                <div :class="['transition-all duration-700 transform mb-24', isVisible ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0']">
                    <div class="grid gap-12 xl:grid-cols-[1.1fr_0.9fr] xl:items-end">
                        <div>
                            <Badge class="mb-8 inline-block rotate-1 border-4 border-black bg-brutalist-yellow px-4 py-2 text-xl font-black text-white">{{ t('about.badge') }}</Badge>
                            <h1 class="mb-10 text-[clamp(3rem,8vw,6.3rem)] font-display font-black uppercase italic leading-[0.8] tracking-tighter">
                                {{ t('about.title1') }} <br/>
                                <span class="ml-[-1rem] bg-brutalist-pink px-4 text-white">{{ t('about.title2') }}</span> <br/>
                                <span class="relative mt-4 inline-block text-white">
                                    <span class="absolute inset-0 -rotate-1 bg-black z-0"></span>
                                    <span class="relative z-10 px-4">{{ t('about.title3') }}</span>
                                </span>
                            </h1>
                            <p class="max-w-3xl border-l-8 border-black pl-6 text-2xl font-black uppercase italic leading-tight dark:border-white">
                                {{ t('about.subtitle') }}
                            </p>
                        </div>
                        <div class="space-y-6">
                            <div class="border-4 border-black bg-white p-8 shadow-brutalist dark:border-white dark:bg-zinc-950 dark:shadow-brutalist-white">
                                <p class="text-sm font-black uppercase tracking-[0.28em] text-brutalist-pink">{{ t('about.lead_label') }}</p>
                                <p class="mt-4 text-xl font-black uppercase leading-tight md:text-2xl">{{ t('about.lead_text') }}</p>
                            </div>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div v-for="(stat, i) in [{ value: '100%', label: 'REMOTE' }, { value: '24/7', label: 'GLOBAL' }, { value: '∞', label: 'IMPACT' }]" :key="i" class="border-4 border-black bg-brutalist-yellow p-5 text-black shadow-brutalist dark:border-white">
                                    <div class="text-2xl font-display font-black italic leading-none">{{ stat.value }}</div>
                                    <div class="mt-3 text-[11px] font-black uppercase tracking-[0.24em]">{{ stat.label }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Values -->
                <div class="mb-32">
                    <Badge class="bg-brutalist-yellow text-black font-black border-4 border-black px-4 py-2 mb-8 text-xl -rotate-1 inline-block uppercase">{{ t('about.values_badge') }}</Badge>
                    <h2 class="text-[clamp(3rem,8vw,6rem)] font-display font-black uppercase italic leading-[0.8] tracking-tighter mb-16">
                        {{ t('about.values_title1') }} <br/>
                        <span class="text-brutalist-pink">{{ t('about.values_title2') }}</span>
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div v-for="(value, i) in teamValues" :key="i" class="group border-4 border-black dark:border-white bg-white dark:bg-zinc-950 p-8 shadow-brutalist dark:shadow-brutalist-white hover:-translate-y-1 transition-all duration-300">
                            <div class="flex items-start gap-6">
                                <div :class="[value.accent, 'w-16 h-16 border-4 border-black dark:border-white flex items-center justify-center shrink-0 group-hover:scale-110 group-hover:rotate-6 transition-all']">
                                    <component :is="value.icon" class="w-8 h-8" />
                                </div>
                                <div>
                                    <h3 class="text-2xl font-black uppercase leading-none mb-4">{{ t(value.titleKey) }}</h3>
                                    <p class="text-sm font-black uppercase leading-relaxed text-black/70 dark:text-white/70">{{ t(value.descKey) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Timeline -->
                <div class="mb-32">
                    <Badge class="bg-brutalist-blue text-white font-black border-4 border-black px-4 py-2 mb-8 text-xl rotate-1 inline-block uppercase">{{ t('about.timeline_badge') }}</Badge>
                    <h2 class="text-[clamp(3rem,8vw,6rem)] font-display font-black uppercase italic leading-[0.8] tracking-tighter mb-16">
                        {{ t('about.timeline_title1') }} <br/>
                        <span class="text-brutalist-yellow text-black">{{ t('about.timeline_title2') }}</span>
                    </h2>
                    <div class="space-y-8 border-l-8 border-black dark:border-white ml-8">
                        <div v-for="(milestone, i) in milestones" :key="i" class="relative pl-12 group">
                            <div class="absolute -left-[2.3rem] w-8 h-8 border-4 border-black dark:border-white bg-brutalist-yellow flex items-center justify-center group-hover:scale-125 transition-transform">
                                <span class="text-xs font-black">{{ i + 1 }}</span>
                            </div>
                            <div class="border-4 border-black dark:border-white bg-white dark:bg-zinc-950 p-6 shadow-brutalist dark:shadow-brutalist-white group-hover:-translate-y-1 transition-all">
                                <span class="text-[10px] font-black uppercase tracking-widest text-brutalist-pink">{{ milestone.year }}</span>
                                <h3 class="text-xl font-black uppercase mt-2 mb-2">{{ t(milestone.titleKey) }}</h3>
                                <p class="text-sm font-black uppercase leading-relaxed text-black/70 dark:text-white/70">{{ t(milestone.descKey) }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tech Arsenal -->
                <div v-if="technologies && technologies.length" class="mb-32">
                    <Badge class="bg-black text-white dark:bg-white dark:text-black font-black border-4 border-black px-4 py-2 mb-8 text-xl -rotate-1 inline-block uppercase">{{ t('about.arsenal_badge') }}</Badge>
                    <h2 class="text-[clamp(3rem,8vw,5rem)] font-display font-black uppercase italic leading-[0.8] tracking-tighter mb-12">
                        {{ t('about.arsenal_title') }}
                    </h2>
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-3">
                        <div v-for="tech in technologies" :key="tech.id"
                            class="border-4 border-black dark:border-white bg-white dark:bg-black p-3 aspect-square flex flex-col items-center justify-center hover:bg-brutalist-yellow dark:hover:bg-brutalist-yellow transition-all hover:scale-105 hover:-rotate-2 shadow-brutalist dark:shadow-brutalist-white">
                            <img v-if="tech.logo_url" :src="tech.logo_url" :alt="tech.name" class="w-8 h-8 object-contain mb-1 grayscale hover:grayscale-0" />
                            <span class="text-[8px] font-black uppercase tracking-tighter text-center leading-tight">{{ tech.name }}</span>
                        </div>
                    </div>
                </div>

                <!-- Testimonials -->
                <div v-if="testimonials && testimonials.length" class="mb-32">
                    <Badge class="bg-brutalist-pink text-white font-black border-4 border-black px-4 py-2 mb-8 text-xl rotate-1 inline-block uppercase">{{ t('about.testimonials_badge') }}</Badge>
                    <h2 class="text-[clamp(3rem,8vw,5rem)] font-display font-black uppercase italic leading-[0.8] tracking-tighter mb-16">
                        {{ t('about.testimonials_title') }}
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <div v-for="testimonial in testimonials" :key="testimonial.id"
                            class="border-4 border-black dark:border-white bg-white dark:bg-zinc-950 p-8 shadow-brutalist dark:shadow-brutalist-white hover:-translate-y-1 transition-all">
                            <div class="flex gap-1 mb-6">
                                <Star v-for="n in testimonial.rating" :key="n" class="w-4 h-4 fill-brutalist-yellow text-brutalist-yellow" />
                            </div>
                            <p class="text-sm font-black uppercase leading-relaxed mb-8 italic">"{{ testimonial.content }}"</p>
                            <div class="border-t-4 border-black dark:border-white pt-4">
                                <p class="text-base font-black uppercase">{{ testimonial.author_name }}</p>
                                <p class="text-[10px] font-black uppercase tracking-widest text-black/50 dark:text-white/50 mt-1">
                                    {{ testimonial.author_role }}<span v-if="testimonial.author_company"> @ {{ testimonial.author_company }}</span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CTA -->
                <section class="py-32 px-6 -mx-6 bg-black border-y-8 border-brutalist-yellow relative overflow-hidden">
                    <div class="max-w-5xl mx-auto text-center relative z-10">
                        <h2 class="text-5xl md:text-8xl font-display font-black text-white uppercase italic leading-[0.8] mb-12">
                            {{ t('about.cta_title1') }} <br/>
                            <span class="text-brutalist-yellow italic">{{ t('about.cta_title2') }}</span>
                        </h2>
                        <Button as-child class="bg-brutalist-pink text-white font-black border-4 border-black h-auto py-8 px-16 text-3xl shadow-brutalist hover:shadow-brutalist-hover hover:translate-x-[4px] hover:translate-y-[4px] transition-all rounded-none">
                            <Link :href="route('contacto')">
                                {{ t('about.cta_button') }} <ArrowRight class="ml-4 w-8 h-8" />
                            </Link>
                        </Button>
                    </div>
                </section>
            </div>
        </main>

        <PublicSiteFooter />
    </div>
</template>

<style>
.font-display { font-family: 'Space Grotesk', sans-serif; }
body { @apply bg-white dark:bg-black transition-colors duration-500; }
</style>
