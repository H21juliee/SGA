<script setup>
import { computed } from 'vue'
import { Doughnut } from 'vue-chartjs'
import { useTheme } from '@/Composables/useTheme'
import {
    Chart as ChartJS,
    ArcElement,
    Tooltip,
    Legend
} from 'chart.js'

ChartJS.register(ArcElement, Tooltip, Legend)

const { theme } = useTheme()
const isDark = computed(() => theme.value === 'dark')

const props = defineProps({
    labels: {
        type: Array,
        required: true,
    },
    data: {
        type: Array,
        required: true,
    },
    colors: {
        type: Array,
        default: () => ['#28A745', '#DC3545', '#FFC107', '#003399'],
    },
    cutout: {
        type: String,
        default: '70%',
    }
})

const chartData = computed(() => ({
    labels: props.labels,
    datasets: [
        {
            backgroundColor: props.colors,
            borderWidth: 2,
            borderColor: isDark.value ? '#26292E' : '#FFFFFF',
            hoverOffset: 6,
            data: props.data,
        },
    ],
}))

const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                boxWidth: 12,
                padding: 16,
                font: {
                    family: "'Inter', sans-serif",
                    weight: 600,
                    size: 11,
                },
                color: isDark.value ? '#9AA0A6' : '#6C757D',
            },
        },
        tooltip: {
            padding: 12,
            cornerRadius: 12,
            titleFont: { family: "'Inter', sans-serif", weight: 700 },
            bodyFont: { family: "'Inter', sans-serif" },
            callbacks: {
                label: function (context) {
                    const value = context.raw || 0
                    const total = context.dataset.data.reduce((a, b) => a + b, 0)
                    const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0
                    return ` ${context.label}: ${value} (${percentage}%)`
                },
            },
        },
    },
    cutout: props.cutout,
}))
</script>

<template>
    <div class="relative w-full h-full min-h-[220px]">
        <Doughnut :data="chartData" :options="chartOptions" />
    </div>
</template>
