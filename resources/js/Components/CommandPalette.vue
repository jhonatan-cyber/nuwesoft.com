<script setup>
import { ref, computed, watch, onMounted, onUnmounted, nextTick } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { 
    Search, X, LayoutDashboard, Briefcase, Code2, Mail, FileText, 
    Star, BarChart3, Users, Settings, Home, ExternalLink, CornerDownLeft 
} from 'lucide-vue-next';
import { useFocusTrap } from '@/composables/useFocusTrap';

const page = usePage();
const isOpen = ref(false);
const searchQuery = ref('');
const searchResults = ref({ projects: [], technologies: [], messages: [], posts: [] });
const selectedIndex = ref(0);
const searchInput = ref(null);
const searchTimeout = ref(null);

const actions = [
    { label: 'Dashboard', icon: LayoutDashboard, action: () => router.visit(route('dashboard')), keywords: 'home dashboard panel' },
    { label: 'Projects', icon: Briefcase, action: () => router.visit(route('projects.index')), keywords: 'projects portfolio work' },
    { label: 'Technologies', icon: Code2, action: () => router.visit(route('technologies.index')), keywords: 'tech stack tools' },
    { label: 'Messages', icon: Mail, action: () => router.visit(route('messages.index')), keywords: 'contact inbox email' },
    { label: 'Blog Posts', icon: FileText, action: () => router.visit(route('posts.index')), keywords: 'blog articles content' },
    { label: 'Testimonials', icon: Star, action: () => router.visit(route('testimonials.index')), keywords: 'reviews feedback' },
    { label: 'Analytics', icon: BarChart3, action: () => router.visit(route('analytics.index')), keywords: 'stats charts data' },
    { label: 'Subscribers', icon: Users, action: () => router.visit(route('subscribers.index')), keywords: 'newsletter subscribers' },
    { label: 'Public Site', icon: ExternalLink, action: () => window.open('/', '_blank'), keywords: 'website public' },
];

const allItems = computed(() => {
    const items = [...actions.map(a => ({ ...a, type: 'action' }))];
    
    if (searchQuery.value.length >= 2) {
        searchResults.value.projects?.forEach(p => {
            items.push({ label: p.name, icon: Briefcase, action: () => router.visit(route('projects.index')), type: 'project', meta: p.category });
        });
        searchResults.value.technologies?.forEach(t => {
            items.push({ label: t.name, icon: Code2, action: () => router.visit(route('technologies.index')), type: 'technology', meta: t.category });
        });
        searchResults.value.messages?.forEach(m => {
            items.push({ label: `${m.name} — ${m.email}`, icon: Mail, action: () => router.visit(route('messages.show', m.id)), type: 'message' });
        });
        searchResults.value.posts?.forEach(p => {
            items.push({ label: p.title, icon: FileText, action: () => router.visit(route('blog.show', p.slug)), type: 'post', meta: p.category });
        });
    }
    
    if (searchQuery.value.length >= 2) {
        const q = searchQuery.value.toLowerCase();
        return items.filter(item => 
            item.label.toLowerCase().includes(q) || 
            (item.keywords && item.keywords.includes(q)) ||
            (item.meta && item.meta.toLowerCase().includes(q))
        );
    }
    
    return items;
});

const panelRef = ref(null);
const { activate: trapFocus, deactivate: releaseFocus } = useFocusTrap(panelRef);

const open = async () => {
    isOpen.value = true;
    searchQuery.value = '';
    searchResults.value = { projects: [], technologies: [], messages: [], posts: [] };
    selectedIndex.value = 0;
    await nextTick();
    searchInput.value?.focus();
    trapFocus();
};

const close = () => {
    isOpen.value = false;
    searchQuery.value = '';
    releaseFocus();
};

const performSearch = () => {
    clearTimeout(searchTimeout.value);
    selectedIndex.value = 0;
    if (searchQuery.value.length < 2) {
        searchResults.value = { projects: [], technologies: [], messages: [], posts: [] };
        return;
    }
    searchTimeout.value = setTimeout(async () => {
        try {
            const res = await fetch(route('api.search') + '?q=' + encodeURIComponent(searchQuery.value));
            searchResults.value = await res.json();
        } catch (e) { /* ignore */ }
    }, 200);
};

const selectItem = (item) => {
    item.action();
    close();
};

