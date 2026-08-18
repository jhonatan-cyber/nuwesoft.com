<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { computed } from 'vue';
import { 
    ArrowLeft, BarChart3, Briefcase, Code2, Mail, 
    FileText, Star, Eye, TrendingUp, Users,
    MessageSquare, LayoutDashboard
} from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';

const { t } = useI18n();

const props = defineProps({
    stats: Object,
    charts: Object,
    recentMessages: Array,
});

const statCards = computed(() => [
    { label: t('analytics.total_projects'), value: props.stats.total_projects, icon: Briefcase, color: 'text-indigo-500', bg: 'bg-indigo-500/10' },
    { label: t('analytics.active_projects'), value: props.stats.active_projects, icon: LayoutDashboard, color: 'text-emerald-500', bg: 'bg-emerald-500/10' },
    { label: t('analytics.total_technologies'), value: props.stats.total_technologies, icon: Code2, color: 'text-blue-500', bg: 'bg-blue-500/10' },
    { label: t('analytics.total_messages'), value: props.stats.total_messages, icon: Mail, color: 'text-rose-500', bg: 'bg-rose-500/10' },
    { label: t('analytics.unread_messages'), value: props.stats.unread_messages, icon: MessageSquare, color: 'text-orange-500', bg: 'bg-orange-500/10' },
    { label: t('analytics.total_posts'), value: props.stats.total_posts, icon: FileText, color: 'text-purple-500', bg: 'bg-purple-500/10' },
    { label: t('analytics.published_posts'), value: props.stats.published_posts, icon: Eye, color: 'text-cyan-500', bg: 'bg-cyan-500/10' },
    { label: t('analytics.total_testimonials'), value: props.stats.total_testimonials, icon: Star, color: 'text-yellow-500', bg: 'bg-yellow-500/10' },
]);

const barChart = computed(() => {
    const data = props.charts.projects_by_category;
    const max = Math.max(...Object.values(data), 1);
    return Object.entries(data).map(([category, count]) => ({
        category,
        count,
        height: (count / max) * 100,
    }));
});

const messageChart = computed(() => {
    const data = props.charts.messages_by_month;
    const max = Math.max(...Object.values(data), 1);
    return Object.entries(data).map(([month, count]) => ({
        month,
        count,
        height: (count / max) * 100,
    }));
});

const techChart = computed(() => {
    const data = props.charts.top_technologies;
    if (!data || data.length === 0) return [];
    const max = Math.max(...data.map(t => t.projects_count || 0), 1);
    return data.map(tech => ({
        ...tech,
        width: ((tech.projects_count || 0) / max) * 100,
    }));
});

const formatDate = (date) => {
    return new Date(date).toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
};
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
                </div>
            </div>
        </template>

        <div class="space-y-8">
            <!-- Stats Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div v-for="stat in statCards" :key="stat.label"
                    class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-5 rounded-3xl shadow-sm hover:shadow-lg transition-all group overflow-hidden relative">
                    <div :class="[stat.bg, 'w-10 h-10 rounded-2xl flex items-center justify-center mb-3']">
                        <component :is="stat.icon" :class="['w-5 h-5', stat.color]" />
                    </div>
                    <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-widest mb-1">{{ stat.label }}</p>
                    <p class="text-2xl font-display font-bold text-slate-900 dark:text-white">{{ stat.value }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Projects by Category Chart -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <h3 class="text-lg font-bold uppercase tracking-tight mb-6 flex items-center gap-2">
                        <BarChart3 class="w-5 h-5 text-indigo-500" />
                        {{ t('analytics.projects_by_category') }}
                    </h3>
                    <div v-if="barChart.length" class="flex items-end gap-3 h-48">
                        <div v-for="bar in barChart" :key="bar.category" class="flex-1 flex flex-col items-center gap-2">
                            <span class="text-xs font-bold text-slate-900 dark:text-white">{{ bar.count }}</span>
                            <div class="w-full rounded-t-lg bg-indigo-500/80 transition-all" :style="{ height: bar.height + '%' }"></div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 text-center">{{ bar.category }}</span>
                        </div>
                    </div>
                    <div v-else class="h-48 flex items-center justify-center text-sm text-slate-400">{{ t('analytics.no_data') }}</div>
                </div>

                <!-- Messages by Month Chart -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <h3 class="text-lg font-bold uppercase tracking-tight mb-6 flex items-center gap-2">
                        <TrendingUp class="w-5 h-5 text-rose-500" />
                        {{ t('analytics.messages_by_month') }}
                    </h3>
                    <div v-if="messageChart.length" class="flex items-end gap-2 h-48">
                        <div v-for="bar in messageChart" :key="bar.month" class="flex-1 flex flex-col items-center gap-2">
                            <span class="text-xs font-bold text-slate-900 dark:text-white">{{ bar.count }}</span>
                            <div class="w-full rounded-t-lg bg-rose-500/80 transition-all" :style="{ height: bar.height + '%' }"></div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">{{ bar.month.slice(5) }}</span>
                        </div>
                    </div>
                    <div v-else class="h-48 flex items-center justify-center text-sm text-slate-400">{{ t('analytics.no_data') }}</div>
                </div>

                <!-- Top Technologies -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <h3 class="text-lg font-bold uppercase tracking-tight mb-6 flex items-center gap-2">
                        <Code2 class="w-5 h-5 text-blue-500" />
                        {{ t('analytics.top_technologies') }}
                    </h3>
                    <div v-if="techChart.length" class="space-y-3">
                        <div v-for="tech in techChart" :key="tech.id" class="flex items-center gap-3">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 w-24 truncate">{{ tech.name }}</span>
                            <div class="flex-1 h-6 bg-slate-100 dark:bg-slate-800 rounded-lg overflow-hidden">
                                <div class="h-full bg-blue-500 rounded-lg transition-all flex items-center justify-end pr-2" :style="{ width: Math.max(tech.width, 8) + '%' }">
                                    <span class="text-[10px] font-bold text-white">{{ tech.projects_count }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-else class="h-48 flex items-center justify-center text-sm text-slate-400">{{ t('analytics.no_data') }}</div>
                </div>

                <!-- Recent Messages -->
                <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-8">
                    <h3 class="text-lg font-bold uppercase tracking-tight mb-6 flex items-center gap-2">
                        <Mail class="w-5 h-5 text-rose-500" />
                        {{ t('analytics.recent_messages') }}
                    </h3>
                    <div v-if="recentMessages.length" class="space-y-3">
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
                    <div v-else class="h-48 flex items-center justify-center text-sm text-slate-400">{{ t('analytics.no_messages') }}</div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
