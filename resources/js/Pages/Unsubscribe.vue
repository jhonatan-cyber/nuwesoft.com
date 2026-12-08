<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref, onMounted } from 'vue';
import PublicGridBackground from '@/Components/PublicGridBackground.vue';
import PublicSiteHeader from '@/Components/PublicSiteHeader.vue';
import PublicSiteFooter from '@/Components/PublicSiteFooter.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { ArrowLeft, CheckCircle } from 'lucide-vue-next';

const { t } = useI18n();

const props = defineProps({
    email: String,
});

const isVisible = ref(false);
onMounted(() => { isVisible.value = true; });
</script>

<template>
    <Head :title="'Unsubscribed | NUWESOFT'" />

    <div class="min-h-screen overflow-x-hidden bg-white font-sans text-black selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
        <PublicGridBackground />
        <PublicSiteHeader />

        <main class="relative pt-48 pb-32 px-6">
            <div class="max-w-2xl mx-auto relative z-10 text-center">
                <div :class="['transition-all duration-700 transform', isVisible ? 'translate-y-0 opacity-100' : 'translate-y-12 opacity-0']">
                    <div class="mb-12 flex justify-center">
                        <div class="w-20 h-20 border-4 border-brutalist-yellow bg-brutalist-yellow/10 flex items-center justify-center">
                            <CheckCircle class="w-10 h-10 text-brutalist-yellow" />
                        </div>
                    </div>

                    <h1 class="text-5xl md:text-7xl font-display font-black uppercase italic leading-[0.85] tracking-tighter mb-8">
                        UNSUBSCRIBED
                    </h1>

                    <p class="text-xl font-black uppercase italic mb-4">
                        You've been removed from our newsletter.
                    </p>
                    <p v-if="email" class="text-sm font-bold text-black/50 dark:text-white/50 mb-12">
                        {{ email }}
                    </p>

                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                        <Link :href="route('blog')">
                            <Button class="rounded-none border-4 border-black bg-black px-8 py-5 text-lg font-black text-white shadow-brutalist hover:translate-x-1 hover:translate-y-1 transition-all dark:border-white dark:bg-white dark:text-black">
                                <ArrowLeft class="w-5 h-5 mr-3" /> BACK TO BLOG
                            </Button>
                        </Link>
                        <Link :href="route('home')">
                            <Button variant="outline" class="rounded-none border-4 border-black px-8 py-5 text-lg font-black shadow-brutalist hover:translate-x-1 hover:translate-y-1 transition-all dark:border-white">
                                HOME
                            </Button>
                        </Link>
                    </div>
                </div>
            </div>
        </main>

        <PublicSiteFooter />
    </div>
</template>

<style>
.font-display { font-family: 'Space Grotesk', sans-serif; }
body { @apply bg-white dark:bg-black transition-colors duration-500; }
</style>
