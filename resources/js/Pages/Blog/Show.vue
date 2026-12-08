<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import PublicGridBackground from '@/Components/PublicGridBackground.vue';
import PublicSiteHeader from '@/Components/PublicSiteHeader.vue';
import PublicSiteFooter from '@/Components/PublicSiteFooter.vue';
import ToastContainer from '@/Components/ToastContainer.vue';
import { Badge } from '@/Components/ui/badge';
import { Button } from '@/Components/ui/button';
import { Calendar, Eye, ArrowLeft, Share2 } from 'lucide-vue-next';
import { useToast } from '@/composables/useToast';

const { t } = useI18n();

const props = defineProps({
    post: Object,
});

const isVisible = ref(false);
onMounted(() => { isVisible.value = true; });

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
};

const toast = useToast();

const sharePost = () => {
    if (navigator.share) {
        navigator.share({ title: props.post.title, url: window.location.href });
    } else {
        navigator.clipboard.writeText(window.location.href);
        toast.success('Link copied to clipboard!');
    }
};
</script>

<template>
    <Head :title="`${post.title} | NUWESOFT Blog`">
        <meta name="description" :content="post.excerpt || post.title" />
        <meta property="og:title" :content="`${post.title} | NUWESOFT Blog`" />
        <meta property="og:description" :content="post.excerpt || post.title" />
        <meta property="og:type" content="article" />
        <meta property="og:url" :content="url(`/blog/${post.slug}`)" />
        <meta v-if="post.cover_image" property="og:image" :content="post.cover_image" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" :content="post.title" />
        <meta name="twitter:description" :content="post.excerpt || post.title" />
        <meta v-if="post.cover_image" name="twitter:image" :content="post.cover_image" />
    </Head>

    <div class="min-h-screen overflow-x-hidden bg-white font-sans text-black selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
        <ToastContainer />
        <PublicGridBackground />
        <PublicSiteHeader />

        <main class="relative pt-48 pb-32 px-6">
            <div class="max-w-4xl mx-auto relative z-10">
                <!-- Back -->
                <Link :href="route('blog')" class="inline-flex items-center gap-2 text-sm font-black uppercase tracking-widest mb-12 hover:text-brutalist-pink transition-colors">
                    <ArrowLeft class="w-4 h-4" /> {{ t('blog.back') }}
                </Link>                    <!-- Cover Image Hero -->
                    <div v-if="post.cover_image" class="mb-12 -mx-6 md:-mx-12">
                        <img
                            :src="post.cover_image"
                            :alt="post.title"
                            class="w-full h-[400px] object-cover border-4 border-black dark:border-white shadow-brutalist dark:shadow-brutalist-white"
                        />
                    </div>

                    <!-- Meta -->
                    <div :class="['transition-all duration-700 transform', isVisible ? 'translate-y-0 opacity-100' : 'translate-y-12 opacity-0']">
                    <div class="flex items-center gap-3 mb-6">
                        <span class="px-3 py-1 bg-brutalist-pink text-white text-[10px] font-black uppercase tracking-widest border-2 border-black">{{ post.category }}</span>
                        <span v-if="post.is_featured" class="px-3 py-1 bg-brutalist-yellow text-black text-[10px] font-black uppercase tracking-widest border-2 border-black">★ FEATURED</span>
                    </div>

                    <h1 class="text-5xl md:text-7xl font-display font-black uppercase italic leading-[0.85] tracking-tighter mb-8">
                        {{ post.title }}
                    </h1>

                    <div class="flex items-center gap-6 mb-12 pb-8 border-b-4 border-black dark:border-white text-[11px] font-black uppercase tracking-widest text-black/50 dark:text-white/50">
                        <span class="flex items-center gap-2"><Calendar class="w-4 h-4" /> {{ formatDate(post.created_at) }}</span>
                        <span class="flex items-center gap-2"><Eye class="w-4 h-4" /> {{ post.views_count }} {{ t('blog.views') }}</span>
                        <button @click="sharePost" class="flex items-center gap-2 hover:text-brutalist-pink transition-colors"><Share2 class="w-4 h-4" /> {{ t('blog.share') }}</button>
                    </div>

                    <!-- Excerpt -->
                    <div v-if="post.excerpt" class="border-l-8 border-brutalist-yellow pl-6 mb-12">
                        <p class="text-xl font-black uppercase italic leading-tight text-black/80 dark:text-white/80">
                            {{ post.excerpt }}
                        </p>
                    </div>

                    <!-- Content -->
                    <article class="prose prose-lg prose-black dark:prose-invert max-w-none
                        prose-headings:font-black prose-headings:uppercase prose-headings:italic
                        prose-h2:text-3xl prose-h2:mt-12 prose-h2:mb-6
                        prose-h3:text-2xl prose-h3:mt-8 prose-h3:mb-4
                        prose-p:text-base prose-p:font-medium prose-p:leading-relaxed
                        prose-a:text-brutalist-pink prose-a:no-underline hover:prose-a:underline
                        prose-code:bg-black/5 prose-code:dark:bg-white/10 prose-code:px-2 prose-code:py-0.5 prose-code:rounded-none prose-code:border prose-code:border-black/20
                        prose-pre:border-4 prose-pre:border-black prose-pre:dark:border-white prose-pre:bg-black prose-pre:text-white prose-pre:shadow-brutalist
                        prose-img:border-4 prose-img:border-black prose-img:dark:border-white prose-img:shadow-brutalist
                        prose-li:font-medium prose-strong:font-black
                        border-4 border-black dark:border-white p-8 md:p-12 shadow-brutalist dark:shadow-brutalist-white">
                        <div v-html="post.content"></div>
                    </article>

                    <!-- Back -->
                    <div class="mt-16 pt-8 border-t-4 border-black dark:border-white">
                        <Button as-child class="rounded-none border-4 border-black bg-black px-8 py-5 text-lg font-black text-white shadow-brutalist hover:translate-x-1 hover:translate-y-1 transition-all dark:border-white dark:bg-white dark:text-black">
                            <Link :href="route('blog')">
                                <ArrowLeft class="w-5 h-5 mr-3" /> {{ t('blog.back_to_blog') }}
                            </Link>
                        </Button>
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
