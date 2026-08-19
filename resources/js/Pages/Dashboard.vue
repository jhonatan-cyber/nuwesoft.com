<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { 
    LayoutDashboard, Rocket, Shield, Zap, Clock, Activity, ArrowRight, ExternalLink,
    Code, Cpu, Briefcase, MessageSquare, ChevronRight, Globe, Server, Database, Layers,
    TrendingUp, ArrowUpRight, FileText, Star, Users, Mail,
} from 'lucide-vue-next';

const { t } = useI18n();

const props = defineProps({
    stats: Object,
    recentTechnologies: Array,
});

const animatedValues = ref({});
const countersAnimated = ref(false);

const animateCounter = (key, target, duration = 1200) => {
    const startTime = performance.now();
    const update = (currentTime) => {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        animatedValues.value[key] = Math.round(target * eased);
        if (progress < 1) requestAnimationFrame(update);
    };
    requestAnimationFrame(update);
};

onMounted(() => {
    setTimeout(() => {
        countersAnimated.value = true;
        animateCounter('active_projects', props.stats.active_projects);
        animateCounter('total_technologies', props.stats.total_technologies);
        animateCounter('pending_messages', props.stats.pending_messages);
        animateCounter('total_projects', props.stats.total_projects);
    }, 200);
});

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return { text: 'Good morning', emoji: '☀️' };
    if (hour < 18) return { text: 'Good afternoon', emoji: '🌤️' };
    return { text: 'Good evening', emoji: '🌙' };
});

const currentTime = ref(new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }));
const currentDate = ref(new Date().toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }));

onMounted(() => {
    setInterval(() => {
        currentTime.value = new Date().toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    }, 60000);
});

const computedStats = computed(() => [
    { label: 'Active Projects', value: animatedValues.value.active_projects ?? 0, icon: Briefcase, color: 'text-indigo-600', bg: 'bg-indigo-50 dark:bg-indigo-500/10', border: 'border-indigo-100 dark:border-indigo-500/20', trend: '+12%', trendUp: true },
    { label: 'Technologies', value: animatedValues.value.total_technologies ?? 0, icon: Code, color: 'text-emerald-600', bg: 'bg-emerald-50 dark:bg-emerald-500/10', border: 'border-emerald-100 dark:border-emerald-500/20', trend: '+3', trendUp: true },
    { label: 'Pending Messages', value: animatedValues.value.pending_messages ?? 0, icon: Mail, color: 'text-rose-600', bg: 'bg-rose-50 dark:bg-rose-500/10', border: 'border-rose-100 dark:border-rose-500/20', trend: props.stats.pending_messages > 0 ? 'Needs attention' : 'All clear', trendUp: false },
    { label: 'Total Projects', value: animatedValues.value.total_projects ?? 0, icon: Layers, color: 'text-blue-600', bg: 'bg-blue-50 dark:bg-blue-500/10', border: 'border-blue-100 dark:border-blue-500/20', trend: 'All time', trendUp: null },
]);

const shortcuts = [
    { label: 'Projects', href: route('projects.index'), icon: Layers, desc: 'Manage your project portfolio', color: 'bg-indigo-600' },
    { label: 'Messages', href: route('messages.index'), icon: MessageSquare, desc: 'View contact form submissions', color: 'bg-rose-500', badge: props.stats.pending_messages },
    { label: 'Blog Posts', href: route('posts.index'), icon: FileText, desc: 'Create and manage articles', color: 'bg-emerald-600' },
];

const recentActivity = ref([
    { icon: Briefcase, text: 'New project added to portfolio', time: '2 hours ago', color: 'bg-indigo-100 text-indigo-600' },
    { icon: Mail, text: 'Contact message received', time: '5 hours ago', color: 'bg-rose-100 text-rose-600' },
    { icon: FileText, text: 'Blog post published', time: '1 day ago', color: 'bg-emerald-100 text-emerald-600' },
    { icon: Users, text: 'New newsletter subscriber', time: '2 days ago', color: 'bg-blue-100 text-blue-600' },
]);
</script>

