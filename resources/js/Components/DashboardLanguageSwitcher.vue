<script setup>
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { persistLocale } from '@/i18n';
import { Button } from '@/Components/ui/button';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from '@/Components/ui/dropdown-menu';
import {
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@/Components/ui/tooltip';
import { Languages, ChevronDown } from 'lucide-vue-next';

const { locale, t } = useI18n();
const tooltipOpen = ref(false);

const changeLanguage = (lang) => {
  locale.value = lang;
  persistLocale(lang);
};

// El span del TooltipTrigger no es focusable: abrimos el tooltip con foco/desenfoque real del botón
const openTooltip = () => { tooltipOpen.value = true; };
const closeTooltip = () => { tooltipOpen.value = false; };
</script>

<template>
  <TooltipProvider :delay-duration="0">
    <Tooltip v-model:open="tooltipOpen">
      <TooltipTrigger as="span" class="inline-flex">
        <DropdownMenu>
          <DropdownMenuTrigger as-child>
            <Button @focusin="openTooltip" @focusout="closeTooltip" variant="ghost" class="h-9 px-3 gap-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800/50 border border-slate-200 dark:border-slate-700/50 transition-all text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 shadow-sm">
              <Languages class="w-4 h-4 text-slate-400" />
              <span class="sm:hidden">{{ locale === 'es' ? 'ES' : 'EN' }}</span>
              <span class="hidden sm:inline">{{ locale === 'es' ? 'Español' : 'English' }}</span>
              <ChevronDown class="w-3 h-3 text-slate-400" />
            </Button>
          </DropdownMenuTrigger>
          <DropdownMenuContent align="end" class="w-32 mt-2 p-1.5 rounded-2xl border-slate-200 dark:border-slate-800 shadow-xl bg-white/90 dark:bg-black/90 backdrop-blur-xl">
            <DropdownMenuItem @click="changeLanguage('es')" :class="[
              'cursor-pointer rounded-xl px-3 py-2 text-xs font-bold transition-colors',
              locale === 'es' ? 'bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' : 'text-slate-600 dark:text-slate-400 focus:bg-slate-100 dark:focus:bg-slate-800/50'
            ]">
              Español
            </DropdownMenuItem>
            <DropdownMenuItem @click="changeLanguage('en')" :class="[
              'cursor-pointer rounded-xl px-3 py-2 text-xs font-bold transition-colors',
              locale === 'en' ? 'bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400' : 'text-slate-600 dark:text-slate-400 focus:bg-slate-100 dark:focus:bg-slate-800/50'
            ]">
              English
            </DropdownMenuItem>
          </DropdownMenuContent>
        </DropdownMenu>
      </TooltipTrigger>
      <TooltipContent class="rounded-xl border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-950 shadow-xl text-[10px] font-bold uppercase tracking-widest text-slate-700 dark:text-slate-300">
        {{ t('language_switch') }}
      </TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>
