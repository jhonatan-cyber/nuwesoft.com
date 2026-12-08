<script setup>
import { computed } from 'vue';

const props = defineProps({
    icon: { type: Object, required: true },
    title: { type: String, required: true },
    description: { type: String, default: '' },
    actionText: { type: String, default: '' },
    actionRoute: { type: String, default: '' },
    actionHandler: { type: Function, default: null },
    color: { type: String, default: 'indigo' },
});

const colorClasses = computed(() => {
    const colors = {
        indigo: {
            bg: 'bg-indigo-50 dark:bg-indigo-500/10',
            icon: 'text-indigo-400 dark:text-indigo-500/40',
            border: 'border-indigo-100 dark:border-indigo-500/20',
            button: 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-600/20',
            dot: 'bg-indigo-400',
        },
        rose: {
            bg: 'bg-rose-50 dark:bg-rose-500/10',
            icon: 'text-rose-400 dark:text-rose-500/40',
            border: 'border-rose-100 dark:border-rose-500/20',
            button: 'bg-rose-600 hover:bg-rose-700 text-white shadow-lg shadow-rose-600/20',
            dot: 'bg-rose-400',
        },
        emerald: {
            bg: 'bg-emerald-50 dark:bg-emerald-500/10',
            icon: 'text-emerald-400 dark:text-emerald-500/40',
            border: 'border-emerald-100 dark:border-emerald-500/20',
            button: 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-lg shadow-emerald-600/20',
            dot: 'bg-emerald-400',
        },
        amber: {
            bg: 'bg-amber-50 dark:bg-amber-500/10',
            icon: 'text-amber-400 dark:text-amber-500/40',
            border: 'border-amber-100 dark:border-amber-500/20',
            button: 'bg-amber-600 hover:bg-amber-700 text-white shadow-lg shadow-amber-600/20',
            dot: 'bg-amber-400',
        },
        purple: {
            bg: 'bg-purple-50 dark:bg-purple-500/10',
            icon: 'text-purple-400 dark:text-purple-500/40',
            border: 'border-purple-100 dark:border-purple-500/20',
            button: 'bg-purple-600 hover:bg-purple-700 text-white shadow-lg shadow-purple-600/20',
            dot: 'bg-purple-400',
        },
        slate: {
            bg: 'bg-slate-50 dark:bg-slate-800',
            icon: 'text-slate-300 dark:text-slate-600',
            border: 'border-slate-100 dark:border-slate-800',
            button: 'bg-slate-900 hover:bg-slate-800 text-white dark:bg-white dark:hover:bg-slate-100 dark:text-slate-900 shadow-lg',
            dot: 'bg-slate-300',
        },
    };
    return colors[props.color] || colors.indigo;
});
</script>

<template>
    <div class="flex flex-col items-center justify-center py-20 px-8 bg-white/50 dark:bg-slate-900/30 border-2 border-dashed rounded-[3rem] transition-all"
         :class="colorClasses.border">
        
        <!-- Decorative background pattern -->
        <div class="relative mb-8">
            <!-- Animated rings -->
            <div class="absolute inset-0 -m-6 rounded-full opacity-20 animate-pulse"
                 :class="colorClasses.bg"></div>
            <div class="absolute inset-0 -m-3 rounded-full opacity-30"
                 :class="colorClasses.bg"></div>
            
            <!-- Icon container -->
            <div class="relative w-20 h-20 rounded-3xl flex items-center justify-center shadow-sm"
                 :class="[colorClasses.bg, 'border', colorClasses.border]">
                <component :is="icon" :class="['w-10 h-10', colorClasses.icon]" />
            </div>
        </div>

        <!-- Title -->
        <h3 class="text-xl font-display font-bold uppercase tracking-tight text-slate-400 dark:text-slate-500 text-center">
            {{ title }}
        </h3>

        <!-- Description -->
        <p v-if="description" class="text-xs font-medium text-slate-400 dark:text-slate-500 uppercase tracking-[0.15em] mt-3 text-center max-w-md leading-relaxed">
            {{ description }}
        </p>

        <!-- CTA Button -->
        <div v-if="actionText" class="mt-8">
            <button
                v-if="actionHandler"
                @click="actionHandler"
                class="inline-flex items-center gap-2.5 px-8 py-4 rounded-2xl font-bold uppercase tracking-widest text-xs transition-all hover:scale-105 active:scale-95 shadow-xl"
                :class="colorClasses.button"
            >
                <slot name="action-icon">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </slot>
                {{ actionText }}
            </button>
            <a
                v-else-if="actionRoute"
                :href="actionRoute"
                class="inline-flex items-center gap-2.5 px-8 py-4 rounded-2xl font-bold uppercase tracking-widest text-xs transition-all hover:scale-105 active:scale-95 shadow-xl"
                :class="colorClasses.button"
            >
                <slot name="action-icon">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </slot>
                {{ actionText }}
            </a>
        </div>

        <!-- Subtle hint -->
        <div class="flex items-center gap-2 mt-6">
            <div class="w-1.5 h-1.5 rounded-full" :class="colorClasses.dot"></div>
            <span class="text-[10px] font-bold text-slate-300 dark:text-slate-600 uppercase tracking-[0.2em]">
                <slot name="hint">Start by creating your first item</slot>
            </span>
        </div>
    </div>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
