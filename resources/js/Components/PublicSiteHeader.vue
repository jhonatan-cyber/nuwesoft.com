<script setup>
import { Link } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { Menu, X, Search } from 'lucide-vue-next';
import { router } from '@inertiajs/vue3';
import ThemeSwitcher from '@/Components/ThemeSwitcher.vue';
import LanguageSwitcher from '@/Components/LanguageSwitcher.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Button } from '@/Components/ui/button';

const { t } = useI18n();

const navigation = [
    { href: 'about', key: 'about_nav' },
    { href: 'servicios', key: 'services' },
    { href: 'portafolio', key: 'portfolio' },
    { href: 'blog', key: 'blog_nav' },
    { href: 'contacto', key: 'contact' },
];

const isMenuOpen = ref(false);

const searchOpen = ref(false);
const searchQuery = ref('');
const searchResults = ref({ projects: [], technologies: [], posts: [] });
const searchTimeout = ref(null);

const openSearch = () => {
    searchOpen.value = true;
    searchQuery.value = '';
    searchResults.value = { projects: [], technologies: [], posts: [] };
};

const closeSearch = () => {
    searchOpen.value = false;
};

const performSearch = () => {
    clearTimeout(searchTimeout.value);
    if (searchQuery.value.length < 2) {
        searchResults.value = { projects: [], technologies: [], posts: [] };
        return;
    }
    searchTimeout.value = setTimeout(async () => {
        try {
            const res = await fetch(route('api.search') + '?q=' + encodeURIComponent(searchQuery.value));
            searchResults.value = await res.json();
        } catch (e) { /* ignore */ }
    }, 300);
};

const closeMenu = () => {
    isMenuOpen.value = false;
    document.body.style.overflow = '';
};

const toggleMenu = () => {
    isMenuOpen.value = !isMenuOpen.value;
    document.body.style.overflow = isMenuOpen.value ? 'hidden' : '';
};

onUnmounted(() => {
    document.body.style.overflow = '';
});
</script>

