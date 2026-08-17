<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import {
  Tooltip,
  TooltipContent,
  TooltipProvider,
  TooltipTrigger,
} from '@/Components/ui/tooltip';
import { Database } from 'lucide-vue-next';

const { t } = useI18n();

// queueStats llega desde HandleInertiaRequests (solo usuarios autenticados).
const stats = computed(() => usePage().props.queueStats ?? { pending: 0, failed: 0 });

const pending = computed(() => Number(stats.value.pending) || 0);
const failed = computed(() => Number(stats.value.failed) || 0);

const label = computed(() => {
  if (failed.value > 0) {
    return t('queue.status', { pending: pending.value, failed: failed.value });
  }
  if (pending.value > 0) {
    return t('queue.pending_only', { pending: pending.value });
  }

  return t('queue.idle');
});
</script>

<template>
  <TooltipProvider :delay-duration="0">
    <Tooltip>
      <!-- role="status": anuncia el estado a lectores de pantalla sin necesitar foco -->
      <TooltipTrigger as-child>
        <div
          role="status"
          :aria-label="label"
          class="relative flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-slate-500 shadow-sm transition-colors dark:border-slate-700/50 dark:bg-slate-900 dark:text-slate-400"
        >
          <Database class="h-4 w-4" />
          <span
            v-if="pending > 0"
            class="flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-400 px-1 text-[9px] font-bold text-black"
          >
            {{ pending }}
          </span>
          <span
            v-if="failed > 0"
            class="flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-bold text-white shadow-lg shadow-rose-500/30"
          >
            {{ failed }}
          </span>
        </div>
      </TooltipTrigger>
      <TooltipContent class="rounded-xl border-slate-200 bg-white text-[10px] font-bold uppercase tracking-widest text-slate-700 shadow-xl dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300">
        {{ label }}
      </TooltipContent>
    </Tooltip>
  </TooltipProvider>
</template>
