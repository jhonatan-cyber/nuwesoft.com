<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { onMounted, ref, computed, watch, nextTick } from 'vue';
import { useSkeletonLoader } from '@/composables/useSkeletonLoader';
import { useI18n } from 'vue-i18n';
import { usePageTracking } from '@/composables/usePageTracking';
import { useCspNonce } from '@/composables/useCspNonce';
import PublicGridBackground from '@/Components/PublicGridBackground.vue';
import PublicSiteHeader from '@/Components/PublicSiteHeader.vue';
import PublicSiteFooter from '@/Components/PublicSiteFooter.vue';
import PortfolioHero from '@/Components/PortfolioHero.vue';
import PortfolioProjectCard from '@/Components/PortfolioProjectCard.vue';
import LazyLoad from '@/Components/LazyLoad.vue';
import PortfolioStats from '@/Components/PortfolioStats.vue';
import PortfolioCta from '@/Components/PortfolioCta.vue';
import SkeletonCard from '@/Components/SkeletonCard.vue';
import {
    Code,
    Smartphone,
    Cloud,
    Zap,
    Terminal,
    Cpu,
    Database,
    Globe,
    Layers,
    Eye,
} from 'lucide-vue-next';

const props = defineProps({
    projects: { type: Array, default: () => [] },
    technologies: { type: Array, default: () => [] }
});

const { t } = useI18n();

usePageTracking()

const page = usePage();
const cspNonce = useCspNonce();
const settings = computed(() => page.props.settings || {});
const siteName = computed(() => settings.value.site_name || 'NUWESOFT');
const pageTitle = computed(() => t('portafolio.head_title').replace('NUWESOFT', siteName.value));
const pageUrl = computed(() => window.location.href);
const pageDesc = computed(() => t('portafolio.subtitle'));
const isVisible = ref(false);
const visibleStats = ref(false);

// ── Skeleton Loading ──
const { skeletonReady } = useSkeletonLoader();

// Show enough skeletons to fill complete rows in the 3-column grid
const skeletonCount = computed(() => {
    const count = props.projects.length;
    if (count === 0) return 6;
    return Math.ceil(count / 3) * 3;
});

// ── Tech Logo Lookup ──
const getTechLogo = (techName) => {
    if (!props.technologies || props.technologies.length === 0) return null;
    const exactMatch = props.technologies.find(
        tech => tech.name.toLowerCase() === techName.toLowerCase()
    );
    if (exactMatch && exactMatch.logo_url) return exactMatch.logo_url;
    const partialMatch = props.technologies.find(
        tech => techName.toLowerCase().includes(tech.name.toLowerCase()) ||
                tech.name.toLowerCase().includes(techName.toLowerCase())
    );
    if (partialMatch && partialMatch.logo_url) return partialMatch.logo_url;
    return null;
};

// ── Categories ──
const categories = [
    { key: 'all', icon: Globe, accent: 'bg-white' },
    { key: 'web', icon: Code, accent: 'bg-brutalist-pink' },
    { key: 'mobile', icon: Smartphone, accent: 'bg-brutalist-blue' },
    { key: 'cloud', icon: Cloud, accent: 'bg-brutalist-yellow' },
    { key: 'automation', icon: Zap, accent: 'bg-brutalist-pink' },
];

// Counts come from the projects this page actually received; the old hardcoded
// +12/+8/+15 numbers were invented.
const categoryHighlights = computed(() => {
    const counts = (props.projects || []).reduce((totals, project) => {
        totals[project.category] = (totals[project.category] || 0) + 1;
        return totals;
    }, {});

    return [
        { key: 'web', accent: 'bg-brutalist-pink', metric: counts.web || 0 },
        { key: 'cloud', accent: 'bg-brutalist-blue', metric: counts.cloud || 0 },
        { key: 'automation', accent: 'bg-brutalist-yellow', metric: counts.automation || 0 },
    ];
});

const activeCategory = ref('all');

// ── Projects ──
// Only real projects are shown: an empty portfolio renders the empty state
// instead of placeholder cases that would look like real client work.
const displayProjects = computed(() => {
    const list = props.projects || [];
    if (activeCategory.value === 'all') return list;
    return list.filter(p => p.category === activeCategory.value);
});

// ── Icon Resolver ──
const getIcon = (iconName) => {
    const icons = { Terminal, Code, Zap, Smartphone, Cloud, Globe, Cpu, Database, Layers, Eye };
    return icons[iconName] || Globe;
};

// ── Stats ──
// Every number here is derived from the data this page received. No uptime or
// commit counters: those were fabricated and cannot be measured from here.
const totalImages = computed(() => (props.projects || [])
    .reduce((total, project) => total + (project.images?.length || 0), 0));

const categoryCount = computed(() => new Set((props.projects || [])
    .map(project => project.category)).size);

const stats = computed(() => [
    { key: 'projects', icon: Cpu },
    { key: 'technologies', icon: Terminal },
    { key: 'images', icon: Layers },
    { key: 'categories', icon: Globe },
]);

const statTargets = computed(() => [
    (props.projects || []).length,
    (props.technologies || []).length,
    totalImages.value,
    categoryCount.value,
]);

const animatedStats = ref(statTargets.value.map(() => 0));

// Recompute animatedStats when the underlying data changes
watch(statTargets, () => {
    animatedStats.value = statTargets.value.map(() => 0);
});

const animateCounters = () => {
    visibleStats.value = true;
    stats.value.forEach((_, idx) => {
        const target = statTargets.value[idx];
        const duration = 2000;
        const steps = 60;
        const increment = target / steps;
        let current = 0;
        let step = 0;
        const interval = setInterval(() => {
            step++;
            current = Math.min(current + increment, target);
            animatedStats.value[idx] = current;
            if (step >= steps) {
                clearInterval(interval);
                animatedStats.value[idx] = target;
            }
        }, duration / steps);
    });
};

