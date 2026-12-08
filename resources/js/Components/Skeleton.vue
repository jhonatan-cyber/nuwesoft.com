<script setup>
defineProps({
    type: { type: String, default: 'text' }, // text, card, avatar, image, stats
    count: { type: Number, default: 1 },
    class: { type: String, default: '' },
});
</script>

<template>
    <div :class="['animate-pulse', $attrs.class]">
        <!-- Text skeleton -->
        <template v-if="type === 'text'">
            <div v-for="i in count" :key="i" class="space-y-2">
                <div class="h-4 bg-slate-200 dark:bg-slate-800 rounded-lg w-full"></div>
                <div class="h-4 bg-slate-200 dark:bg-slate-800 rounded-lg w-4/5"></div>
            </div>
        </template>

        <!-- Card skeleton -->
        <template v-else-if="type === 'card'">
            <div v-for="i in count" :key="i" class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-3xl p-6 space-y-4">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 bg-slate-200 dark:bg-slate-800 rounded-2xl"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-4 bg-slate-200 dark:bg-slate-800 rounded-lg w-1/3"></div>
                        <div class="h-3 bg-slate-200 dark:bg-slate-800 rounded-lg w-2/3"></div>
                    </div>
                </div>
                <div class="space-y-2">
                    <div class="h-3 bg-slate-200 dark:bg-slate-800 rounded-lg w-full"></div>
                    <div class="h-3 bg-slate-200 dark:bg-slate-800 rounded-lg w-3/4"></div>
                </div>
            </div>
        </template>

        <!-- Stats skeleton -->
        <template v-else-if="type === 'stats'">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div v-for="i in count" :key="i" class="bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <div class="w-11 h-11 bg-slate-200 dark:bg-slate-800 rounded-2xl"></div>
                        <div class="h-4 bg-slate-200 dark:bg-slate-800 rounded-lg w-12"></div>
                    </div>
                    <div class="space-y-2">
                        <div class="h-8 bg-slate-200 dark:bg-slate-800 rounded-lg w-1/2"></div>
                        <div class="h-3 bg-slate-200 dark:bg-slate-800 rounded-lg w-2/3"></div>
                    </div>
                </div>
            </div>
        </template>

        <!-- Table skeleton -->
        <template v-else-if="type === 'table'">
            <div class="space-y-3">
                <div v-for="i in count" :key="i" class="flex items-center gap-4 p-4 bg-white dark:bg-slate-900/50 border border-slate-200 dark:border-slate-800 rounded-2xl">
                    <div class="w-10 h-10 bg-slate-200 dark:bg-slate-800 rounded-xl shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="h-4 bg-slate-200 dark:bg-slate-800 rounded-lg w-1/3"></div>
                        <div class="h-3 bg-slate-200 dark:bg-slate-800 rounded-lg w-1/2"></div>
                    </div>
                    <div class="h-8 w-8 bg-slate-200 dark:bg-slate-800 rounded-lg"></div>
                </div>
            </div>
        </template>

        <!-- Image skeleton -->
        <template v-else-if="type === 'image'">
            <div v-for="i in count" :key="i" class="bg-slate-200 dark:bg-slate-800 rounded-2xl aspect-video"></div>
        </template>
    </div>
</template>
