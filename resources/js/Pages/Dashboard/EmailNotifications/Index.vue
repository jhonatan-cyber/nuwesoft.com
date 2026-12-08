<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref } from 'vue';
import { 
    ArrowLeft, Send, CheckCircle, XCircle, Clock, RotateCcw, 
    Mail, AlertTriangle, TrendingUp, RefreshCw
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import { 
    Dialog, DialogContent, DialogDescription, DialogFooter, 
    DialogHeader, DialogTitle 
} from '@/Components/ui/dialog';

import EmptyState from '@/Components/EmptyState.vue';

const { t } = useI18n();

const props = defineProps({
    notifications: Object,
    stats: Object,
    byPost: Array,
    recentFailures: Array,
});

const showRetryAllDialog = ref(false);

const formatTime = (date) => {
    if (!date) return '—';
    return new Date(date).toLocaleString('en-US', { 
        month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' 
    });
};

const retryNotification = (id) => {
    router.post(route('email-notifications.retry', id));
};

const retryAll = () => {
    router.post(route('email-notifications.retry-all'));
    showRetryAllDialog.value = false;
};

const statusColor = (status) => {
    const colors = {
        sent: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
        failed: 'bg-rose-100 text-rose-700 dark:bg-rose-900/30 dark:text-rose-400',
        queued: 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        processing: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400',
    };
    return colors[status] || colors.queued;
};

const statusIcon = (status) => {
    const icons = { sent: CheckCircle, failed: XCircle, queued: Clock, processing: RefreshCw };
    return icons[status] || Clock;
};
</script>

<template>
    <Head title="Email Notifications" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="flex items-center gap-3">
                    <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                        <ArrowLeft class="w-4 h-4" />
                    </Link>
                    <div>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                            Email Notifications
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Newsletter delivery tracking & retry</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        v-if="stats.failed > 0"
                        variant="outline"
                        @click="showRetryAllDialog = true"
                        class="rounded-xl border-amber-300 text-amber-700 hover:bg-amber-50"
                    >
                        <RotateCcw class="w-4 h-4 mr-2" />
                        Retry All Failed ({{ stats.failed }})
                    </Button>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Stats Cards -->
            <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                <div v-for="(stat, key) in [
                    { label: 'Total', value: stats.total, icon: Mail, color: 'indigo' },
                    { label: 'Sent', value: stats.sent, icon: CheckCircle, color: 'emerald' },
                    { label: 'Failed', value: stats.failed, icon: XCircle, color: 'rose' },
                    { label: 'Queued', value: stats.queued, icon: Clock, color: 'amber' },
                    { label: 'Success Rate', value: stats.success_rate + '%', icon: TrendingUp, color: 'blue' },
                ]" :key="key"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-4 flex items-center gap-3"
                >
                    <div :class="['w-10 h-10 rounded-xl flex items-center justify-center',
                        stat.color === 'indigo' ? 'bg-indigo-100 dark:bg-indigo-900/30' :
                        stat.color === 'emerald' ? 'bg-emerald-100 dark:bg-emerald-900/30' :
                        stat.color === 'rose' ? 'bg-rose-100 dark:bg-rose-900/30' :
                        stat.color === 'amber' ? 'bg-amber-100 dark:bg-amber-900/30' :
                        'bg-blue-100 dark:bg-blue-900/30'
                    ]">
                        <component :is="stat.icon" :class="['w-5 h-5',
                            stat.color === 'indigo' ? 'text-indigo-600' :
                            stat.color === 'emerald' ? 'text-emerald-600' :
                            stat.color === 'rose' ? 'text-rose-600' :
                            stat.color === 'amber' ? 'text-amber-600' :
                            'text-blue-600'
                        ]" />
                    </div>
                    <div>
                        <p class="text-lg font-bold text-slate-900 dark:text-white">{{ stat.value }}</p>
                        <p class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">{{ stat.label }}</p>
                    </div>
                </div>
            </div>

            <!-- Per-Post Breakdown -->
            <div v-if="byPost.length > 0" class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-4">Delivery by Post</h3>
                <div class="space-y-3">
                    <div v-for="item in byPost" :key="item.post?.id" class="flex items-center gap-4">
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white truncate">
                                {{ item.post?.title || 'Deleted post' }}
                            </p>
                            <div class="flex items-center gap-3 mt-1">
                                <span class="text-[10px] font-bold text-emerald-600">✓ {{ item.sent }} sent</span>
                                <span v-if="item.failed > 0" class="text-[10px] font-bold text-rose-600">✗ {{ item.failed }} failed</span>
                                <span v-if="item.queued > 0" class="text-[10px] font-bold text-amber-600">◷ {{ item.queued }} queued</span>
                            </div>
                        </div>
                        <!-- Progress bar -->
                        <div class="w-32 h-2 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden">
                            <div class="h-full bg-emerald-500 rounded-full transition-all" 
                                :style="{ width: (item.sent + item.failed) > 0 ? ((item.sent / (item.sent + item.failed)) * 100) + '%' : '0%' }">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Failures -->
            <div v-if="recentFailures.length > 0" class="bg-white dark:bg-slate-900/50 border border-rose-200 dark:border-rose-800/50 rounded-3xl p-6">
                <div class="flex items-center gap-2 mb-4">
                    <AlertTriangle class="w-4 h-4 text-rose-500" />
                    <h3 class="text-sm font-bold text-rose-600 uppercase tracking-wider">Recent Failures</h3>
                </div>
                <div class="space-y-2">
                    <div v-for="failure in recentFailures" :key="failure.id" 
                        class="flex items-center justify-between p-3 rounded-xl bg-rose-50 dark:bg-rose-900/10 border border-rose-100 dark:border-rose-900/20"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">
                                {{ failure.subscriber?.email }}
                            </p>
                            <p class="text-xs text-slate-500 truncate">{{ failure.error_message }}</p>
                            <p class="text-[10px] text-slate-400 mt-1">
                                Post: {{ failure.post?.title || 'Deleted' }} · {{ formatTime(failure.created_at) }}
                            </p>
                        </div>
                        <Button variant="ghost" size="sm" @click="retryNotification(failure.id)" class="rounded-xl shrink-0">
                            <RotateCcw class="w-3.5 h-3.5" />
                        </Button>
                    </div>
                </div>
            </div>

            <!-- Notifications Table -->
            <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl overflow-hidden">
                <div class="p-6 border-b border-slate-100 dark:border-slate-800">
                    <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider">All Notifications</h3>
                </div>
                <!-- Empty State -->
                <EmptyState
                    v-if="notifications.data.length === 0 && byPost.length === 0"
                    :icon="Mail"
                    title="No email notifications yet"
                    description="When you publish a blog post, newsletter emails will be queued and tracked here."
                    color="indigo"
                >
                    <template #hint>Publish a post to start sending newsletters</template>
                </EmptyState>

                <div v-else class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-slate-100 dark:border-slate-800">
                                <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Subscriber</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Post</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Sent At</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold text-slate-400 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="notification in notifications.data" :key="notification.id" 
                                class="border-b border-slate-50 dark:border-slate-800/50 hover:bg-slate-50 dark:hover:bg-slate-800/20 transition-colors"
                            >
                                <td class="px-6 py-4">
                                    <span class="text-sm font-medium text-slate-900 dark:text-white">
                                        {{ notification.subscriber?.email || '—' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-sm text-slate-600 dark:text-slate-400 truncate max-w-[200px] block">
                                        {{ notification.post?.title || 'Deleted post' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span :class="['inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold uppercase', statusColor(notification.status)]">
                                        <component :is="statusIcon(notification.status)" class="w-3 h-3" />
                                        {{ notification.status }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-xs text-slate-500">{{ formatTime(notification.sent_at) }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <Button 
                                        v-if="notification.status === 'failed'" 
                                        variant="ghost" size="sm" 
                                        @click="retryNotification(notification.id)" 
                                        class="rounded-xl"
                                    >
                                        <RotateCcw class="w-3.5 h-3.5" />
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="notifications.last_page > 1" class="flex items-center justify-center gap-2 p-6 border-t border-slate-100 dark:border-slate-800">
                    <Button
                        v-for="page in notifications.last_page"
                        :key="page"
                        @click="router.get(route('email-notifications.index', { page }))"
                        :class="[
                            'w-8 h-8 rounded-lg text-xs font-bold transition-all',
                            page === notifications.current_page 
                                ? 'bg-indigo-600 text-white' 
                                : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800'
                        ]"
                    >
                        {{ page }}
                    </Button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>

    <!-- Retry All Confirmation -->
    <Dialog v-model:open="showRetryAllDialog">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Retry All Failed Emails</DialogTitle>
                <DialogDescription>
                    This will re-queue {{ stats.failed }} failed email(s) for delivery. They will be processed by the queue worker.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="showRetryAllDialog = false" class="rounded-xl">Cancel</Button>
                <Button @click="retryAll" class="bg-amber-600 hover:bg-amber-700 rounded-xl">
                    <RotateCcw class="w-4 h-4 mr-2" />
                    Retry {{ stats.failed }} Emails
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