// ── Scroll-sync Counter Trigger ──
const statsComponentRef = ref(null);

onMounted(() => {
    isVisible.value = true;

    const start = () => nextTick(() => animateCounters());
    if (skeletonReady.value) {
        start();
    } else {
        const stop = watch(skeletonReady, (ready) => {
            if (ready) {
                start();
                stop();
            }
        });
    }
});

// ── Lightbox ──

// ── JSON-LD Structured Data ──
const portfolioJsonLd = computed(() => {
    const projectList = (props.projects || []).map((project, index) => ({
        '@type': 'ListItem',
        'position': index + 1,
        'item': {
            '@type': 'CreativeWork',
            'name': project.name,
            'description': project.desc,                'url': `${window.location.origin}/portafolio/${project.slug || project.id}`,
            'genre': project.category,
            ...(project.images?.length ? { 'image': project.images[0].image_url } : {}),
        },
    }));

    return [{
        '@context': 'https://schema.org',
        '@type': 'ItemList',
        'name': `${siteName.value} — Portafolio`,
        'description': t('portafolio.subtitle'),
        'numberOfItems': projectList.length,
        'itemListElement': projectList,
    }];
});
</script>

<template>
  <Head :title="pageTitle">
    <meta
      name="description"
      :content="pageDesc"
    >
    <meta
      property="og:title"
      :content="pageTitle"
    >
    <meta
      property="og:description"
      :content="pageDesc"
    >
    <meta
      property="og:type"
      content="website"
    >
    <meta
      property="og:url"
      :content="pageUrl"
    >
    <meta
      name="twitter:card"
      content="summary_large_image"
    >
    <meta
      name="twitter:title"
      :content="pageTitle"
    >
    <meta
      name="twitter:description"
      :content="pageDesc"
    >
    <link
      rel="canonical"
      :href="pageUrl"
    >
  </Head>

  <Teleport to="head">
    <!-- JSON-LD serialized with JSON.stringify(); the slot renders no raw markup -->
    <!-- eslint-disable vue/no-v-html, vue/no-v-text-v-html-on-component -->
    <component
      :is="'script'"
      v-for="(schema, idx) in portfolioJsonLd"
      :key="idx"
      :nonce="cspNonce"
      type="application/ld+json"
      v-html="JSON.stringify(schema)"
    />
    <!-- eslint-enable vue/no-v-html, vue/no-v-text-v-html-on-component -->
  </Teleport>

  <div class="min-h-screen overflow-x-hidden bg-white font-sans text-black selection:bg-brutalist-yellow selection:text-black dark:bg-black dark:text-white">
    <PublicGridBackground />
    <PublicSiteHeader />

    <main
      id="main-content"
      class="pt-32 pb-24 relative z-10"
    >
      <PortfolioHero
        :categories="categories"
        :active-category="activeCategory"
        :category-highlights="categoryHighlights"
        @update:active-category="activeCategory = $event"
      />

      <!-- ═══ Projects Grid ═══ -->
      <section class="px-6 mb-24">
        <div class="max-w-[1400px] mx-auto">
          <Transition
            name="fade"
            mode="out-in"
          >
            <!-- Skeleton Grid (while loading) -->
            <div
              v-if="!skeletonReady"
              key="skeleton"
              class="grid grid-cols-1 gap-8 md:grid-cols-2 xl:grid-cols-3"
            >
              <SkeletonCard
                v-for="i in skeletonCount"
                :key="'skel-' + i"
              />
            </div>

            <!-- Cards Grid (loaded) -->
            <div
              v-else
              key="cards"
            >
              <TransitionGroup
                name="project-grid"
                tag="div"
                class="grid grid-cols-1 gap-8 md:grid-cols-2 xl:grid-cols-3"
              >
                <LazyLoad
                  v-for="(project, i) in displayProjects"
                  :key="project.id"
                  root-margin="300px"
                >
                  <PortfolioProjectCard
                    :project="project"
                    :index="i"
                    :get-tech-logo="getTechLogo"
                    :get-icon="getIcon"
                  />
                </LazyLoad>
              </TransitionGroup>

              <!-- Empty State -->
              <Transition name="fade">
                <div
                  v-if="displayProjects.length === 0"
                  class="border-4 border-black bg-white p-10 text-center shadow-brutalist dark:border-white dark:bg-zinc-950 dark:shadow-brutalist-white"
                >
                  <div class="mb-6 inline-flex items-center justify-center w-20 h-20 border-4 border-black bg-brutalist-yellow">
                    <Zap class="w-10 h-10 text-black" />
                  </div>
                  <p class="text-sm font-black uppercase tracking-[0.28em] text-brutalist-pink">
                    {{ t('portafolio.empty_label') }}
                  </p>
                  <h3 class="mt-4 text-4xl font-display font-black uppercase italic leading-none">
                    {{ t('portafolio.empty_title') }}
                  </h3>
                  <p class="mx-auto mt-6 max-w-2xl text-lg font-black uppercase leading-tight opacity-75">
                    {{ t('portafolio.empty_text') }}
                  </p>
                </div>
              </Transition>
            </div>
          </Transition>
        </div>
      </section>

      <PortfolioStats
        ref="statsComponentRef"
        :key="stats[0].key"
        :stats="stats"
        :animated-stats="animatedStats"
        :visible-stats="visibleStats"
      />

      <PortfolioCta :is-visible="isVisible" />
    </main>

    <PublicSiteFooter />
  </div>
</template>

<style src="./portafolio.css"></style>