<template>
    <nav class="fixed top-0 z-40 w-full border-b-4 border-black bg-white/95 backdrop-blur-md dark:border-white dark:bg-black/95">
        <div class="mx-auto max-w-[1400px] px-6">
            <div class="flex h-20 items-center justify-between">
                <Link href="/" class="group flex items-center space-x-3">
                    <div class="border-4 border-black bg-white px-3 pb-2 pt-4 shadow-brutalist transition-transform group-hover:-rotate-3 dark:border-white dark:bg-zinc-950 dark:shadow-brutalist-white">
                        <ApplicationLogo class="w-32 md:w-36" />
                    </div>
                </Link>

                <div class="hidden items-center space-x-8 text-black dark:text-white md:flex">
                    <Link
                        v-for="item in navigation"
                        :key="item.key"
                        :href="route(item.href)"
                        class="text-sm font-black uppercase tracking-widest decoration-brutalist-pink decoration-4 underline-offset-8 transition-all hover:underline"
                        :class="route().current(item.href) ? 'text-brutalist-pink' : ''"
                    >
                        {{ t(item.key) }}
                    </Link>

                    <button @click="openSearch" class="flex items-center gap-2 p-2 border-4 border-black dark:border-white hover:bg-brutalist-yellow transition-colors">
                        <Search class="w-5 h-5" />
                        <kbd class="hidden lg:inline text-[9px] font-bold bg-black/10 dark:bg-white/10 px-1.5 py-0.5 rounded">⌘K</kbd>
                    </button>
                    <ThemeSwitcher />
                    <LanguageSwitcher />

                    <Button as-child class="rounded-none border-4 border-black bg-brutalist-blue font-black text-black shadow-brutalist transition-all hover:translate-x-[4px] hover:translate-y-[4px] hover:shadow-brutalist-hover dark:border-white dark:shadow-brutalist-white">
                        <Link :href="route('login')">
                            {{ t('dashboard') }}
                        </Link>
                    </Button>
                </div>

                <div class="flex items-center space-x-4 md:hidden">
                    <ThemeSwitcher />
                    <LanguageSwitcher />
                    <button
                        type="button"
                        @click="toggleMenu"
                        class="border-4 border-black bg-brutalist-yellow p-2 text-black shadow-[4px_4px_0px_rgba(0,0,0,1)] transition-all active:translate-x-[4px] active:translate-y-[4px] active:shadow-none dark:border-white dark:bg-zinc-800 dark:text-white"
                    >
                        <Menu v-if="!isMenuOpen" class="h-8 w-8" />
                        <X v-else class="h-8 w-8" />
                    </button>
                </div>
            </div>
        </div>

        <transition name="menu-fade">
            <div v-if="isMenuOpen" class="fixed inset-0 z-50 flex flex-col border-t-8 border-black bg-brutalist-pink p-8 dark:border-white dark:bg-zinc-900 md:hidden">
                <div class="mb-16 flex items-center justify-between">
                    <Link href="/" class="group flex items-center space-x-3" @click="closeMenu">
                        <div class="border-4 border-black bg-white px-3 pb-2 pt-4 shadow-brutalist dark:border-white dark:bg-zinc-950 dark:shadow-brutalist-white">
                            <ApplicationLogo class="w-32" />
                        </div>
                    </Link>

                    <button
                        type="button"
                        @click="closeMenu"
                        class="border-4 border-black bg-white p-2 text-black shadow-[4px_4px_0px_rgba(0,0,0,1)] dark:border-white dark:bg-zinc-800 dark:text-white"
                    >
                        <X class="h-8 w-8" />
                    </button>
                </div>

                <div class="flex flex-grow flex-col space-y-8">
                    <Link
                        v-for="item in navigation"
                        :key="item.key"
                        :href="route(item.href)"
                        @click="closeMenu"
                        class="border-l-8 border-black px-4 py-2 text-5xl font-black uppercase italic tracking-tighter text-black transition-colors hover:bg-brutalist-yellow dark:border-white dark:text-white"
                        :class="route().current(item.href) ? 'bg-brutalist-yellow text-black dark:text-black' : ''"
                    >
                        {{ t(item.key) }}
                    </Link>
                    <Link
                        :href="route('login')"
                        @click="closeMenu"
                        class="border-l-8 border-black px-4 py-2 text-5xl font-black uppercase italic tracking-tighter text-black transition-colors hover:bg-brutalist-blue dark:border-white dark:text-white"
                    >
                        {{ t('dashboard') }}
                    </Link>
                </div>

                <div class="mt-auto grid grid-cols-2 gap-4 border-t-4 border-black pt-8 dark:border-white">
                    <ThemeSwitcher class="h-16 w-full border-4 border-black bg-white dark:border-white dark:bg-zinc-950" />
                    <LanguageSwitcher class="h-16 w-full border-4 border-black bg-white dark:border-white dark:bg-zinc-950" />
                </div>
            </div>
        </transition>
    </nav>

    <!-- Search Overlay -->
    <teleport to="body">
        <transition name="menu-fade">
            <div v-if="searchOpen" class="fixed inset-0 z-[60] flex items-start justify-center bg-black/60 backdrop-blur-sm pt-32 px-6" @click.self="closeSearch">
                <div class="w-full max-w-2xl bg-white dark:bg-zinc-950 border-4 border-black dark:border-white shadow-brutalist dark:shadow-brutalist-white">
                    <div class="flex items-center border-b-4 border-black dark:border-white">
                        <Search class="w-5 h-5 ml-4 text-black/40 dark:text-white/40" />
                        <input
                            v-model="searchQuery"
                            @input="performSearch"
                            autofocus
                            placeholder="Search projects, technologies, posts..."
                            class="flex-1 px-4 py-4 bg-transparent text-lg font-bold text-black dark:text-white placeholder-black/30 dark:placeholder-white/30 focus:outline-none"
                        />
                        <button @click="closeSearch" class="p-4 hover:bg-brutalist-yellow transition-colors">
                            <X class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="max-h-[60vh] overflow-y-auto p-4 space-y-4" v-if="searchQuery.length >= 2">
                        <!-- Projects -->
                        <div v-if="searchResults.projects.length">
                            <p class="text-[10px] font-black uppercase tracking-widest text-black/40 dark:text-white/40 mb-2">Projects</p>
                            <div v-for="p in searchResults.projects" :key="p.id" @click="router.visit('/portafolio'); closeSearch()" class="flex items-center gap-3 p-3 rounded-xl hover:bg-brutalist-yellow/10 cursor-pointer transition-colors">
                                <div class="w-8 h-8 rounded bg-brutalist-blue flex items-center justify-center text-white text-xs font-bold">{{ p.name.charAt(0) }}</div>
                                <div>
                                    <p class="text-sm font-bold text-black dark:text-white">{{ p.name }}</p>
                                    <p class="text-[10px] text-black/40 dark:text-white/40 uppercase">{{ p.category }}</p>
                                </div>
                            </div>
                        </div>
                        <!-- Technologies -->
                        <div v-if="searchResults.technologies.length">
                            <p class="text-[10px] font-black uppercase tracking-widest text-black/40 dark:text-white/40 mb-2">Technologies</p>
                            <div v-for="t in searchResults.technologies" :key="t.id" class="flex items-center gap-3 p-3 rounded-xl hover:bg-brutalist-yellow/10 cursor-pointer transition-colors">
                                <div class="w-8 h-8 rounded bg-brutalist-pink flex items-center justify-center text-white text-xs font-bold">{{ t.name.charAt(0) }}</div>
                                <div>
                                    <p class="text-sm font-bold text-black dark:text-white">{{ t.name }}</p>
                                    <p class="text-[10px] text-black/40 dark:text-white/40 uppercase">{{ t.category }}</p>
                                </div>
                            </div>
                        </div>
                        <!-- Posts -->
                        <div v-if="searchResults.posts.length">
                            <p class="text-[10px] font-black uppercase tracking-widest text-black/40 dark:text-white/40 mb-2">Blog Posts</p>
                            <div v-for="post in searchResults.posts" :key="post.id" @click="router.visit('/blog/' + post.slug); closeSearch()" class="flex items-center gap-3 p-3 rounded-xl hover:bg-brutalist-yellow/10 cursor-pointer transition-colors">
                                <div class="w-8 h-8 rounded bg-brutalist-yellow flex items-center justify-center text-black text-xs font-bold">{{ post.title.charAt(0) }}</div>
                                <div>
                                    <p class="text-sm font-bold text-black dark:text-white">{{ post.title }}</p>
                                    <p class="text-[10px] text-black/40 dark:text-white/40 uppercase">{{ post.category }}</p>
                                </div>
                            </div>
                        </div>
                        <!-- No results -->
                        <div v-if="!searchResults.projects.length && !searchResults.technologies.length && !searchResults.posts.length" class="text-center py-8">
                            <p class="text-sm font-bold text-black/30 dark:text-white/30 uppercase">No results found</p>
                        </div>
                    </div>
                    <div v-else class="p-8 text-center">
                        <p class="text-sm font-bold text-black/20 dark:text-white/20 uppercase">Type to search...</p>
                    </div>
                </div>
            </div>
        </transition>
    </teleport>
</template>

<style scoped>
.menu-fade-enter-active,
.menu-fade-leave-active {
    transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}

.menu-fade-enter-from,
.menu-fade-leave-to {
    opacity: 0;
    transform: translateY(-1rem);
}
</style>
