<script setup>
import { useToast } from '@/composables/useToast';
import { CheckCircle, XCircle, Info, AlertTriangle, X } from 'lucide-vue-next';

const { toasts, removeToast } = useToast();

const typeConfig = {
    success: {
        icon: CheckCircle,
        bg: 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-800/50',
        iconColor: 'text-emerald-500',
        bar: 'bg-emerald-500',
    },
    error: {
        icon: XCircle,
        bg: 'bg-rose-50 dark:bg-rose-900/30 border-rose-200 dark:border-rose-800/50',
        iconColor: 'text-rose-500',
        bar: 'bg-rose-500',
    },
    info: {
        icon: Info,
        bg: 'bg-indigo-50 dark:bg-indigo-900/30 border-indigo-200 dark:border-indigo-800/50',
        iconColor: 'text-indigo-500',
        bar: 'bg-indigo-500',
    },
    warning: {
        icon: AlertTriangle,
        bg: 'bg-amber-50 dark:bg-amber-900/30 border-amber-200 dark:border-amber-800/50',
        iconColor: 'text-amber-500',
        bar: 'bg-amber-500',
    },
};
</script>

<template>
    <Teleport to="body">
        <div class="fixed top-6 right-6 z-[200] flex flex-col gap-3 pointer-events-none max-w-sm w-full" role="status" aria-live="polite" aria-relevant="additions removals">
            <TransitionGroup
                enter-active-class="transition-all duration-300 ease-out"
                enter-from-class="opacity-0 translate-x-8 scale-95"
                enter-to-class="opacity-100 translate-x-0 scale-100"
                leave-active-class="transition-all duration-200 ease-in"
                leave-from-class="opacity-100 translate-x-0 scale-100"
                leave-to-class="opacity-0 translate-x-8 scale-95"
            >
                <div
                    v-for="toast in toasts"
                    :key="toast.id"
                    :class="[
                        'pointer-events-auto bg-white dark:bg-slate-950 border rounded-2xl p-4 shadow-xl flex items-start gap-3',
                        typeConfig[toast.type]?.bg || typeConfig.info.bg
                    ]"
                >
                    <!-- Icon -->
                    <component
                        :is="typeConfig[toast.type]?.icon || typeConfig.info.icon"
                        :class="['w-5 h-5 shrink-0 mt-0.5', typeConfig[toast.type]?.iconColor || typeConfig.info.iconColor]"
                    />

                    <!-- Content -->
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-medium text-slate-900 dark:text-white">{{ toast.message }}</p>
                        <button
                            v-if="toast.action"
                            @click="toast.action.handler"
                            class="mt-2 text-xs font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400 hover:underline"
                        >
                            {{ toast.action.label }}
                        </button>
                    </div>

                    <!-- Close -->
                    <button
                        @click="removeToast(toast.id)"
                        class="p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors shrink-0"
                    >
                        <X class="w-3.5 h-3.5 text-slate-400" />
                    </button>

                    <!-- Auto-dismiss progress bar -->
                    <div
                        v-if="toast.duration > 0"
                        :class="['absolute bottom-0 left-4 right-4 h-0.5 rounded-full opacity-40', typeConfig[toast.type]?.bar || typeConfig.info.bar]"
                        :style="{
                            animation: `shrink ${toast.duration}ms linear forwards`
                        }"
                    ></div>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>

<style>
@keyframes shrink {
    from { transform: scaleX(1); transform-origin: left; }
    to { transform: scaleX(0); transform-origin: left; }
}
</style>
