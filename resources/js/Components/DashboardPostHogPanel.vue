<script setup>
import { computed } from 'vue';
import { TrendingUp, Flag, Info } from 'lucide-vue-next';
import { usePostHog } from '@/composables/usePostHog';

const { allFlags } = usePostHog();
const posthogConfigured = computed(() => !!import.meta.env.VITE_POSTHOG_KEY);

// Only flags actually resolved for this session. Traffic, events and funnels
// live in PostHog itself, so this panel does not invent numbers for them.
const activeFlags = computed(() => {
    const flags = allFlags();
    return Object.entries(flags).filter(([, value]) => value).map(([key]) => key);
});
</script>

<template>
  <!-- PostHog feature flags (real session state) -->
  <div
    v-if="posthogConfigured"
    class="mb-8"
  >
    <div class="flex items-center gap-4 mb-6">
      <TrendingUp class="w-5 h-5 text-neutral-500" />
      <h3 class="text-xl font-display font-bold uppercase tracking-tight text-neutral-900 dark:text-white">
        POSTHOG ANALYTICS
      </h3>
      <div class="flex-1 h-px bg-neutral-100 dark:bg-neutral-800" />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div class="bg-white dark:bg-black border border-neutral-200 dark:border-neutral-800 p-5 rounded-2xl shadow-sm">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-8 h-8 rounded-xl bg-brutalist-pink/10 flex items-center justify-center">
            <Flag class="w-4 h-4 text-brutalist-pink" />
          </div>
          <span class="text-label font-bold uppercase tracking-widest text-neutral-500">FEATURE FLAGS</span>
        </div>
        <p class="text-2xl font-display font-bold">
          {{ activeFlags.length }}
        </p>
        <p class="text-label text-neutral-400 uppercase tracking-wider mt-1">
          Activos en esta sesión
        </p>
      </div>

      <div class="bg-neutral-50 dark:bg-neutral-900 border border-dashed border-neutral-200 dark:border-neutral-800 p-5 rounded-2xl">
        <div class="flex items-center gap-2 mb-2">
          <Info class="w-4 h-4 text-neutral-400" />
          <span class="text-label font-bold uppercase tracking-widest text-neutral-500">MÉTRICAS</span>
        </div>
        <p class="text-body-sm text-neutral-500 dark:text-neutral-400 leading-relaxed">
          El tráfico, los eventos y los embudos se consultan en el panel de PostHog. Acá solo se muestra el estado real de los feature flags.
        </p>
      </div>
    </div>

    <div
      v-if="activeFlags.length > 0"
      class="mt-4 p-4 bg-brutalist-yellow/5 border border-brutalist-yellow/20 rounded-2xl"
    >
      <div class="flex items-center gap-2 mb-2">
        <Flag class="w-4 h-4 text-brutalist-yellow" />
        <span class="text-label font-bold uppercase tracking-widest text-neutral-600 dark:text-neutral-400">FLAGS ACTIVOS</span>
      </div>
      <div class="flex flex-wrap gap-2">
        <span
          v-for="flag in activeFlags"
          :key="flag"
          class="px-3 py-1 bg-brutalist-yellow/20 border border-brutalist-yellow/40 text-label font-bold uppercase tracking-wider rounded-lg text-brutalist-yellow-800 dark:text-brutalist-yellow-200"
        >
          {{ flag }}
        </span>
      </div>
    </div>
  </div>

  <!-- PostHog Not Configured -->
  <div
    v-else
    class="mb-8"
  >
    <div class="flex items-center gap-4 mb-6">
      <TrendingUp class="w-5 h-5 text-neutral-400" />
      <h3 class="text-xl font-display font-bold uppercase tracking-tight text-neutral-500">
        POSTHOG ANALYTICS
      </h3>
      <div class="flex-1 h-px bg-neutral-100 dark:bg-neutral-800" />
    </div>
    <div class="bg-neutral-50 dark:bg-neutral-900 border border-dashed border-neutral-200 dark:border-neutral-800 p-6 rounded-2xl">
      <p class="text-body-sm font-bold uppercase tracking-widest text-neutral-400">
        Configurá <code class="px-2 py-0.5 bg-neutral-200 dark:bg-neutral-700 rounded">POSTHOG_KEY</code> en tu <code class="px-2 py-0.5 bg-neutral-200 dark:bg-neutral-700 rounded">.env</code> para activar analytics.
      </p>
    </div>
  </div>
</template>
