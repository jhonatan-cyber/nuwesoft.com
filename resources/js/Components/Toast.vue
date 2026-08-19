<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import { CheckCircle, AlertTriangle, X, Info } from 'lucide-vue-next';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const toasts = ref([]);
let toastId = 0;

const icons = {
    success: CheckCircle,
    error: AlertTriangle,
    info: Info,
};

const colors = {
    success: 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300',
    error: 'bg-rose-50 dark:bg-rose-900/30 border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300',
    info: 'bg-blue-50 dark:bg-blue-900/30 border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-300',
};

const iconColors = {
    success: 'text-emerald-500',
    error: 'text-rose-500',
    info: 'text-blue-500',
};

const addToast = (message, type = 'success') => {
    const id = ++toastId;
    toasts.value.push({ id, message, type });
    setTimeout(() => removeToast(id), 4000);
};

const removeToast = (id) => {
    toasts.value = toasts.value.filter(t => t.id !== id);
};

watch(() => page.props.flash, (flash) => {
    if (flash?.success) addToast(flash.success, 'success');
    if (flash?.error) addToast(flash.error, 'error');
    if (flash?.info) addToast(flash.info, 'info');
}, { immediate: true, deep: true });
</script>

<template>
    <div class="fixed top-6 right-6 z-[100] space-y-3 max-w-sm w-full pointer-events-none">
        <TransitionGroup
            enter-active-class="transition-all duration-300 ease-out"
            enter-from-class="translate-x-full opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition-all duration-200 ease-in"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-full opacity-0"
        >
            <div v-for="toast in toasts" :key="toast.id"
                :class="[colors[toast.type], 'pointer-events-auto flex items-center gap-3 p-4 rounded-2xl border shadow-lg backdrop-blur-sm']">
                <component :is="icons[toast.type]" :class="['w-5 h-5 shrink-0', iconColors[toast.type]]" />
                <p class="flex-1 text-sm font-bold">{{ toast.message }}</p>
                <button @click="removeToast(toast.id)" class="p-1 rounded-lg hover:bg-black/5 dark:hover:bg-white/5 transition-colors shrink-0">
                    <X class="w-4 h-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
