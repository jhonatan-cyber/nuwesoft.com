<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { computed } from 'vue';
import {
    ArrowLeft, BarChart3, Briefcase, Code2, Mail,
    FileText, Star, Eye, TrendingUp, Users,
    MessageSquare, LayoutDashboard, Activity, Send, Eye as EyeIcon
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';
import BarChart from '@/Components/charts/BarChart.vue';
import LineChart from '@/Components/charts/LineChart.vue';
import DoughnutChart from '@/Components/charts/DoughnutChart.vue';
import MultiLineChart from '@/Components/charts/MultiLineChart.vue';

const { t } = useI18n();

const props = defineProps({
    stats: Object,
    charts: Object,
    recentMessages: Array,
});

const statCards = computed(() => [
    { label: 'Total Projects', value: props.stats.total_projects, icon: Briefcase, color: 'text-indigo-500', bg: 'bg-indigo-500/10' },
    { label: 'Active Projects', value: props.stats.active_projects, icon: LayoutDashboard, color: 'text-emerald-500', bg: 'bg-emerald-500/10' },
    { label: 'Total Posts', value: props.stats.total_posts, icon: FileText, color: 'text-purple-500', bg: 'bg-purple-500/10' },
    { label: 'Published Posts', value: props.stats.published_posts, icon: EyeIcon, color: 'text-cyan-500', bg: 'bg-cyan-500/10' },
    { label: 'Total Messages', value: props.stats.total_messages, icon: Mail, color: 'text-rose-500', bg: 'bg-rose-500/10' },
    { label: 'Unread Messages', value: props.stats.unread_messages, icon: MessageSquare, color: 'text-orange-500', bg: 'bg-orange-500/10' },
    { label: 'Subscribers', value: props.stats.total_subscribers, icon: Users, color: 'text-blue-500', bg: 'bg-blue-500/10' },
    { label: 'Post Views', value: props.stats.total_views.toLocaleString(), icon: Activity, color: 'text-pink-500', bg: 'bg-pink-500/10' },
]);

// Chart data helpers
const monthLabels = computed(() => {
    const months = Object.keys(props.charts.messages_by_month || {});
    return months.map(m => {
        const [year, month] = m.split('-');
        const date = new Date(year, parseInt(month) - 1);
        return date.toLocaleString('en', { month: 'short' });
    });
});

const messagesLineData = computed(() => Object.values(props.charts.messages_by_month || {}));
const postsLineData = computed(() => Object.values(props.charts.posts_by_month || {}));
const subscribersLineData = computed(() => Object.values(props.charts.subscriber_growth || {}));

const categoryLabels = computed(() => Object.keys(props.charts.projects_by_category || {}));
const categoryData = computed(() => Object.values(props.charts.projects_by_category || {}));

const techLabels = computed(() => (props.charts.top_technologies || []).map(t => t.name));
const techData = computed(() => (props.charts.top_technologies || []).map(t => t.projects_count || 0));

const dayLabels = computed(() => Object.keys(props.charts.messages_by_day_of_week || {}));
const dayData = computed(() => Object.values(props.charts.messages_by_day_of_week || {}));

const topPostLabels = computed(() => (props.charts.top_posts || []).map(p => p.title?.substring(0, 20) + (p.title?.length > 20 ? '…' : '')));
const topPostData = computed(() => (props.charts.top_posts || []).map(p => p.views_count || 0));

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};

const categoryColors = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6'];
</script>

