<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref } from 'vue';
import {
    ArrowLeft, Trash2, RotateCcw, Briefcase, FileText, Star,
    Mail, Clock, AlertTriangle, CheckSquare, Square, X, RotateCcwIcon
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import { useToast } from '@/composables/useToast';

const { t } = useI18n();
const toast = useToast();

const props = defineProps({
    items: Object,
    tab: String,
    counts: Object,
});

const selectedIds = ref([]);
const showEmptyAllConfirm = ref(false);
const showForceDeleteConfirm = ref(false);
const itemToDelete = ref(null);
const deleteType = ref('');

const tabs = [
    { key: 'all', label: 'All', icon: Trash2 },
    { key: 'projects', label: 'Projects', icon: Briefcase },
    { key: 'posts', label: 'Posts', icon: FileText },
    { key: 'testimonials', label: 'Testimonials', icon: Star },
    { key: 'messages', label: 'Messages', icon: Mail },
];

const switchTab = (tab) => {
    selectedIds.value = [];
    router.get(route('trash.index'), { tab }, { preserveState: true, replace: true });
};

const restoreItem = (type, id) => {
    router.post(route('trash.restore', { type, id }), {}, {
        onSuccess: () => toast.success('Item restored successfully.'),
    });
};

const confirmForceDelete = (type, id) => {
    itemToDelete.value = { type, id };
    showForceDeleteConfirm.value = true;
};

const doForceDelete = () => {
    if (itemToDelete.value) {
        router.delete(route('trash.forceDelete', {
            type: itemToDelete.value.type,
            id: itemToDelete.value.id,
        }), {
            onSuccess: () => toast.success('Item permanently deleted.'),
        });
    }
    showForceDeleteConfirm.value = false;
    itemToDelete.value = null;
};

const toggleSelect = (id) => {
    const idx = selectedIds.value.indexOf(id);
    if (idx > -1) selectedIds.value.splice(idx, 1);
    else selectedIds.value.push(id);
};

const selectAll = () => {
    if (!props.items?.data) return;
    if (selectedIds.value.length === props.items.data.length) {
        selectedIds.value = [];
    } else {
        selectedIds.value = props.items.data.map(i => i.id);
    }
};

const bulkForceDelete = () => {
    if (selectedIds.value.length === 0) return;
    router.post(route('trash.forceDeleteMultiple'), {
        type: props.tab === 'all' ? 'all' : props.tab,
        ids: selectedIds.value,
    }, {
        onSuccess: () => {
            selectedIds.value = [];
            toast.success('Selected items permanently deleted.');
        },
    });
};

const confirmEmptyAll = () => {
    showEmptyAllConfirm.value = true;
};

const doEmptyAll = () => {
    router.post(route('trash.emptyAll'), {}, {
        onSuccess: () => {
            toast.success('Trash emptied successfully.');
            showEmptyAllConfirm.value = false;
        },
    });
};

const formatDate = (date) => {
    if (!date) return '—';
    return new Date(date).toLocaleDateString('en-US', {
        year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit',
    });
};

const getModelLabel = (item) => {
    if (item.name) return item.name; // Project
    if (item.title) return item.title; // Post
    if (item.author_name) return item.author_name; // Testimonial
    if (item.email) return `${item.name} — ${item.email}`; // ContactMessage
    return 'Unknown';
};

const getModelType = (item) => {
    if (item.slug !== undefined) return 'posts';
    if (item.author_name !== undefined) return 'testimonials';
    if (item.message !== undefined) return 'messages';
    return 'projects';
};

const getModelIcon = (type) => {
    return { projects: Briefcase, posts: FileText, testimonials: Star, messages: Mail }[type] || Trash2;
};

const getModelTypeLabel = (type) => {
    return { projects: 'Project', posts: 'Post', testimonials: 'Testimonial', messages: 'Message' }[type] || type;
};
</script>

<template>
    <Head :title="t('trash.title') || 'Trash'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <ArrowLeft class="w-4 h-4" />
                        </Link>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                            {{ t('trash.title') || 'Trash' }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-3 ml-14">
                        <div class="h-0.5 w-8 bg-rose-500 rounded-full"></div>
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">
                            {{ counts.all }} {{ counts.all === 1 ? 'item' : 'items' }} in trash
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <Button
                        v-if="counts.all > 0"
                        variant="outline"
                        @click="confirmEmptyAll"
                        class="rounded-xl border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-800 dark:text-rose-400 dark:hover:bg-rose-950/30"
                    >
                        <Trash2 class="w-4 h-4 mr-2" />
                        Empty All
                    </Button>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Tabs -->
            <div class="flex flex-wrap gap-2 bg-white/50 dark:bg-slate-900/50 backdrop-blur-xl border border-slate-200 dark:border-slate-800 p-3 rounded-[28px]">
                <button
                    v-for="tabItem in tabs"
                    :key="tabItem.key"
                    @click="switchTab(tabItem.key)"
                    :class="[
                        'flex items-center gap-2 px-4 py-2.5 rounded-2xl text-xs font-bold uppercase tracking-widest transition-all border',
                        tab === tabItem.key
                            ? 'bg-rose-600 text-white border-rose-600 shadow-lg shadow-rose-600/20'
                            : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-rose-300 text-slate-600 dark:text-slate-400'
                    ]"
                >
                    <component :is="tabItem.icon" class="w-3.5 h-3.5" />
                    {{ tabItem.label }}
                    <span
                        v-if="counts[tabItem.key] > 0"
                        :class="[
                            'px-1.5 py-0.5 rounded-full text-[9px] font-bold min-w-[18px] text-center',
                            tab === tabItem.key ? 'bg-white/20' : 'bg-slate-100 dark:bg-slate-800'
                        ]"
                    >{{ counts[tabItem.key] }}</span>
                </button>
            </div>

            <!-- Bulk Actions -->
            <div v-if="selectedIds.length > 0" class="flex items-center gap-3 bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/50 p-4 rounded-2xl">
                <CheckSquare class="w-4 h-4 text-rose-500" />
                <span class="text-xs font-bold text-rose-600 dark:text-rose-400">{{ selectedIds.length }} selected</span>
                <div class="flex-1"></div>
                <Button variant="ghost" size="sm" @click="selectedIds = []" class="rounded-xl text-xs">
                    <X class="w-3 h-3 mr-1" /> Clear
                </Button>
                <Button variant="destructive" size="sm" @click="bulkForceDelete" class="rounded-xl text-xs">
                    <Trash2 class="w-3 h-3 mr-1" /> Delete Permanently
                </Button>
            </div>

            <!-- Empty State -->
            <div v-if="!items || items.data.length === 0" class="text-center py-20 bg-white/50 dark:bg-slate-900/30 border-2 border-dashed border-slate-200 dark:border-slate-800 rounded-[3rem]">
                <div class="w-20 h-20 bg-emerald-50 dark:bg-emerald-900/20 rounded-3xl flex items-center justify-center mx-auto mb-6 border border-emerald-100 dark:border-emerald-800/30">
                    <CheckSquare class="w-10 h-10 text-emerald-400" />
                </div>
                <h3 class="text-xl font-bold uppercase tracking-tight text-slate-400 dark:text-slate-500">
                    Trash is empty
                </h3>
                <p class="text-xs font-medium text-slate-400 uppercase tracking-[0.15em] mt-2">
                    Deleted items will appear here for 30 days before permanent removal.
                </p>
            </div>

            <!-- Items List -->
            <div v-else class="space-y-3">
                <div
                    v-for="item in items.data"
                    :key="item.id"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-5 hover:shadow-lg transition-all group"
                >
                    <div class="flex items-start gap-4">
                        <!-- Checkbox -->
                        <button @click="toggleSelect(item.id)" class="mt-1 shrink-0">
                            <CheckSquare v-if="selectedIds.includes(item.id)" class="w-4 h-4 text-indigo-600" />
                            <Square v-else class="w-4 h-4 text-slate-300 dark:text-slate-600" />
                        </button>

                        <!-- Type Icon -->
                        <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0">
                            <component :is="getModelIcon(getModelType(item))" class="w-5 h-5 text-slate-400" />
                        </div>

                        <!-- Content -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-1">
                                <span class="px-2 py-0.5 bg-slate-100 dark:bg-slate-800 text-slate-500 text-[9px] font-bold rounded-lg uppercase tracking-widest">
                                    {{ getModelTypeLabel(getModelType(item)) }}
                                </span>
                                <span class="text-[10px] text-slate-400">
                                    Deleted {{ formatDate(item.deleted_at) }}
                                </span>
                            </div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white truncate">
                                {{ getModelLabel(item) }}
                            </h4>
                            <p v-if="item.excerpt || item.desc || item.message" class="text-xs text-slate-400 mt-1 line-clamp-1">
                                {{ item.excerpt || item.desc || item.message }}
                            </p>
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                @click="restoreItem(getModelType(item), item.id)"
                                class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 text-[10px] font-bold uppercase tracking-widest hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors border border-emerald-100 dark:border-emerald-800/30"
                                title="Restore"
                            >
                                <RotateCcw class="w-3 h-3" />
                                Restore
                            </button>
                            <button
                                @click="confirmForceDelete(getModelType(item), item.id)"
                                class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-rose-50 dark:bg-rose-900/20 text-rose-600 dark:text-rose-400 text-[10px] font-bold uppercase tracking-widest hover:bg-rose-100 dark:hover:bg-rose-900/40 transition-colors border border-rose-100 dark:border-rose-800/30"
                                title="Delete Permanently"
                            >
                                <Trash2 class="w-3 h-3" />
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="items && items.last_page > 1" class="flex items-center justify-center gap-2 pt-4">
                <Button
                    v-for="page in items.last_page"
                    :key="page"
                    @click="router.get(route('trash.index', { tab, page }))"
                    :class="[
                        'w-8 h-8 rounded-lg text-xs font-bold transition-all',
                        page === items.current_page ? 'bg-rose-600 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'
                    ]"
                >
                    {{ page }}
                </Button>
            </div>
        </div>

        <!-- Confirm Dialogs -->
        <ConfirmDialog
            :open="showForceDeleteConfirm"
            @update:open="showForceDeleteConfirm = $event"
            title="Delete Permanently?"
            description="This item will be permanently removed and cannot be recovered."
            confirm-text="Delete Forever"
            cancel-text="Cancel"
            variant="danger"
            @confirm="doForceDelete"
        />

        <ConfirmDialog
            :open="showEmptyAllConfirm"
            @update:open="showEmptyAllConfirm = $event"
            title="Empty entire trash?"
            :description="`This will permanently delete all ${counts.all} items in the trash. This action cannot be undone.`"
            confirm-text="Empty Trash"
            cancel-text="Cancel"
            variant="danger"
            @confirm="doEmptyAll"
        />
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