<template>
    <Head :title="t('dashboard')" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-2">
                    <div class="flex items-center gap-3 mb-2">
                        <span class="text-2xl">{{ greeting.emoji }}</span>
                        <h2 class="text-3xl md:text-4xl font-display font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ greeting.text }}, {{ $page.props.auth.user.name.split(' ')[0] }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-4">
                        <p class="text-sm text-slate-500 dark:text-slate-400">{{ currentDate }}</p>
                        <div class="h-4 w-px bg-slate-200 dark:bg-slate-700"></div>
                        <p class="text-sm font-mono text-slate-400 dark:text-slate-500">{{ currentTime }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-2 rounded-2xl shadow-sm">
                        <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest flex items-center gap-2">
                            <Server class="w-3 h-3" /> v2.2-REF
                        </span>
                    </div>
                    <div class="bg-emerald-500 px-4 py-2 rounded-2xl shadow-lg shadow-emerald-500/20">
                        <span class="text-[10px] font-bold text-white uppercase tracking-widest flex items-center gap-2">
                            <span class="w-1.5 h-1.5 bg-white rounded-full animate-pulse"></span> ONLINE
                        </span>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-8 pb-10">
            <!-- Stats Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div
                    v-for="(stat, index) in computedStats"
                    :key="stat.label"
                    :class="[
                        'bg-white dark:bg-slate-900/50 border rounded-2xl p-6 transition-all duration-300 group overflow-hidden relative',
                        'hover:shadow-xl hover:-translate-y-1',
                        stat.border
                    ]"
                    :style="{ transitionDelay: `${index * 75}ms` }"
                >
                    <div class="absolute -top-8 -right-8 w-24 h-24 rounded-full opacity-[0.03] group-hover:opacity-[0.08] transition-opacity duration-500" :class="stat.bg"></div>
                    <div class="relative z-10">
                        <div class="flex items-center justify-between mb-4">
                            <div :class="[stat.bg, 'w-11 h-11 rounded-2xl flex items-center justify-center transition-transform group-hover:scale-110 duration-300']">
                                <component :is="stat.icon" :class="['w-5 h-5', stat.color]" />
                            </div>
                            <div v-if="stat.trendUp !== null" class="flex items-center gap-1">
                                <TrendingUp v-if="stat.trendUp" class="w-3 h-3 text-emerald-500" />
                                <ArrowUpRight v-else class="w-3 h-3 text-slate-400" />
                                <span :class="['text-[10px] font-bold', stat.trendUp ? 'text-emerald-600' : 'text-slate-400']">{{ stat.trend }}</span>
                            </div>
                        </div>
                        <div>
                            <p class="text-3xl font-display font-bold text-slate-900 dark:text-white tracking-tight mb-1">{{ stat.value }}</p>
                            <p class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 uppercase tracking-wider">{{ stat.label }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Main Content -->
                <div class="lg:col-span-2 space-y-8">
                    <!-- Quick Actions -->
                    <div>
                        <h3 class="text-lg font-display font-bold uppercase tracking-tight text-slate-900 dark:text-white mb-5">Quick Actions</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <Link v-for="item in shortcuts" :key="item.label" :href="item.href"
                                class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-5 rounded-2xl shadow-sm hover:shadow-lg transition-all group relative overflow-hidden">
                                <div v-if="item.badge" class="absolute top-3 right-3 px-2 py-0.5 bg-rose-500 text-white text-[9px] font-bold rounded-full">{{ item.badge }}</div>
                                <div :class="[item.color, 'w-10 h-10 rounded-xl flex items-center justify-center mb-4 text-white transition-transform group-hover:scale-110']">
                                    <component :is="item.icon" class="w-5 h-5" />
                                </div>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-1">{{ item.label }}</h4>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mb-4">{{ item.desc }}</p>
                                <div class="flex items-center gap-1 text-[10px] font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider group-hover:gap-2 transition-all">
                                    Open <ArrowRight class="w-3 h-3" />
                                </div>
                            </Link>
                        </div>
                    </div>

                    <!-- System Status -->
                    <div class="bg-slate-950 p-6 rounded-3xl border border-slate-800/50 shadow-2xl relative overflow-hidden font-mono">
                        <div class="absolute -top-1/2 -left-1/2 w-full h-full bg-emerald-500/5 blur-[100px] pointer-events-none"></div>
                        <div class="flex items-center justify-between mb-6 relative z-10">
                            <div class="flex items-center gap-3">
                                <div class="relative flex h-2.5 w-2.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-20"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                                </div>
                                <h3 class="text-xs font-bold uppercase tracking-[0.25em] text-emerald-500/80">SYSTEM STATUS</h3>
                            </div>
                            <span class="text-[10px] text-slate-600 font-bold tracking-widest">AES-256-GCM</span>
                        </div>
                        <div class="space-y-3 text-xs relative z-10">
                            <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 border border-white/5 hover:border-emerald-500/20 transition-all">
                                <span class="text-slate-500 font-bold tracking-tighter uppercase">CPU_LOAD</span>
                                <div class="flex items-center gap-3">
                                    <div class="w-24 h-1 bg-slate-900 rounded-full overflow-hidden"><div class="h-full bg-emerald-500 w-[24%] shadow-[0_0_8px_rgba(16,185,129,0.5)]"></div></div>
                                    <span class="text-emerald-400 font-bold w-8 text-right">24%</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-white/5 border border-white/5 hover:border-indigo-500/20 transition-all">
                                <span class="text-slate-500 font-bold tracking-tighter uppercase">MEMORY</span>
                                <div class="flex items-center gap-3">
                                    <div class="w-24 h-1 bg-slate-900 rounded-full overflow-hidden"><div class="h-full bg-indigo-500 w-[62%] shadow-[0_0_8px_rgba(99,102,241,0.5)]"></div></div>
                                    <span class="text-indigo-400 font-bold w-8 text-right">62%</span>
                                </div>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-xl bg-emerald-500/5 border border-emerald-500/10">
                                <div class="flex items-center gap-2">
                                    <Activity class="w-3.5 h-3.5 text-emerald-500" />
                                    <span class="text-slate-400 uppercase font-bold text-[10px] tracking-widest">Sync</span>
                                </div>
                                <span class="text-emerald-400 font-bold">ACTIVE</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Sidebar -->
                <div class="space-y-6">
                    <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm">
                        <div class="flex items-center gap-3 mb-5">
                            <div class="w-8 h-8 rounded-xl bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center"><Code class="w-4 h-4 text-indigo-600" /></div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 dark:text-white">Tech Stack</h3>
                        </div>
                        <div class="flex flex-wrap gap-2 mb-5">
                            <span v-for="tech in recentTechnologies" :key="tech"
                                class="px-3 py-1.5 bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-[10px] font-bold uppercase tracking-wider rounded-lg text-slate-600 dark:text-slate-400 hover:bg-indigo-50 hover:border-indigo-200 hover:text-indigo-600 transition-all cursor-default">{{ tech }}</span>
                        </div>
                        <Link href="/servicios" class="flex items-center justify-between bg-slate-900 dark:bg-white text-white dark:text-black p-4 rounded-2xl font-bold uppercase tracking-[0.15em] text-[10px] hover:bg-indigo-600 dark:hover:bg-indigo-500 transition-all">
                            <span>View All Technologies</span>
                            <ExternalLink class="w-3.5 h-3.5 group-hover:rotate-45 transition-transform" />
                        </Link>
                    </div>

                    <div class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 p-6 rounded-3xl shadow-sm">
                        <div class="flex items-center gap-3 mb-5">
                            <div class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center"><Clock class="w-4 h-4 text-amber-600" /></div>
                            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-900 dark:text-white">Recent Activity</h3>
                        </div>
                        <div class="space-y-3">
                            <div v-for="activity in recentActivity" :key="activity.text" class="flex items-start gap-3">
                                <div :class="[activity.color, 'w-7 h-7 rounded-lg flex items-center justify-center shrink-0 mt-0.5']">
                                    <component :is="activity.icon" class="w-3.5 h-3.5" />
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ activity.text }}</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">{{ activity.time }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-indigo-600 to-indigo-700 p-6 rounded-3xl shadow-xl shadow-indigo-600/20 relative overflow-hidden">
                        <div class="absolute -top-8 -right-8 w-24 h-24 bg-white/10 rounded-full blur-xl"></div>
                        <div class="relative z-10">
                            <div class="flex items-center gap-2 mb-3">
                                <Zap class="w-4 h-4 text-white fill-white" />
                                <h4 class="text-xs font-bold uppercase tracking-wider text-white">System Status</h4>
                            </div>
                            <p class="text-[11px] font-medium text-indigo-100 leading-relaxed">All systems operational. Dashboard refined and ready for use.</p>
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