<template>
    <Head :title="t('analytics.title')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-3">
                        <Link :href="route('dashboard')" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors">
                            <ArrowLeft class="w-4 h-4" />
                        </Link>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white uppercase italic">
                            {{ t('analytics.title') }}
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500 ml-12">Real-time data from your portfolio</p>
                </div>
            </div>
        </template>

        <div class="space-y-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div v-for="(stat, i) in statCards" :key="stat.label"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-5 rounded-3xl shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all group overflow-hidden relative">
                    <div :class="[stat.bg, 'w-10 h-10 rounded-2xl flex items-center justify-center mb-3 group-hover:scale-110 transition-transform']">
                        <component :is="stat.icon" :class="['w-5 h-5', stat.color]" />
                    </div>
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-1">{{ stat.label }}</p>
                    <p class="text-2xl font-display font-bold text-slate-900 dark:text-white">{{ stat.value }}</p>
                </div>
            </div>

            <!-- Row 1: Multi-line overlay (Messages + Posts over time) + Subscriber Growth -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Combined Timeline -->
                <div class="lg:col-span-2 bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-2">
                            <TrendingUp class="w-5 h-5 text-indigo-500" />
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Activity Timeline</h3>
                        </div>
                        <div class="flex items-center gap-4 text-[10px] font-bold">
                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Messages</span>
                            <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> Posts</span>
                        </div>
                    </div>
                    <MultiLineChart
                        :labels="monthLabels"
                        :datasets="[
                            { label: 'Messages', data: messagesLineData, color: '#ef4444', fill: true },
                            { label: 'Posts', data: postsLineData, color: '#a855f7', fill: true },
                        ]"
                        :height="300"
                    />
                </div>

                <!-- Subscriber Growth -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <Users class="w-5 h-5 text-blue-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Subscriber Growth</h3>
                    </div>
                    <LineChart
                        :labels="monthLabels"
                        :data="subscribersLineData"
                        label="New Subscribers"
                        color="#3b82f6"
                        :height="300"
                    />
                </div>
            </div>

            <!-- Row 2: Projects by Category (Doughnut) + Posts by Month (Bar) + Messages by Day -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Projects by Category -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <BarChart3 class="w-5 h-5 text-indigo-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Projects by Category</h3>
                    </div>
                    <DoughnutChart
                        v-if="categoryLabels.length"
                        :labels="categoryLabels"
                        :data="categoryData"
                        :colors="categoryColors"
                        :height="260"
                    />
                    <div v-else class="h-64 flex items-center justify-center text-sm text-slate-400">No data yet</div>
                </div>

                <!-- Posts by Month -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <FileText class="w-5 h-5 text-purple-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Posts per Month</h3>
                    </div>
                    <BarChart
                        :labels="monthLabels"
                        :data="postsLineData"
                        label="Posts"
                        color="#a855f7"
                        :height="260"
                    />
                </div>

                <!-- Messages by Day of Week -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <Mail class="w-5 h-5 text-rose-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Messages by Day</h3>
                    </div>
                    <BarChart
                        :labels="dayLabels"
                        :data="dayData"
                        label="Messages"
                        color="#ef4444"
                        backgroundColor="#ef4444aa"
                        :height="260"
                    />
                </div>
            </div>

            <!-- Row 3: Top Technologies (Horizontal bar) + Top Posts by Views -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Top Technologies -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <Code2 class="w-5 h-5 text-blue-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Top Technologies</h3>
                    </div>
                    <div v-if="techLabels.length" class="space-y-3">
                        <div v-for="(tech, i) in (charts.top_technologies || [])" :key="tech.id" class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-500 w-4 text-right">{{ i + 1 }}</span>
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 w-28 truncate">{{ tech.name }}</span>
                            <div class="flex-1 h-7 bg-slate-100 dark:bg-slate-800 rounded-xl overflow-hidden">
                                <div
                                    class="h-full rounded-xl transition-all duration-700 flex items-center justify-end pr-3"
                                    :style="{
                                        width: Math.max(((tech.projects_count || 0) / Math.max(...techData, 1)) * 100, 12) + '%',
                                        backgroundColor: categoryColors[i % categoryColors.length] + 'cc'
                                    }"
                                >
                                    <span class="text-[10px] font-bold text-white drop-shadow">{{ tech.projects_count }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="h-48 flex items-center justify-center text-sm text-slate-400">No data yet</div>
                </div>

                <!-- Top Posts by Views -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <EyeIcon class="w-5 h-5 text-cyan-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Top Posts by Views</h3>
                    </div>
                    <div v-if="topPostLabels.length" class="space-y-3">
                        <div v-for="(post, i) in (charts.top_posts || [])" :key="post.id" class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-500 w-4 text-right">{{ i + 1 }}</span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-slate-700 dark:text-slate-300 truncate">{{ post.title }}</p>
                            </div>
                            <span class="text-xs font-bold text-cyan-600 dark:text-cyan-400 tabular-nums shrink-0">{{ (post.views_count || 0).toLocaleString() }} views</span>
                        </div>
                    </div>
                    <div v-else class="h-48 flex items-center justify-center text-sm text-slate-400">No views data yet</div>
                </div>
            </div>

            <!-- Row 4: Recent Messages + Email Delivery -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Recent Messages -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center gap-2">
                            <Mail class="w-5 h-5 text-rose-500" />
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Recent Messages</h3>
                        </div>
                        <Link :href="route('messages.index')">
                            <Button variant="ghost" size="sm" class="rounded-xl text-xs font-bold">View All</Button>
                        </Link>
                    </div>
                    <div v-if="recentMessages.length" class="space-y-2">
                        <div v-for="msg in recentMessages" :key="msg.id"
                            class="flex items-center gap-3 p-3 rounded-xl hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors cursor-pointer"
                            @click="router.get(route('messages.show', msg.id))">
                            <div :class="['w-8 h-8 rounded-lg flex items-center justify-center shrink-0', msg.is_read ? 'bg-slate-100 dark:bg-slate-800' : 'bg-rose-100 dark:bg-rose-900/30']">
                                <Mail :class="['w-3.5 h-3.5', msg.is_read ? 'text-slate-400' : 'text-rose-500']" />
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ msg.name }}</p>
                                <p class="text-[10px] text-slate-400 truncate">{{ msg.message }}</p>
                            </div>
                            <span class="text-[10px] text-slate-400 shrink-0">{{ formatDate(msg.created_at) }}</span>
                        </div>
                    </div>
                    <div v-else class="h-32 flex items-center justify-center text-sm text-slate-400">No messages yet</div>
                </div>

                <!-- Email Delivery Stats -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6">
                    <div class="flex items-center gap-2 mb-6">
                        <Send class="w-5 h-5 text-blue-500" />
                        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Email Delivery</h3>
                    </div>
                    <div class="space-y-6">
                        <!-- Success rate ring -->
                        <div class="flex items-center gap-6">
                            <div class="relative w-24 h-24">
                                <svg class="w-24 h-24 -rotate-90" viewBox="0 0 100 100">
                                    <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor" stroke-width="8" class="text-slate-100 dark:text-slate-800" />
                                    <circle cx="50" cy="50" r="40" fill="none" stroke="#10b981" stroke-width="8"
                                        :stroke-dasharray="251.2"
                                        :stroke-dashoffset="251.2 - (251.2 * (charts.email_stats?.sent || 0) / Math.max((charts.email_stats?.sent || 0) + (charts.email_stats?.failed || 0), 1))"
                                        stroke-linecap="round" />
                                </svg>
                                <div class="absolute inset-0 flex flex-col items-center justify-center">
                                    <span class="text-lg font-bold text-slate-900 dark:text-white">
                                        {{ ((charts.email_stats?.sent || 0) / Math.max((charts.email_stats?.sent || 0) + (charts.email_stats?.failed || 0), 1) * 100).toFixed(0) }}%
                                    </span>
                                    <span class="text-[8px] font-bold text-slate-400 uppercase">Rate</span>
                                </div>
                            </div>
                            <div class="flex-1 space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-500">Sent</span>
                                    <span class="text-sm font-bold text-emerald-600">{{ charts.email_stats?.sent || 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-500">Failed</span>
                                    <span class="text-sm font-bold text-rose-600">{{ charts.email_stats?.failed || 0 }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-500">Total Subscribers</span>
                                    <span class="text-sm font-bold text-blue-600">{{ stats.active_subscribers }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
