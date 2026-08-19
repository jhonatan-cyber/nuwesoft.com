<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref } from 'vue';
import { ArrowLeft, Trash2, ToggleLeft, ToggleRight, Users, Mail, Download } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import {
    Dialog, DialogContent, DialogDescription, DialogFooter,
    DialogHeader, DialogTitle, DialogTrigger,
} from '@/Components/ui/dialog';

import EmptyState from '@/Components/EmptyState.vue';

const { t } = useI18n();

const props = defineProps({
    subscribers: Object,
});

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
};

const toggleSubscriber = (subscriber) => {
    router.patch(route('subscribers.toggle', subscriber.id));
};

const deleteSubscriber = (id) => {
    router.delete(route('subscribers.destroy', id));
};

const activeCount = props.subscribers.data.filter(s => s.is_active).length;

const exportCSV = () => {
    const headers = ['Email', 'Active', 'Subscribed At'];
    const rows = props.subscribers.data.map(s => [
        s.email, s.is_active ? 'Yes' : 'No', s.created_at
    ]);
    const csv = [headers, ...rows].map(r => r.map(c => `"${c}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `subscribers-${new Date().toISOString().split('T')[0]}.csv`;
    a.click();
    URL.revokeObjectURL(url);
};
</script>

<template>
    <Head :title="t('subscribers.title') || 'Subscribers'" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                    <ArrowLeft class="w-4 h-4" />
                </Link>
                <div class="flex-1">
                    <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                        {{ t('subscribers.title') || 'Subscribers' }}
                    </h2>
                    <p class="text-sm text-slate-500 mt-1 font-medium">
                        {{ activeCount }} active · {{ subscribers.total }} total
                    </p>
                </div>
                <Button variant="outline" size="sm" @click="exportCSV" class="rounded-xl">
                    <Download class="w-3 h-3 mr-1" /> Export CSV
                </Button>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center">
                            <Users class="w-5 h-5 text-indigo-600" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ subscribers.total }}</p>
                            <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Total</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center">
                            <Mail class="w-5 h-5 text-emerald-600" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ activeCount }}</p>
                            <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Active</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-6">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center">
                            <Mail class="w-5 h-5 text-rose-600" />
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-slate-900 dark:text-white">{{ subscribers.total - activeCount }}</p>
                            <p class="text-xs font-medium text-slate-500 uppercase tracking-wider">Unsubscribed</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Subscribers List -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-slate-200 dark:border-slate-800">
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-500">Email</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-500">Status</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-500">Subscribed</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-widest text-slate-500">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="subscriber in subscribers.data"
                                :key="subscriber.id"
                                class="border-b border-slate-100 dark:border-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800/30 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white text-xs font-bold">
                                            {{ subscriber.email.charAt(0).toUpperCase() }}
                                        </div>
                                        <span class="text-sm font-medium text-slate-900 dark:text-white">{{ subscriber.email }}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider',
                                            subscriber.is_active
                                                ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400'
                                                : 'bg-slate-100 dark:bg-slate-800 text-slate-500'
                                        ]"
                                    >
                                        {{ subscriber.is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-slate-500">
                                    {{ formatDate(subscriber.created_at) }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-1">
                                        <button
                                            @click="toggleSubscriber(subscriber)"
                                            class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors"
                                            :title="subscriber.is_active ? 'Deactivate' : 'Activate'"
                                        >
                                            <ToggleRight v-if="subscriber.is_active" class="w-4 h-4 text-emerald-500" />
                                            <ToggleLeft v-else class="w-4 h-4 text-slate-400" />
                                        </button>
                                        <Dialog>
                                            <DialogTrigger as-child>
                                                <button class="p-1.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-900/20 transition-colors">
                                                    <Trash2 class="w-4 h-4 text-rose-500" />
                                                </button>
                                            </DialogTrigger>
                                            <DialogContent>
                                                <DialogHeader>
                                                    <DialogTitle>Delete subscriber?</DialogTitle>
                                                    <DialogDescription>
                                                        This will permanently remove {{ subscriber.email }} from the subscriber list.
                                                    </DialogDescription>
                                                </DialogHeader>
                                                <DialogFooter>
                                                    <Button variant="outline" class="rounded-xl">Cancel</Button>
                                                    <Button @click="deleteSubscriber(subscriber.id)" class="bg-rose-600 rounded-xl">Delete</Button>
                                                </DialogFooter>
                                            </DialogContent>
                                        </Dialog>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Empty State -->
                <EmptyState
                    v-if="subscribers.data.length === 0"
                    :icon="Users"
                    title="No subscribers yet"
                    description="When visitors subscribe to your newsletter, they'll appear here. Promote your blog to grow your audience."
                    color="emerald"
                >
                    <template #hint>Share your blog to attract subscribers</template>
                </EmptyState>
            </div>

            <!-- Pagination -->
            <div v-if="subscribers.last_page > 1" class="flex items-center justify-center gap-2 pt-4">
                <Button
                    v-for="page in subscribers.last_page"
                    :key="page"
                    @click="router.get(route('subscribers.index', { page }))"
                    :class="[
                        'w-8 h-8 rounded-lg text-xs font-bold transition-all',
                        page === subscribers.current_page ? 'bg-indigo-600 text-white' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'
                    ]"
                >
                    {{ page }}
                </Button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
