<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref, computed } from 'vue';
import { 
    Mail, Search, Eye, EyeOff, Trash2, Filter, 
    ChevronLeft, ChevronRight, MessageSquare, ArrowLeft, Download
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { Input } from '@/Components/ui/input';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
} from '@/Components/ui/dialog';

import EmptyState from '@/Components/EmptyState.vue';

const { t } = useI18n();

const props = defineProps({
    messages: Object,
});

const searchQuery = ref('');
const activeFilter = ref('all');
const selectedIds = ref([]);

const filters = [
    { key: 'all', label: 'ALL' },
    { key: 'unread', label: 'UNREAD' },
    { key: 'read', label: 'READ' },
];

const applyFilter = (filter) => {
    activeFilter.value = filter;
    router.get(route('messages.index'), { filter: filter !== 'all' ? filter : undefined, search: searchQuery.value }, { preserveState: true, replace: true });
};

const applySearch = () => {
    router.get(route('messages.index'), { search: searchQuery.value, filter: activeFilter.value !== 'all' ? activeFilter.value : undefined }, { preserveState: true, replace: true });
};

const toggleSelect = (id) => {
    const idx = selectedIds.value.indexOf(id);
    if (idx > -1) selectedIds.value.splice(idx, 1);
    else selectedIds.value.push(id);
};

const deleteMessage = (id) => {
    router.delete(route('messages.destroy', id));
};

const bulkDelete = () => {
    router.post(route('messages.bulkDelete'), { ids: selectedIds.value });
    selectedIds.value = [];
};

const toggleRead = (id, isRead) => {
    if (isRead) {
        router.patch(route('messages.markAsUnread', id));
    } else {
        router.patch(route('messages.markAsRead', id));
    }
};

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
};

const truncate = (str, len) => {
    return str && str.length > len ? str.substring(0, len) + '...' : str;
};

