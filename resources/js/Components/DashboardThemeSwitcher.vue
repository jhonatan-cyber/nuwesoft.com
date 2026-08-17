<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { Sun, Moon, Monitor } from 'lucide-vue-next';
import {
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@/Components/ui/tooltip';

const { t } = useI18n();
const theme = ref('system');

const updateTheme = () => {
    const html = document.documentElement;
    const isDark = 
        theme.value === 'dark' || 
        (theme.value === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    
    if (isDark) {
        html.classList.add('dark');
    } else {
        html.classList.remove('dark');
    }
    
    localStorage.setItem('theme', theme.value);
};

onMounted(() => {
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        theme.value = savedTheme;
    }
    updateTheme();
    
    // Listen for system changes if in system mode
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
        if (theme.value === 'system') {
            updateTheme();
        }
    });
});

watch(theme, () => {
    updateTheme();
});

const toggleTheme = (newTheme) => {
    theme.value = newTheme;
};

const options = computed(() => [
    { key: 'light', label: t('theme.light'), icon: Sun, aria: t('theme.light') },
    { key: 'dark', label: t('theme.dark'), icon: Moon, aria: t('theme.dark') },
    { key: 'system', label: t('theme.system'), icon: Monitor, aria: t('theme.system') },
]);
</script>

<template>
    <TooltipProvider :delay-duration="0">
        <div class="flex items-center p-1 bg-slate-100/50 dark:bg-slate-800/50 backdrop-blur-md border border-slate-200 dark:border-slate-700/50 rounded-xl shadow-sm">
            <Tooltip v-for="option in options" :key="option.key">
                <TooltipTrigger as-child>
                    <button 
                        @click="toggleTheme(option.key)"
                        :aria-label="option.aria"
                        :aria-pressed="theme === option.key"
                        :class="[
                            'p-1.5 rounded-lg transition-all duration-300 flex items-center justify-center',
                            theme === option.key 
                                ? 'bg-white dark:bg-slate-700 text-indigo-600 dark:text-indigo-400 shadow-sm' 
                                : 'text-slate-500 hover:text-slate-900 dark:hover:text-slate-100'
                        ]"
                    >
                        <component :is="option.icon" class="w-4 h-4" />
                    </button>
                </TooltipTrigger>
                <TooltipContent class="rounded-xl border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-xl text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300">
                    {{ option.label }}
                </TooltipContent>
            </Tooltip>
        </div>
    </TooltipProvider>
</template>
