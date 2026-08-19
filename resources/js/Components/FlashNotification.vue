<script setup>
import { ref, watch, onMounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import { X, CheckCircle2, AlertCircle, Info, Undo2 } from 'lucide-vue-next';

const page = usePage();
const toasts = ref([]);

const icons = {
    success: CheckCircle2,
    error: AlertCircle,
    info: Info,
};

const colors = {
    success: 'bg-emerald-500',
    error: 'bg-rose-500',
    info: 'bg-blue-500',
};

const borderColors = {
    success: 'border-emerald-400',
    error: 'border-rose-400',
    info: 'border-blue-400',
};

let toastId = 0;

const addToast = (message, type = 'success', undoUrl = null) => {
    const id = ++toastId;
    toasts.value.push({ id, message, type, undoUrl, visible: true });
    
    setTimeout(() => {
        removeToast(id);
    }, 5000);
};

const removeToast = (id) => {
    const idx = toasts.value.findIndex(t => t.id === id);
    if (idx > -1) {
        toasts.value[idx].visible = false;
        setTimeout(() => {
            toasts.value = toasts.value.filter(t => t.id !== id);
        }, 300);
    }
};

const undo = (toast) => {
    if (toast.undoUrl) {
        router.visit(toast.undoUrl);
    }
    removeToast(toast.id);
};

const flash = () => {
    const flashData = page.props.value.flash;
    if (flashData?.success) {
        addToast(flashData.success, 'success');
    } else if (flashData?.error) {
        addToast(flashData.error, 'error');
    } else if (flashData?.info) {
        addToast(flashData.info, 'info');
    }
};

onMounted(() => { flash(); });
watch(() => page.props.value.flash, () => { flash(); });
</script>

<template>
    <div class="fixed top-6 right-6 z-[100] space-y-3 max-w-sm" role="status" aria-live="polite" aria-relevant="additions removals">
        <TransitionGroup
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="translate-x-full opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-full opacity-0"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                :class="[
                    'flex items-center gap-3 p-4 rounded-2xl text-white shadow-2xl border-l-4 transition-opacity duration-300',
                    colors[toast.type],
                    borderColors[toast.type],
                    toast.visible ? 'opacity-100' : 'opacity-0'
                ]"
            >
                <component :is="icons[toast.type]" class="w-5 h-5 shrink-0" />
                <span class="text-sm font-bold uppercase tracking-wider flex-1">{{ toast.message }}</span>
                <button
                    v-if="toast.undoUrl"
                    @click="undo(toast)"
                    class="p-1 hover:bg-white/20 rounded-lg transition-colors shrink-0"
                    title="Undo"
                >
                    <Undo2 class="w-4 h-4" />
                </button>
                <button @click="removeToast(toast.id)" class="p-1 hover:bg-white/20 rounded-lg transition-colors shrink-0">
                    <X class="w-4 h-4" />
                </button>
            </div>
        </TransitionGroup>
    </div>
</template>