const exportCSV = () => {
    const headers = ['Name', 'Email', 'Message', 'Read', 'Date'];
    const rows = props.messages.data.map(m => [
        m.name, m.email, m.message?.replace(/"/g, '""'), m.is_read ? 'Yes' : 'No', m.created_at
    ]);
    const csv = [headers, ...rows].map(r => r.map(c => `"${c}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `messages-${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head :title="t('messages.title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <ArrowLeft class="w-4 h-4" />
                        </Link>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                            {{ t('messages.title') }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-3 ml-14">
                        <div class="h-0.5 w-8 bg-rose-500 rounded-full"></div>
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">
                            {{ t('messages.subtitle') }}
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Filters & Search -->
            <div class="flex flex-col sm:flex-row gap-4 items-start sm:items-center justify-between">
                <div class="flex gap-2">
                    <Button
                        v-for="filter in filters"
                        :key="filter.key"
                        @click="applyFilter(filter.key)"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold uppercase tracking-widest transition-all border',
                            activeFilter === filter.key
                                ? 'bg-rose-600 text-white border-rose-600 shadow-lg shadow-rose-600/20'
                                : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-800 hover:border-rose-500'
                        ]"
                    >
                        {{ filter.label }}
                    </Button>
                </div>
                <div class="flex gap-3 items-center">
                    <Button variant="outline" size="sm" @click="exportCSV" class="rounded-xl">
                        <Download class="w-3 h-3 mr-1" /> Export CSV
                    </Button>
                    <div v-if="selectedIds.length > 0" class="flex items-center gap-2">
                        <span class="text-xs font-bold text-slate-500">{{ selectedIds.length }} selected</span>
                        <Dialog>
                            <DialogTrigger as-child>
                                <Button variant="destructive" size="sm" class="rounded-xl">
                                    <Trash2 class="w-3 h-3 mr-1" /> Delete
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogHeader>
                                    <DialogTitle>Delete {{ selectedIds.length }} messages?</DialogTitle>
                                    <DialogDescription>This action cannot be undone.</DialogDescription>
                                </DialogHeader>
                                <DialogFooter>
                                    <Button variant="outline" @click="bulkDelete">Cancel</Button>
                                    <Button @click="bulkDelete" class="bg-rose-600">Delete</Button>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    </div>
                    <form @submit.prevent="applySearch" class="relative">
                        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
                        <Input v-model="searchQuery" :placeholder="t('messages.search_placeholder')" class="pl-10 w-64 rounded-xl" />
                    </form>
                </div>
            </div>

            <!-- Messages List -->
            <div class="space-y-3">
                <div
                    v-for="message in messages.data"
                    :key="message.id"
                    :class="[
                        'bg-white dark:bg-slate-900/50 border rounded-2xl p-5 transition-all hover:shadow-lg group cursor-pointer',
                        message.is_read 
                            ? 'border-slate-200 dark:border-slate-800' 
                            : 'border-rose-200 dark:border-rose-900/30 bg-rose-50/30 dark:bg-rose-950/10'
                    ]"
                >
                    <div class="flex items-start gap-4">
                        <input
                            type="checkbox"
                            :checked="selectedIds.includes(message.id)"
                            @change="toggleSelect(message.id)"
                            class="mt-1 rounded border-slate-300 dark:border-slate-700"
                        />
                        <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0">
                            <Mail class="w-5 h-5 text-rose-600 dark:text-rose-400" />
                        </div>
                        <div class="flex-1 min-w-0" @click="router.get(route('messages.show', message.id))">
                            <div class="flex items-center gap-3 mb-1">
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ message.name }}</h4>
                                <span class="text-xs text-slate-400">&lt;{{ message.email }}&gt;</span>
                                <span v-if="!message.is_read" class="px-2 py-0.5 bg-rose-500 text-white text-[9px] font-bold uppercase rounded-full">NEW</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">{{ formatDate(message.created_at) }}</p>
                            <p class="text-sm text-slate-600 dark:text-slate-300">{{ truncate(message.message, 200) }}</p>
                        </div>
                        <div class="flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity shrink-0">
                            <Button variant="ghost" size="sm" @click.stop="toggleRead(message.id, message.is_read)" class="rounded-xl">
                                <EyeOff v-if="message.is_read" class="w-4 h-4" />
                                <Eye v-else class="w-4 h-4" />
                            </Button>
                            <Dialog>
                                <DialogTrigger as-child>
                                    <Button variant="ghost" size="sm" @click.stop class="rounded-xl text-rose-500 hover:text-rose-600">
                                        <Trash2 class="w-4 h-4" />
                                    </Button>
                                </DialogTrigger>
                                <DialogContent>
                                    <DialogHeader>
                                        <DialogTitle>Delete this message?</DialogTitle>
                                        <DialogDescription>This action cannot be undone.</DialogDescription>
                                    </DialogHeader>
                                    <DialogFooter>
                                        <Button variant="outline">Cancel</Button>
                                        <Button @click="deleteMessage(message.id)" class="bg-rose-600">Delete</Button>
                                    </DialogFooter>
                                </DialogContent>
                            </Dialog>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <EmptyState
                    v-if="messages.data.length === 0"
                    :icon="MessageSquare"
                    :title="t('messages.empty')"
                    description="When visitors use your contact form, their messages will appear here."
                    color="rose"
                >
                    <template #hint>Messages from your contact form will show up here</template>
                </EmptyState>
            </div>

            <!-- Pagination -->
            <div v-if="messages.last_page > 1" class="flex items-center justify-between pt-6 border-t border-slate-100 dark:border-slate-800">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
                    {{ t('pagination.showing') }} {{ messages.from }} {{ t('pagination.to') }} {{ messages.to }} {{ t('pagination.of') }} {{ messages.total }} {{ t('pagination.results') }}
                </p>
                <div class="flex items-center gap-2">
                    <Button
                        v-for="page in messages.last_page"
                        :key="page"
                        @click="router.get(route('messages.index', { page, filter: activeFilter !== 'all' ? activeFilter : undefined }))"
                        :class="[
                            'w-8 h-8 rounded-lg text-xs font-bold transition-all',
                            page === messages.current_page
                                ? 'bg-rose-600 text-white'
                                : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 hover:border-rose-500'
                        ]"
                    >
                        {{ page }}
                    </Button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
