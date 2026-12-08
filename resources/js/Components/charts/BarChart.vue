<script setup>
import { computed, ref, onMounted } from 'vue';
import { Bar } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    BarElement,
    Title,
    Tooltip,
    Legend,
} from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

const props = defineProps({
    labels: { type: Array, required: true },
    data: { type: Array, required: true },
    label: { type: String, default: '' },
    color: { type: String, default: '#6366f1' },
    backgroundColor: { type: String, default: '' },
    height: { type: Number, default: 280 },
    showLegend: { type: Boolean, default: false },
});

const chartReady = ref(false);
onMounted(() => { chartReady.value = true; });

const chartData = computed(() => ({
    labels: props.labels,
    datasets: [
        {
            label: props.label,
            data: props.data,
            backgroundColor: props.backgroundColor || props.color + '99',
            borderColor: props.color,
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
            hoverBackgroundColor: props.color,
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: { display: props.showLegend },
        tooltip: {
            backgroundColor: 'rgba(15, 23, 42, 0.9)',
            titleColor: '#fff',
            bodyColor: '#cbd5e1',
            borderColor: 'rgba(99, 102, 241, 0.3)',
            borderWidth: 1,
            cornerRadius: 12,
            padding: 12,
            titleFont: { weight: 'bold', size: 13 },
            bodyFont: { size: 12 },
            displayColors: false,
        },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: {
                color: '#94a3b8',
                font: { size: 10, weight: 'bold' },
                maxRotation: 45,
            },
            border: { display: false },
        },
        y: {
            grid: { color: 'rgba(148, 163, 184, 0.1)' },
            ticks: {
                color: '#94a3b8',
                font: { size: 10, weight: 'bold' },
                stepSize: 1,
            },
            border: { display: false },
            beginAtZero: true,
        },
    },
}));
</script>

<template>
    <div :style="{ height: height + 'px' }" class="w-full">
        <Bar v-if="chartReady" :data="chartData" :options="chartOptions" />
    </div>
</template>
