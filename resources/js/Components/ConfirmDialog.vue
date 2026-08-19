<script setup>
import { ref, watch, nextTick } from 'vue';
import { AlertTriangle, Info, Trash2 } from 'lucide-vue-next';
import { useFocusTrap } from '@/composables/useFocusTrap';

const props = defineProps({
    open: { type: Boolean, default: false },
    title: { type: String, default: 'Are you sure?' },
    description: { type: String, default: 'This action cannot be undone.' },
    confirmText: { type: String, default: 'Confirm' },
    cancelText: { type: String, default: 'Cancel' },
    variant: { type: String, default: 'danger' }, // danger, warning, info
});

const emit = defineEmits(['update:open', 'confirm', 'cancel']);

const internalOpen = ref(props.open);
const dialogRef = ref(null);
const confirmBtnRef = ref(null);
const titleId = `confirm-dialog-title-${Math.random().toString(36).slice(2, 8)}`;
const descId = `confirm-dialog-desc-${Math.random().toString(36).slice(2, 8)}`;

const { activate, deactivate } = useFocusTrap(dialogRef);

watch(() => props.open, async (val) => {
    internalOpen.value = val;
    if (val) {
        await nextTick();
        activate();
    } else {
        deactivate();
    }
});
watch(internalOpen, (val) => { emit('update:open', val); });

const handleConfirm = () => {
    emit('confirm');
    internalOpen.value = false;
};

const handleCancel = () => {
    emit('cancel');
    internalOpen.value = false;
};

const handleBackdropClick = () => {
    handleCancel();
};

const handleKeydown = (e) => {
    if (e.key === 'Escape') {
        handleCancel();
    }
};

const variantConfig = {
    danger: {
        icon: Trash2,
        iconBg: 'bg-rose-100 dark:bg-rose-900/30',
        iconColor: 'text-rose-600 dark:text-rose-400',
        button: 'bg-rose-600 hover:bg-rose-700 text-white shadow-lg shadow-rose-600/20',
    },
    warning: {
        icon: AlertTriangle,
        iconBg: 'bg-amber-100 dark:bg-amber-900/30',
        iconColor: 'text-amber-600 dark:text-amber-400',
        button: 'bg-amber-600 hover:bg-amber-700 text-white shadow-lg shadow-amber-600/20',
    },
    info: {
        icon: Info,
        iconBg: 'bg-indigo-100 dark:bg-indigo-900/30',
        iconColor: 'text-indigo-600 dark:text-indigo-400',
        button: 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-lg shadow-indigo-600/20',
    },
};

const config = variantConfig[props.variant] || variantConfig.danger;
</script>

<template>
    <Teleport to="body">
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="internalOpen"
                class="fixed inset-0 z-[100] flex items-center justify-center p-6"
                @click.self="handleBackdropClick"
                @keydown="handleKeydown"
                role="presentation"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                    @click="handleBackdropClick"
                    aria-hidden="true"
                ></div>

                <!-- Dialog -->
                <div
                    ref="dialogRef"
                    role="dialog"
                    aria-modal="true"
                    :aria-labelledby="titleId"
                    :aria-describedby="descId"
                    class="relative w-full max-w-md bg-white dark:bg-slate-950 border border-slate-200 dark:border-slate-800 rounded-3xl shadow-2xl p-8 transform transition-all"
                >
                    <!-- Icon -->
                    <div :class="['w-14 h-14 rounded-2xl flex items-center justify-center mb-6', config.iconBg]" aria-hidden="true">
                        <component :is="config.icon" :class="['w-7 h-7', config.iconColor]" />
                    </div>

                    <!-- Title -->
                    <h3
                        :id="titleId"
                        class="text-xl font-display font-bold uppercase tracking-tight text-slate-900 dark:text-white mb-2"
                    >
                        {{ title }}
                    </h3>

                    <!-- Description -->
                    <p
                        :id="descId"
                        class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed mb-8"
                    >
                        {{ description }}
                    </p>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3" role="group" aria-label="Dialog actions">
                        <button
                            @click="handleCancel"
                            class="px-6 py-3 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 text-xs font-bold uppercase tracking-widest hover:bg-slate-50 dark:hover:bg-slate-800 transition-all"
                        >
                            {{ cancelText }}
                        </button>
                        <button
                            ref="confirmBtnRef"
                            @click="handleConfirm"
                            :class="['px-6 py-3 rounded-2xl text-xs font-bold uppercase tracking-widest transition-all hover:scale-[1.02] active:scale-[0.98]', config.button]"
                        >
                            {{ confirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </transition>
    </Teleport>
</template>

<style scoped>
.font-display { font-family: 'Space Grotesk', system-ui, sans-serif; }
</style>