const handleKeydown = (e) => {
    if (e.key === 'ArrowDown') {
        e.preventDefault();
        selectedIndex.value = Math.min(selectedIndex.value + 1, allItems.value.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        selectedIndex.value = Math.max(selectedIndex.value - 1, 0);
    } else if (e.key === 'Enter' && allItems.value[selectedIndex.value]) {
        selectItem(allItems.value[selectedIndex.value]);
    } else if (e.key === 'Escape') {
        close();
    }
};

// Global keyboard shortcut
const handleGlobalKeydown = (e) => {
    if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
        e.preventDefault();
        if (isOpen.value) close();
        else open();
    }
};

onMounted(() => {
    document.addEventListener('keydown', handleGlobalKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleGlobalKeydown);
});

// Reset selected index when results change
watch(allItems, () => { selectedIndex.value = 0; });
</script>

<template>
    <teleport to="body">
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="isOpen" class="fixed inset-0 z-[90] bg-black/50 backdrop-blur-sm" @click.self="close">
                <div class="flex justify-center pt-[15vh] px-4" role="presentation">
                    <div 
                        ref="panelRef"
                        role="dialog"
                        aria-modal="true"
                        aria-label="Command palette"
                        class="w-full max-w-xl bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl overflow-hidden"
                        @keydown="handleKeydown"
                    >
                        <!-- Search Input -->
                        <div class="flex items-center border-b border-slate-200 dark:border-slate-800 px-4">
                            <Search class="w-5 h-5 text-slate-400 shrink-0" aria-hidden="true" />
                            <input
                                ref="searchInput"
                                v-model="searchQuery"
                                @input="performSearch"
                                placeholder="Search or jump to..."
                                role="combobox"
                                aria-expanded="true"
                                aria-controls="command-palette-results"
                                aria-autocomplete="list"
                                aria-label="Search commands and pages"
                                class="flex-1 px-4 py-4 bg-transparent text-sm font-medium text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none"
                            />
                            <kbd class="hidden sm:inline-flex items-center px-2 py-1 text-[10px] font-bold text-slate-400 bg-slate-100 dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700">ESC</kbd>
                        </div>

                        <!-- Results -->
                        <div id="command-palette-results" role="listbox" aria-label="Search results" class="max-h-[50vh] overflow-y-auto p-2" v-if="allItems.length > 0">
                            <div v-for="(item, index) in allItems" :key="item.label + index" role="option">
                                <!-- Section header -->
                                <div v-if="index === 0 || item.type !== allItems[index - 1]?.type" class="px-3 py-2">
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                                        {{ item.type === 'action' ? 'Quick Actions' : item.type + 's' }}
                                    </p>
                                </div>
                                <button
                                    @click="selectItem(item)"
                                    @mouseenter="selectedIndex = index"
                                    :aria-selected="selectedIndex === index"
                                    role="option"
                                    :class="[
                                        'w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-left transition-colors',
                                        selectedIndex === index 
                                            ? 'bg-slate-100 dark:bg-slate-800' 
                                            : 'hover:bg-slate-50 dark:hover:bg-slate-900'
                                    ]"
                                >
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0">
                                        <component :is="item.icon" class="w-4 h-4 text-slate-500" />
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-medium text-slate-900 dark:text-white truncate">{{ item.label }}</p>
                                        <p v-if="item.meta" class="text-[10px] text-slate-400 uppercase">{{ item.meta }}</p>
                                    </div>
                                    <CornerDownLeft v-if="selectedIndex === index" class="w-3.5 h-3.5 text-slate-400 shrink-0" />
                                </button>
                            </div>
                        </div>

                        <!-- Empty state -->
                        <div v-else class="p-8 text-center">
                            <p class="text-sm font-medium text-slate-400">No results found</p>
                        </div>

                        <!-- Footer -->
                        <div class="border-t border-slate-200 dark:border-slate-800 px-4 py-2.5 flex items-center gap-4">
                            <div class="flex items-center gap-1.5 text-[10px] text-slate-400">
                                <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 font-bold">↑↓</kbd>
                                <span>Navigate</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] text-slate-400">
                                <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 font-bold">↵</kbd>
                                <span>Select</span>
                            </div>
                            <div class="flex items-center gap-1.5 text-[10px] text-slate-400">
                                <kbd class="px-1.5 py-0.5 bg-slate-100 dark:bg-slate-800 rounded border border-slate-200 dark:border-slate-700 font-bold">esc</kbd>
                                <span>Close</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </transition>
    </teleport>
</template>
