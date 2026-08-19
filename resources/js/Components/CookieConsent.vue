<script setup>
import { ref, onMounted } from 'vue';
import { Cookie, X } from 'lucide-vue-next';
import { Button } from '@/Components/ui/button';

const isVisible = ref(false);

onMounted(() => {
    const consent = localStorage.getItem('cookie-consent');
    if (!consent) {
        setTimeout(() => { isVisible.value = true; }, 2000);
    }
});

const accept = () => {
    localStorage.setItem('cookie-consent', 'accepted');
    isVisible.value = false;
};

const decline = () => {
    localStorage.setItem('cookie-consent', 'declined');
    isVisible.value = false;
};
</script>

<template>
    <transition
        enter-active-class="transition duration-500 ease-out"
        enter-from-class="translate-y-full opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-300 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="translate-y-full opacity-0"
    >
        <div v-if="isVisible" class="fixed bottom-0 left-0 right-0 z-[80] p-4 md:p-6">
            <div class="max-w-4xl mx-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-2xl p-6 flex flex-col md:flex-row items-start md:items-center gap-4">
                <div class="flex items-center gap-3 shrink-0">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                        <Cookie class="w-5 h-5 text-amber-600" />
                    </div>
                </div>
                <div class="flex-1">
                    <h4 class="text-sm font-bold text-slate-900 dark:text-white mb-1">We use cookies</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        We use essential cookies to ensure our website works properly. Optional analytics cookies help us improve your experience.
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <Button variant="outline" size="sm" @click="decline" class="rounded-xl text-xs">Decline</Button>
                    <Button size="sm" @click="accept" class="bg-indigo-600 hover:bg-indigo-700 rounded-xl text-xs">Accept All</Button>
                </div>
            </div>
        </div>
    </transition>
</template>
