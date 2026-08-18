<script setup>
import { ref, watch, onMounted } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { X, CheckCircle2, AlertCircle, Info } from 'lucide-vue-next';

const page = usePage();
const show = ref(false);
const message = ref('');
const type = ref('success');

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

const flash = () => {
    const flashData = page.props.value.flash;
    if (flashData?.success) {
        message.value = flashData.success;
        type.value = 'success';
        show.value = true;
    } else if (flashData?.error) {
        message.value = flashData.error;
        type.value = 'error';
        show.value = true;
    } else if (flashData?.info) {
        message.value = flashData.info;
        type.value = 'info';
        show.value = true;
    }
};

onMounted(() => {
    flash();
});

watch(() => page.props.value.flash, () => {
    flash();
});

const dismiss = () => {
    show.value = false;
};

// Auto-dismiss after 5 seconds
watch(show, (val) => {
    if (val) {
        setTimeout(() => {
            show.value = false;
        }, 5000);
    }
});
</script>

<template>
    <transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-2 opacity-0"
    >
        <div v-if="show" class="fixed top-6 right-6 z-[100] max-w-sm">
            <div :class="[colors[type], 'flex items-center gap-3 p-4 rounded-2xl text-white shadow-2xl']">
                <component :is="icons[type]" class="w-5 h-5 shrink-0" />
                <span class="text-sm font-bold uppercase tracking-wider">{{ message }}</span>
                <button @click="dismiss" class="ml-auto p-1 hover:opacity-75 transition-opacity">
                    <X class="w-4 h-4" />
                </button>
            </div>
        </div>
    </transition>
</template>
