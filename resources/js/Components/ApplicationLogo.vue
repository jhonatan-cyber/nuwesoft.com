<script setup>
defineProps({
    variant: {
        type: String,
        default: 'auto',
    },
});

import nuwesoftLogo from '@/Assets/nuwesoft-logo.png';
</script>

<template>
    <div class="relative flex items-center justify-center overflow-visible py-1">
        <img
            :src="nuwesoftLogo"
            alt="NUWESOFT"
            class="h-auto w-auto max-w-full object-contain"
        />
    </div>
</template>
