<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { useI18n } from 'vue-i18n';
import PublicGridBackground from '@/Components/PublicGridBackground.vue';
import PublicSiteHeader from '@/Components/PublicSiteHeader.vue';
import PublicSiteFooter from '@/Components/PublicSiteFooter.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Calendar, Eye, ArrowRight, Tag } from 'lucide-vue-next';

const { t } = useI18n();

const props = defineProps({
    posts: Object,
});

const isVisible = ref(false);

import { onMounted } from 'vue';
onMounted(() => { isVisible.value = true; });

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
};

const truncate = (str, len) => {
    return str && str.length > len ? str.substring(0, len) + '...' : str;
};
</script>

<template>
    <Head :title="t('blog.head_title')" />

    <div class="min-h-screen overflow-x-hidden bg-white font-sans text-black selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
        <PublicGridBackground />
        <PublicSiteHeader />

        <main class="relative pt-48 pb-32 px-6">
            <div class="max-w-[1400px] mx-auto relative z-10">
                <!-- Header -->
                <div :class="['transition-all duration-700 transform mb-24', isVisible ? 'translate-x-0 opacity-100' : '-translate-x-12 opacity-0']">
                    <Badge class="mb-8 inline-block rotate-1 border-4 border-black bg-brutalist-blue px-4 py-2 text-xl font-black text-white">{{ t('blog.badge') }}</Badge>
                    <h1 class="mb-10 text-[clamp(3rem,8vw,6.3rem)] font-display font-black uppercase italic leading-[0.8] tracking-tighter">
                        {{ t('blog.title1') }} <br/>
                        <span class="ml-[-1rem] bg-brutalist-yellow px-4 text-black">{{ t('blog.title2') }}</span>
                    </h1>
                    <p class="max-w-3xl border-l-8 border-black pl-6 text-2xl font-black uppercase italic leading-tight dark:border-white">
                        {{ t('blog.subtitle') }}
                    </p>
                </div>

                <!-- Posts Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <article
                        v-for="post in posts.data"
                        :key="post.id"
                        class="group relative border-4 border-black bg-white dark:border-white dark:bg-zinc-950 shadow-brutalist dark:shadow-brutalist-white hover:-translate-y-2 hover:shadow-brutalist-hover-lg transition-all duration-300 flex flex-col overflow-hidden"
                    >
                        <!-- Cover Image -->
                        <div v-if="post.cover_image" class="relative overflow-hidden">
                            <img
                                :src="post.cover_image"
                                :alt="post.title"
                                class="w-full h-48 object-cover border-b-4 border-black dark:border-white group-hover:scale-105 transition-transform duration-500"
                                loading="lazy"
                            />
                            <div class="absolute inset-0 bg-gradient-to-t from-black/40 to-transparent"></div>
                        </div>

                        <!-- Category Badge -->
                        <div class="p-8 pb-0">
                            <div class="flex items-center gap-3 mb-4">
                                <span class="px-3 py-1 bg-brutalist-pink text-white text-[10px] font-black uppercase tracking-widest border-2 border-black">
                                    {{ post.category }}
                                </span>
                                <span v-if="post.is_featured" class="px-3 py-1 bg-brutalist-yellow text-black text-[10px] font-black uppercase tracking-widest border-2 border-black">
                                    ★ {{ t('blog.featured') }}
                                </span>
                            </div>
                        </div>

                        <div class="p-8 pt-4 flex-1 flex flex-col">
                            <h2 class="text-2xl font-black uppercase leading-tight mb-4 group-hover:bg-brutalist-yellow group-hover:text-black px-2 inline-block transition-colors text-black dark:text-white">
                                {{ post.title }}
                            </h2>
                            <p class="text-sm font-black uppercase leading-relaxed text-black/70 dark:text-white/70 mb-6 flex-1">
                                {{ truncate(post.excerpt || post.content, 200) }}
                            </p>

                            <div class="flex items-center gap-4 mb-6 text-[10px] font-black uppercase tracking-widest text-black/40 dark:text-white/40">
                                <span class="flex items-center gap-1"><Calendar class="w-3 h-3" /> {{ formatDate(post.created_at) }}</span>
                                <span class="flex items-center gap-1"><Eye class="w-3 h-3" /> {{ post.views_count }}</span>
                            </div>

                            <Link :href="route('blog.show', post.slug)" class="flex items-center justify-between text-sm font-black uppercase tracking-widest hover:text-brutalist-pink transition-colors border-t-4 border-black dark:border-white pt-4">
                                <span>{{ t('blog.read_more') }}</span>
                                <ArrowRight class="w-4 h-4 transition-transform group-hover:translate-x-2" />
                            </Link>
                        </div>
                    </article>
                </div>

                <!-- Empty -->
                <div v-if="posts.data.length === 0" class="text-center py-32">
                    <Tag class="w-12 h-12 text-slate-300 mx-auto mb-4" />
                    <p class="text-sm font-black uppercase tracking-widest text-black/40">{{ t('blog.empty') }}</p>
                </div>

                <!-- Pagination -->
                <div v-if="posts.last_page > 1" class="flex justify-center gap-3 mt-16">
                    <Link
                        v-for="page in posts.last_page"
                        :key="page"
                        :href="route('blog', { page })"
                        class="w-12 h-12 border-4 border-black dark:border-white flex items-center justify-center font-black text-sm transition-all hover:bg-brutalist-yellow hover:text-black"
                        :class="page === posts.current_page ? 'bg-brutalist-yellow text-black' : 'bg-white dark:bg-black'"
                    >
                        {{ page }}
                    </Link>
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
