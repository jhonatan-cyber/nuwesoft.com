<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref, computed } from 'vue';
import {
    Inbox,
    MailOpen,
    Mail,
    Trash2,
    CheckCheck,
    Undo2,
    ChevronDown,
    MessageSquareText,
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/Components/ui/tooltip';
import {
    Pagination,
    PaginationEllipsis,
    PaginationFirst,
    PaginationLast,
    PaginationList,
    PaginationListItem,
    PaginationNext,
    PaginationPrev,
} from '@/Components/ui/pagination';

const props = defineProps({
    messages: Object,
    filter: String,
    stats: Object,
});

const { t, locale } = useI18n();

const expandedId = ref(null);

const filters = computed(() => [
    { value: 'all', label: t('contact_messages.filters.all') },
    { value: 'unread', label: t('contact_messages.filters.unread') },
    { value: 'read', label: t('contact_messages.filters.read') },
]);

const setFilter = (filter) => {
    router.get(route('contact-messages.index'), { filter }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const handlePageChange = (page) => {
    router.get(route('contact-messages.index'), {
        page,
        filter: props.filter,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const markAsRead = (message) => {
    router.patch(route('contact-messages.mark-read', message.id), {}, {
        preserveScroll: true,
    });
};

const markAsUnread = (message) => {
    router.patch(route('contact-messages.mark-unread', message.id), {}, {
        preserveScroll: true,
    });
};

const deleteMessage = (message) => {
    if (confirm(t('contact_messages.confirm_delete'))) {
        router.delete(route('contact-messages.destroy', message.id), {
            preserveScroll: true,
        });
    }
};

const formatDate = (date) => {
    const d = new Date(date);
    const loc = locale.value === 'en' ? 'en-US' : 'es-ES';
    return d.toLocaleDateString(loc, { day: '2-digit', month: 'short', year: 'numeric' })
        + ' · ' + d.toLocaleTimeString(loc, { hour: '2-digit', minute: '2-digit' });
};

const statsCards = computed(() => [
    { key: 'total', label: t('contact_messages.stats.total'), icon: Inbox, color: 'text-indigo-500', bg: 'bg-indigo-500/10' },
    { key: 'unread', label: t('contact_messages.stats.unread'), icon: Mail, color: 'text-rose-500', bg: 'bg-rose-500/10' },
    { key: 'read', label: t('contact_messages.stats.read'), icon: MailOpen, color: 'text-emerald-500', bg: 'bg-emerald-500/10' },
]);
</script>

<template>
    <Head :title="t('contact_messages.title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                        {{ t('contact_messages.title') }}
                    </h2>
                    <div class="flex items-center gap-3">
                        <div class="h-0.5 w-8 bg-indigo-500 rounded-full"></div>
                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-[0.2em]">
                            {{ t('contact_messages.subtitle') }}
                        </p>
                    </div>
                </div>
                <div v-if="stats.unread > 0" class="flex items-center gap-3 bg-rose-500/10 border border-rose-200 dark:border-rose-500/20 px-5 py-3 rounded-2xl">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-rose-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-rose-500"></span>
                    </span>
                    <span class="text-xs font-bold text-rose-600 dark:text-rose-400 uppercase tracking-widest">
                        {{ stats.unread }} {{ t('contact_messages.unread_badge') }}
                    </span>
                </div>
            </div>
        </template>

        <div class="space-y-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <div v-for="card in statsCards" :key="card.key"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm hover:shadow-xl hover:shadow-indigo-500/5 transition-all group overflow-hidden relative">
                    <div class="absolute top-0 right-0 p-3 opacity-[0.03] group-hover:opacity-10 transition-opacity">
                        <component :is="card.icon" class="w-20 h-20 -mr-6 -mt-6" />
                    </div>
                    <div class="relative z-10 space-y-4">
                        <div :class="[card.bg, 'w-10 h-10 rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110 duration-500']">
                            <component :is="card.icon" :class="['w-5 h-5', card.color]" />
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-1">{{ card.label }}</p>
                            <p class="text-3xl font-display font-bold text-slate-900 dark:text-white tracking-tight">{{ stats[card.key] }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="flex items-center gap-2 bg-white/50 dark:bg-slate-900/50 backdrop-blur-xl border border-slate-200 dark:border-slate-800 p-2 rounded-2xl w-fit shadow-sm">
                <button v-for="f in filters" :key="f.value"
                    @click="setFilter(f.value)"
                    :class="[
                        'px-5 py-2.5 rounded-xl text-[10px] font-bold uppercase tracking-widest transition-all',
                        props.filter === f.value
                            ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/20'
                            : 'text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800'
                    ]">
                    {{ f.label }}
                </button>
            </div>

            <!-- Empty State -->
            <div v-if="messages.data.length === 0"
                class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-20 rounded-[40px] text-center shadow-sm">
                <div class="w-20 h-20 bg-slate-50 dark:bg-slate-800 rounded-3xl flex items-center justify-center mx-auto mb-6">
                    <MessageSquareText class="w-10 h-10 text-slate-300 dark:text-slate-600" />
                </div>
                <p class="text-xl font-bold uppercase tracking-tight text-slate-400 mb-2">
                    {{ t('contact_messages.empty') }}
                </p>
                <p class="text-xs font-bold text-slate-300 dark:text-slate-600 uppercase tracking-widest">
                    {{ t('contact_messages.empty_desc') }}
                </p>
            </div>

            <!-- Message List -->
            <div v-else class="space-y-4">
                <div v-for="message in messages.data" :key="message.id"
                    :class="[
                        'bg-white dark:bg-slate-900/50 border rounded-3xl shadow-sm transition-all overflow-hidden group',
                        message.read_at
                            ? 'border-slate-200 dark:border-slate-800 opacity-80'
                            : 'border-indigo-200 dark:border-indigo-500/30 shadow-lg shadow-indigo-500/5'
                    ]">
                    <!-- Message Row -->
                    <div class="p-6 md:p-8">
                        <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                            <div class="flex items-start gap-4 min-w-0">
                                <div :class="[
                                    'w-12 h-12 rounded-2xl flex items-center justify-center shrink-0 border',
                                    message.read_at
                                        ? 'bg-slate-50 dark:bg-slate-800 border-slate-100 dark:border-slate-700'
                                        : 'bg-indigo-50 dark:bg-indigo-500/10 border-indigo-100 dark:border-indigo-500/20'
                                ]">
                                    <span :class="[
                                        'text-sm font-bold',
                                        message.read_at ? 'text-slate-400' : 'text-indigo-600 dark:text-indigo-400'
                                    ]">{{ message.name.charAt(0).toUpperCase() }}</span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <h3 class="text-base font-display font-bold text-slate-900 dark:text-white tracking-tight uppercase truncate">
                                            {{ message.name }}
                                        </h3>
                                        <span v-if="!message.read_at"
                                            class="px-2 py-0.5 bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400 text-[8px] font-bold rounded-lg uppercase tracking-widest border border-rose-100 dark:border-rose-500/20">
                                            {{ t('contact_messages.unread_badge') }}
                                        </span>
                                    </div>
                                    <a :href="'mailto:' + message.email"
                                        class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline break-all">
                                        {{ message.email }}
                                    </a>
                                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mt-1">
                                        {{ t('contact_messages.received') }} · {{ formatDate(message.created_at) }}
                                    </p>
                                </div>
                            </div>

                            <TooltipProvider :delay-duration="0">
                                <div class="flex items-center gap-2 shrink-0">
                                    <Tooltip v-if="!message.read_at">
                                        <TooltipTrigger as-child>
                                            <Button @click="markAsRead(message)"
                                                variant="outline"
                                                :aria-label="t('contact_messages.tooltips.mark_read')"
                                                class="border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 rounded-xl font-bold uppercase tracking-widest text-[9px] h-10 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-all shadow-sm">
                                                <CheckCheck class="w-3.5 h-3.5 sm:mr-1.5 text-emerald-500" />
                                                <span class="hidden sm:inline">{{ t('contact_messages.mark_read') }}</span>
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent class="rounded-xl border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-xl text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300">
                                            {{ t('contact_messages.tooltips.mark_read') }}
                                        </TooltipContent>
                                    </Tooltip>
                                    <Tooltip v-else>
                                        <TooltipTrigger as-child>
                                            <Button @click="markAsUnread(message)"
                                                variant="outline"
                                                :aria-label="t('contact_messages.tooltips.mark_unread')"
                                                class="border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 rounded-xl font-bold uppercase tracking-widest text-[9px] h-10 hover:bg-slate-50 dark:hover:bg-slate-900 transition-all shadow-sm">
                                                <Undo2 class="w-3.5 h-3.5 sm:mr-1.5 text-slate-500" />
                                                <span class="hidden sm:inline">{{ t('contact_messages.mark_unread') }}</span>
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent class="rounded-xl border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-xl text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300">
                                            {{ t('contact_messages.tooltips.mark_unread') }}
                                        </TooltipContent>
                                    </Tooltip>
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Button @click="deleteMessage(message)" variant="ghost"
                                                :aria-label="t('contact_messages.tooltips.delete')"
                                                class="h-10 w-10 rounded-xl text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-500/10 border border-transparent hover:border-rose-100 dark:hover:border-rose-500/20 transition-all">
                                                <Trash2 class="w-3.5 h-3.5" />
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent class="rounded-xl border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-xl text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300">
                                            {{ t('contact_messages.tooltips.delete') }}
                                        </TooltipContent>
                                    </Tooltip>
                                    <Tooltip>
                                        <TooltipTrigger as-child>
                                            <Button @click="expandedId = expandedId === message.id ? null : message.id" variant="ghost"
                                                :aria-label="expandedId === message.id ? t('contact_messages.tooltips.collapse') : t('contact_messages.tooltips.expand')"
                                                :aria-expanded="expandedId === message.id"
                                                class="h-10 w-10 rounded-xl text-slate-400 hover:text-slate-900 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 transition-all">
                                                <ChevronDown :class="['w-4 h-4 transition-transform duration-300', expandedId === message.id ? 'rotate-180' : '']" />
                                            </Button>
                                        </TooltipTrigger>
                                        <TooltipContent class="rounded-xl border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-xl text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300">
                                            {{ expandedId === message.id ? t('contact_messages.tooltips.collapse') : t('contact_messages.tooltips.expand') }}
                                        </TooltipContent>
                                    </Tooltip>
                                </div>
                            </TooltipProvider>
                        </div>

                        <!-- Message Body (Collapsible) -->
                        <div v-show="expandedId === message.id" class="mt-6 pt-6 border-t border-slate-100 dark:border-slate-800/50">
                            <p class="text-sm font-medium text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-wrap">
                                {{ message.message }}
                            </p>
                            <a :href="'mailto:' + message.email + '?subject=Re: ' + encodeURIComponent(message.name)"
                                class="inline-flex items-center gap-2 mt-6 bg-slate-900 dark:bg-white text-white dark:text-slate-900 px-6 py-3 rounded-xl font-bold uppercase tracking-widest text-[10px] hover:bg-indigo-600 dark:hover:bg-indigo-500 hover:text-white transition-all shadow-xl shadow-slate-950/10">
                                <MailOpen class="w-4 h-4" />
                                {{ t('contact_messages.reply') }}
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div v-if="messages.last_page > 1" class="flex justify-center pt-8">
                    <Pagination
                        v-slot="{ page }"
                        :total="messages.total"
                        :sibling-count="1"
                        :items-per-page="messages.per_page"
                        :default-page="messages.current_page"
                        @update:page="handlePageChange"
                    >
                        <PaginationList v-slot="{ items }" class="flex items-center gap-2 bg-white/50 dark:bg-slate-900/50 backdrop-blur-xl border border-slate-200 dark:border-slate-800 p-2 rounded-2xl shadow-xl">
                            <PaginationFirst />
                            <PaginationPrev />

                            <template v-for="(item, index) in items">
                                <PaginationListItem v-if="item.type === 'page'" :key="index" :value="item.value" :as-child="true" />
                                <PaginationEllipsis v-else :key="item.type" :index="index" />
                            </template>

                            <PaginationNext />
                            <PaginationLast />
                        </PaginationList>
                    </Pagination>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', sans-serif; }
</style>
