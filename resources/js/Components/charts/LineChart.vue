<script setup>
import { computed, ref, onMounted } from 'vue';
import { Line } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Legend, Filler);

const props = defineProps({
    labels: { type: Array, required: true },
    data: { type: Array, required: true },
    label: { type: String, default: '' },
    color: { type: String, default: '#6366f1' },
    fillColor: { type: String, default: '' },
    height: { type: Number, default: 280 },
    showLegend: { type: Boolean, default: false },
    tension: { type: Number, default: 0.4 },
    stepped: { type: Boolean, default: false },
});

const chartReady = ref(false);
onMounted(() => { chartReady.value = true; });

const chartData = computed(() => ({
    labels: props.labels,
    datasets: [
        {
            label: props.label,
            data: props.data,
            borderColor: props.color,
            backgroundColor: props.fillColor || props.color + '15',
            borderWidth: 2.5,
            pointRadius: 4,
            pointHoverRadius: 7,
            pointBackgroundColor: '#fff',
            pointBorderColor: props.color,
            pointBorderWidth: 2,
            pointHoverBackgroundColor: props.color,
            pointHoverBorderColor: '#fff',
            pointHoverBorderWidth: 3,
            fill: true,
            tension: props.stepped ? 0 : props.tension,
            stepped: props.stepped,
        },
    ],
}));

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        intersect: false,
        mode: 'index',
    },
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
        <Line v-if="chartReady" :data="chartData" :options="chartOptions" />
    </div>
</template>
