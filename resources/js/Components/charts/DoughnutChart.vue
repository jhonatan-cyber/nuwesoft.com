<script setup>
import { computed, ref, onMounted } from 'vue';
import { Doughnut } from 'vue-chartjs';
import {
    Chart as ChartJS,
    ArcElement,
    Tooltip,
    Legend,
} from 'chart.js';

ChartJS.register(ArcElement, Tooltip, Legend);

const props = defineProps({
    labels: { type: Array, required: true },
    data: { type: Array, required: true },
    colors: { type: Array, default: () => ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#3b82f6', '#8b5cf6', '#ec4899', '#14b8a6'] },
    height: { type: Number, default: 280 },
});

const chartReady = ref(false);
onMounted(() => { chartReady.value = true; });

const chartData = computed(() => ({
    labels: props.labels,
    datasets: [
        {
            data: props.data,
            backgroundColor: props.colors.slice(0, props.labels.length).map(c => c + 'cc'),
            borderColor: props.colors.slice(0, props.labels.length),
            borderWidth: 2,
            hoverOffset: 8,
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    cutout: '65%',
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                color: '#94a3b8',
                font: { size: 11, weight: 'bold' },
                padding: 12,
                usePointStyle: true,
                pointStyleWidth: 8,
            },
        },
        tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.9)',
            titleColor: '#fff',
            bodyColor: '#cbd5e1',
            borderColor: 'rgba(99, 102, 241, 0.3)',
            borderWidth: 1,
            cornerRadius: 12,
            padding: 12,
            displayColors: true,
        },
    },
}));
</script>

<template>
    <div :style="{ height: height + 'px' }" class="w-full">
        <Doughnut v-if="chartReady" :data="chartData" :options="chartOptions" />
    </div>
</template>
