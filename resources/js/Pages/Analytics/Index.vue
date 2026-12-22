<script setup>
import { ref, computed } from 'vue'
import { router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import DoughnutChart from '@/Components/Charts/DoughnutChart.vue'
import BarChart from '@/Components/Charts/BarChart.vue'
import LineChart from '@/Components/Charts/LineChart.vue'

const props = defineProps({
    schoolYears: { type: Array, default: () => [] },
    selectedYearId: { type: Number, default: null },
    lapses: { type: Array, default: () => [] },
    selectedLapseId: { type: Number, default: null },
    gradeLevels: { type: Array, default: () => [] },
    selectedGradeLevelId: { type: Number, default: null },
    sections: { type: Array, default: () => [] },
    selectedSectionId: { type: Number, default: null },
    metrics: { type: Object, default: () => ({}) },
})

const yearFilter = ref(props.selectedYearId)
const lapseFilter = ref(props.selectedLapseId ?? 'all')
const gradeLevelFilter = ref(props.selectedGradeLevelId ?? 'all')
const sectionFilter = ref(props.selectedSectionId ?? 'all')
const subjectSearch = ref('')

// Acordeones colapsados por defecto en móvil
const showMobileFilters = ref(false)
const showMobileStats = ref(false)

const mobileFilterPills = computed(() => {
    const pills = []

    const year = (props.schoolYears || []).find((y) => String(y.id) === String(yearFilter.value))
    if (year) pills.push(year.name)

    if (lapseFilter.value === 'all') {
        pills.push('Todos los lapsos')
    } else {
        const lapse = (props.lapses || []).find((l) => String(l.id) === String(lapseFilter.value))
        if (lapse) pills.push(lapse.name)
    }

    if (gradeLevelFilter.value === 'all') {
        pills.push('Todos los grados')
    } else {
        const lvl = (props.gradeLevels || []).find((g) => String(g.id) === String(gradeLevelFilter.value))
        if (lvl) pills.push(lvl.name)
    }

    if (sectionFilter.value === 'all') {
        pills.push('Todas las secciones')
    } else {
        const sec = (props.sections || []).find((s) => String(s.id) === String(sectionFilter.value))
        if (sec) pills.push(`${sec.grade_level?.name ? sec.grade_level.name + ' ' : ''}${sec.name}`)
    }

    return pills
})

function applyFilters() {
    router.get('/analytics', {
        school_year_id: yearFilter.value,
        lapse_id: lapseFilter.value,
        grade_level_id: gradeLevelFilter.value,
        section_id: sectionFilter.value,
    }, {
        preserveState: true,
        replace: true,
    })
}

function onYearChange() {
    lapseFilter.value = 'all'
    gradeLevelFilter.value = 'all'
    sectionFilter.value = 'all'
    applyFilters()
}

function onGradeLevelChange() {
    sectionFilter.value = 'all'
    applyFilters()
}

// Filtered sections for dropdown
const filteredSections = computed(() => {
    if (gradeLevelFilter.value === 'all') return props.sections
    return props.sections.filter(s => s.grade_level_id === parseInt(gradeLevelFilter.value))
})

// Filtered subjects table
const filteredSubjects = computed(() => {
    const list = props.metrics?.subjects || []
    if (!subjectSearch.value.trim()) return list
    const q = subjectSearch.value.toLowerCase()
    return list.filter(s => s.name.toLowerCase().includes(q) || s.code.toLowerCase().includes(q))
})

// Charts Data Preparation
const doughnutLabels = ['Aprobados (≥ 10)', 'Reprobados (< 10)']
const doughnutData = computed(() => {
    const pf = props.metrics?.pass_fail || {}
    return [pf.passed || 0, pf.failed || 0]
})
const doughnutColors = ['#10b981', '#ef4444']

// Histogram Data
const histogramLabels = computed(() => props.metrics?.histogram?.labels || [])
const histogramDatasets = computed(() => ([
    {
        label: 'Estudiantes',
        data: props.metrics?.histogram?.counts || [],
        backgroundColor: ['#ef4444', '#f59e0b', '#336b87', '#10b981'],
    }
]))

// Top Failed Subjects Data (Top 7)
const topFailedSubjects = computed(() => {
    const subs = [...(props.metrics?.subjects || [])]
    return subs.sort((a, b) => b.fail_rate - a.fail_rate).slice(0, 7)
})
const topFailedLabels = computed(() => topFailedSubjects.value.map(s => s.name))
const topFailedDatasets = computed(() => ([
    {
        label: '% Reprobados',
        data: topFailedSubjects.value.map(s => s.fail_rate),
        backgroundColor: '#ef4444',
    }
]))

// Sections Comparison Data
const sectionsLabels = computed(() => (props.metrics?.sections || []).map(s => s.name))
const sectionsDatasets = computed(() => ([
    {
        label: 'Promedio de Calificación (pts)',
        data: (props.metrics?.sections || []).map(s => s.average),
        backgroundColor: '#003399',
    }
]))

// Lapses Trend Data
const lapsesTrendLabels = computed(() => (props.metrics?.lapses_trend || []).map(l => l.name))
const lapsesTrendDatasets = computed(() => ([
    {
        label: 'Promedio del Lapso',
        data: (props.metrics?.lapses_trend || []).map(l => l.average),
        borderColor: '#003399',
        backgroundColor: 'rgba(0, 51, 153, 0.1)',
    },
    {
        label: '% Aprobación',
        data: (props.metrics?.lapses_trend || []).map(l => l.pass_rate !== null ? (l.pass_rate / 5).toFixed(2) : null), // Normalized to 20 scale for dual comparison
        borderColor: '#28A745',
        backgroundColor: 'rgba(40, 167, 69, 0.08)',
        borderDash: [5, 5],
    }
]))

// Export URLs with current query parameters
const exportExcelUrl = computed(() => {
    return `/analytics/export/excel?school_year_id=${yearFilter.value}&lapse_id=${lapseFilter.value}&grade_level_id=${gradeLevelFilter.value}&section_id=${sectionFilter.value}`
})
const exportPdfUrl = computed(() => {
    return `/analytics/export/pdf?school_year_id=${yearFilter.value}&lapse_id=${lapseFilter.value}&grade_level_id=${gradeLevelFilter.value}&section_id=${sectionFilter.value}`
})
</script>

<template>
    <AppLayout title="Estadísticas y Análisis">
        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header Banner -->
            <div class="card-modern rounded-2xl p-5 lg:p-6 relative overflow-hidden border-t-[3px] border-t-[#003399] dark:border-t-[#3B76F6]">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-2.5 py-0.5 rounded-lg bg-[var(--inst-primary-soft)] text-inst text-[11px] font-bold mb-2">
                            <i class="fas fa-chart-line text-[10px]"></i>
                            Panel de Inteligencia Académica
                        </div>
                        <h1 class="text-xl lg:text-2xl font-extrabold text-main tracking-tight">
                            Estadísticas y Análisis
                        </h1>
                        <p class="text-muted text-xs mt-1">
                            Monitoreo en tiempo real de rendimiento, índices de aprobación e indicadores clave del departamento.
                        </p>
                    </div>

                    <!-- Action buttons -->
                    <div v-if="$can('analytics.export')" class="flex items-center gap-2.5">
                        <a
                            :href="exportExcelUrl"
                            target="_blank"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold text-main bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#28A745]/40 transition-all flex items-center gap-2 cursor-pointer"
                        >
                            <i class="fas fa-file-excel text-[var(--status-success-text)] text-sm"></i>
                            Exportar Excel
                        </a>
                        <a
                            :href="exportPdfUrl"
                            target="_blank"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold btn-inst flex items-center gap-2 cursor-pointer"
                        >
                            <i class="fas fa-file-pdf text-sm"></i>
                            Informe PDF
                        </a>
                    </div>
                </div>

                <!-- Filter Bar: acordeón en móvil, siempre visible en escritorio -->
                <div class="mt-4 pt-4 md:mt-5 md:pt-5 border-t border-[var(--ui-border-subtle)]">
                    <button
                        type="button"
                        @click="showMobileFilters = !showMobileFilters"
                        class="md:hidden w-full flex items-start justify-between gap-2 text-left cursor-pointer"
                    >
                        <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                            <span class="inline-flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-main mr-1">
                                <i class="fas fa-sliders-h text-xs text-primary-600 shrink-0"></i>
                                Filtros
                            </span>
                            <span
                                v-for="(pill, idx) in mobileFilterPills"
                                :key="idx"
                                class="px-2 py-0.5 rounded-lg bg-[var(--ui-bg-subtle)] text-main border border-[var(--ui-border)] text-[10px] font-bold"
                            >
                                {{ pill }}
                            </span>
                        </div>
                        <i
                            class="fas fa-chevron-down text-xs text-muted transition-transform duration-300 shrink-0 mt-1"
                            :class="{ 'rotate-180': showMobileFilters }"
                        ></i>
                    </button>

                    <div
                        class="grid transition-all duration-300 ease-in-out md:grid-rows-[1fr] md:opacity-100"
                        :class="showMobileFilters ? 'grid-rows-[1fr] opacity-100 mt-3 md:mt-0' : 'grid-rows-[0fr] opacity-0 mt-0'"
                    >
                        <div class="overflow-hidden">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 pt-1 md:pt-0">
                    <!-- School Year -->
                    <div>
                        <label class="block text-[10px] font-bold text-muted uppercase tracking-wider mb-1">Año Escolar</label>
                        <select
                            v-model="yearFilter"
                            @change="onYearChange"
                            class="w-full text-xs font-semibold text-main bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2.5 focus:bg-[var(--ui-bg-surface)] focus:border-[#003399] dark:focus:border-[#7BA8FF] outline-none transition-all"
                        >
                            <option v-for="y in schoolYears" :key="y.id" :value="y.id">
                                {{ y.name }} {{ y.is_active ? '(Activo)' : '' }}
                            </option>
                        </select>
                    </div>

                    <!-- Lapse -->
                    <div>
                        <label class="block text-[10px] font-bold text-muted uppercase tracking-wider mb-1">Lapso</label>
                        <select
                            v-model="lapseFilter"
                            @change="applyFilters"
                            class="w-full text-xs font-semibold text-main bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2.5 focus:bg-[var(--ui-bg-surface)] focus:border-[#003399] dark:focus:border-[#7BA8FF] outline-none transition-all"
                        >
                            <option value="all">Todos los lapsos (Consolidado)</option>
                            <option v-for="l in lapses" :key="l.id" :value="l.id">
                                {{ l.name }} {{ l.is_open ? '(Abierto)' : '' }}
                            </option>
                        </select>
                    </div>

                    <!-- Grade Level -->
                    <div>
                        <label class="block text-[10px] font-bold text-muted uppercase tracking-wider mb-1">Año / Grado</label>
                        <select
                            v-model="gradeLevelFilter"
                            @change="onGradeLevelChange"
                            class="w-full text-xs font-semibold text-main bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2.5 focus:bg-[var(--ui-bg-surface)] focus:border-[#003399] dark:focus:border-[#7BA8FF] outline-none transition-all"
                        >
                            <option value="all">Todos los grados</option>
                            <option v-for="lvl in gradeLevels" :key="lvl.id" :value="lvl.id">
                                {{ lvl.name }}
                            </option>
                        </select>
                    </div>

                    <!-- Section -->
                    <div>
                        <label class="block text-[10px] font-bold text-muted uppercase tracking-wider mb-1">Sección</label>
                        <select
                            v-model="sectionFilter"
                            @change="applyFilters"
                            class="w-full text-xs font-semibold text-main bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2.5 focus:bg-[var(--ui-bg-surface)] focus:border-[#003399] dark:focus:border-[#7BA8FF] outline-none transition-all"
                        >
                            <option value="all">Todas las secciones</option>
                            <option v-for="s in filteredSections" :key="s.id" :value="s.id">
                                {{ s.grade_level?.name }} {{ s.name }}
                            </option>
                        </select>
                    </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Cards Row: acordeón compacto en móvil, grid completo en escritorio -->
            <div class="md:hidden card-modern rounded-2xl overflow-hidden">
                <button
                    type="button"
                    @click="showMobileStats = !showMobileStats"
                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left cursor-pointer"
                >
                    <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                        <span class="text-[10px] font-black uppercase tracking-wider text-muted mr-0.5">Resumen</span>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-500/10 text-[var(--status-success-text)] text-[10px] font-black">
                            Aprob: {{ metrics.kpis?.pass_rate ?? 0 }}%
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-[var(--ui-bg-subtle)] text-main border border-[var(--ui-border)] text-[10px] font-black">
                            Prom: {{ metrics.kpis?.overall_average ?? 0 }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-rose-500/10 text-[var(--status-danger)] text-[10px] font-black truncate max-w-[130px]">
                            Alerta: {{ metrics.kpis?.critical_subject?.name || 'Ninguna' }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-500/10 text-[var(--status-warning-text)] text-[10px] font-black">
                            Eval: {{ metrics.kpis?.total_grades ?? 0 }}
                        </span>
                    </div>
                    <i
                        class="fas fa-chevron-down text-xs text-muted transition-transform duration-300 shrink-0"
                        :class="{ 'rotate-180': showMobileStats }"
                    ></i>
                </button>
                <div
                    class="grid transition-all duration-300 ease-in-out"
                    :class="showMobileStats ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                >
                    <div class="overflow-hidden">
                        <div class="grid grid-cols-2 gap-2.5 px-3.5 pb-3.5 pt-2 border-t border-[var(--ui-border)]">
                            <div class="card-modern card-kpi card-kpi-success rounded-xl p-3">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-muted block">Tasa Aprobación</span>
                                <div class="mt-1 flex items-baseline gap-1.5 flex-wrap">
                                    <span class="text-lg font-extrabold text-main tabular-nums">{{ metrics.kpis?.pass_rate }}%</span>
                                    <span class="text-[10px] font-semibold text-[var(--status-success-text)]">({{ metrics.kpis?.passed_count }})</span>
                                </div>
                            </div>
                            <div class="card-modern card-kpi rounded-xl p-3">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-muted block">Promedio General</span>
                                <div class="mt-1 flex items-baseline gap-1">
                                    <span class="text-lg font-extrabold text-main tabular-nums">{{ metrics.kpis?.overall_average }}</span>
                                    <span class="text-[10px] text-muted font-bold">/ 20</span>
                                </div>
                            </div>
                            <div class="card-modern rounded-xl p-3 border-t-[3px] border-t-[#DC3545]">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-muted block">Mayor Alerta</span>
                                <div class="mt-1 text-xs font-extrabold text-main line-clamp-1">{{ metrics.kpis?.critical_subject?.name || 'Ninguna' }}</div>
                                <div class="text-[10px] font-bold text-[var(--status-danger)] tabular-nums mt-0.5">
                                    {{ metrics.kpis?.critical_subject?.fail_rate || 0 }}% aplaz. · {{ metrics.kpis?.critical_subject?.average || 0 }}
                                </div>
                            </div>
                            <div class="card-modern card-kpi card-kpi-warning rounded-xl p-3">
                                <span class="text-[9px] font-bold uppercase tracking-wider text-muted block">Evaluaciones</span>
                                <div class="mt-1 flex items-baseline gap-1">
                                    <span class="text-lg font-extrabold text-main tabular-nums">{{ metrics.kpis?.total_grades }}</span>
                                    <span class="text-[10px] text-muted font-semibold">({{ metrics.kpis?.total_students }} alum.)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hidden md:grid md:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <!-- Tasa de Aprobación -->
                <div class="card-modern card-kpi card-kpi-success rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">Tasa de Aprobación</span>
                        <div class="w-9 h-9 rounded-xl kpi-icon-success flex items-center justify-center">
                            <i class="fas fa-user-check text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold text-main tabular-nums">{{ metrics.kpis?.pass_rate }}%</span>
                        <span class="text-xs font-semibold text-[var(--status-success-text)]">({{ metrics.kpis?.passed_count }} aprobados)</span>
                    </div>
                    <div class="mt-3 w-full bg-[var(--ui-border)] h-1.5 rounded-full overflow-hidden">
                        <div class="bg-[#28A745] h-full rounded-full transition-all duration-500" :style="{ width: `${metrics.kpis?.pass_rate || 0}%` }"></div>
                    </div>
                </div>

                <!-- Promedio General -->
                <div class="card-modern card-kpi rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">Promedio General</span>
                        <div class="w-9 h-9 rounded-xl kpi-icon-primary flex items-center justify-center">
                            <i class="fas fa-graduation-cap text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold text-main tabular-nums">{{ metrics.kpis?.overall_average }}</span>
                        <span class="text-xs text-muted font-bold">/ 20 pts</span>
                    </div>
                    <p class="text-[11px] text-muted mt-2 font-medium">
                        Escala oficial de evaluación vigesimal
                    </p>
                </div>

                <!-- Materia Crítica -->
                <div class="card-modern rounded-xl p-4 border-t-[3px] border-t-[#DC3545]">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">Mayor Alerta</span>
                        <div class="w-9 h-9 rounded-xl bg-[var(--status-danger-soft)] text-[var(--status-danger)] flex items-center justify-center">
                            <i class="fas fa-exclamation-triangle text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3">
                        <div class="text-sm font-extrabold text-main line-clamp-1" :title="metrics.kpis?.critical_subject?.name || 'Ninguna'">
                            {{ metrics.kpis?.critical_subject?.name || 'Ninguna' }}
                        </div>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-xs font-bold text-[var(--status-danger)] tabular-nums">
                                {{ metrics.kpis?.critical_subject?.fail_rate || 0 }}% aplazados
                            </span>
                            <span class="text-muted">•</span>
                            <span class="text-xs text-muted font-medium tabular-nums">
                                Prom: {{ metrics.kpis?.critical_subject?.average || 0 }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Total Evaluaciones -->
                <div class="card-modern card-kpi card-kpi-warning rounded-xl p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-wider text-muted">Total Evaluaciones</span>
                        <div class="w-9 h-9 rounded-xl kpi-icon-warning flex items-center justify-center">
                            <i class="fas fa-clipboard-check text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold text-main tabular-nums">{{ metrics.kpis?.total_grades }}</span>
                        <span class="text-xs font-semibold text-muted">notas</span>
                    </div>
                    <p class="text-[11px] text-muted mt-2 font-medium">
                        {{ metrics.kpis?.total_students }} alumnos evaluados
                    </p>
                </div>
            </div>

            <!-- Charts Row 1 -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Doughnut Chart -->
                <div class="lg:col-span-5 card-modern rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-main">Proporción de Aprobación</h3>
                        <p class="text-xs text-muted mt-0.5">Relación entre calificaciones aprobadas y reprobadas</p>
                    </div>
                    <div class="py-4">
                        <DoughnutChart
                            v-if="metrics.kpis?.total_grades > 0"
                            :labels="doughnutLabels"
                            :data="doughnutData"
                            :colors="doughnutColors"
                        />
                        <div v-else class="text-center py-12 text-muted text-xs">
                            No hay calificaciones registradas para este filtro
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 pt-3 border-t border-[var(--ui-border-subtle)] text-center">
                        <div class="bg-[var(--status-success-soft)] rounded-xl p-2.5">
                            <span class="text-[10px] uppercase font-bold text-[var(--status-success-text)] tracking-wider">Aprobados</span>
                            <div class="text-lg font-extrabold text-[var(--status-success-text)] tabular-nums">{{ metrics.kpis?.pass_rate }}%</div>
                        </div>
                        <div class="bg-[var(--status-danger-soft)] rounded-xl p-2.5">
                            <span class="text-[10px] uppercase font-bold text-[var(--status-danger)] tracking-wider">Reprobados</span>
                            <div class="text-lg font-extrabold text-[var(--status-danger)] tabular-nums">{{ metrics.kpis?.fail_rate }}%</div>
                        </div>
                    </div>
                </div>

                <!-- Bar Chart -->
                <div class="lg:col-span-7 card-modern rounded-2xl p-5 flex flex-col justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-main">Distribución de Calificaciones</h3>
                        <p class="text-xs text-muted mt-0.5">Conteo de calificaciones según escala pedagógica de rendimiento</p>
                    </div>
                    <div class="py-4">
                        <BarChart
                            v-if="metrics.kpis?.total_grades > 0"
                            :labels="histogramLabels"
                            :datasets="histogramDatasets"
                            unit=" notas"
                        />
                        <div v-else class="text-center py-12 text-muted text-xs">
                            No hay datos para graficar
                        </div>
                    </div>
                    <div class="text-xs text-muted text-right">
                        Total evaluado: <strong class="text-main tabular-nums">{{ metrics.kpis?.total_grades }} calificaciones</strong>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2 -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <!-- Top Materias con más Aplazados -->
                <div class="lg:col-span-6 card-modern rounded-2xl p-5">
                    <div>
                        <h3 class="text-sm font-bold text-main">Top Materias con Mayor Índice de Aplazados</h3>
                        <p class="text-xs text-muted mt-0.5">Asignaturas que requieren mayor atención y refuerzo académico</p>
                    </div>
                    <div class="mt-4">
                        <BarChart
                            v-if="topFailedSubjects.length > 0"
                            :labels="topFailedLabels"
                            :datasets="topFailedDatasets"
                            :horizontal="true"
                            :maxVal="100"
                            unit="%"
                        />
                        <div v-else class="text-center py-12 text-muted text-xs">
                            Sin materias reprobadas en este filtro
                        </div>
                    </div>
                </div>

                <!-- Comparativa de Secciones -->
                <div class="lg:col-span-6 card-modern rounded-2xl p-5">
                    <div>
                        <h3 class="text-sm font-bold text-main">Rendimiento Promedio por Sección</h3>
                        <p class="text-xs text-muted mt-0.5">Comparativa del promedio académico obtenido por cada aula</p>
                    </div>
                    <div class="mt-4">
                        <BarChart
                            v-if="sectionsLabels.length > 0"
                            :labels="sectionsLabels"
                            :datasets="sectionsDatasets"
                            :maxVal="20"
                            unit=" pts"
                        />
                        <div v-else class="text-center py-12 text-muted text-xs">
                            No hay secciones con evaluaciones registradas
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row 3: Evolución Inter-Lapsos -->
            <div v-if="metrics.lapses_trend && metrics.lapses_trend.length > 0" class="card-modern rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-main">Evolución de Rendimiento a lo Largo del Año</h3>
                        <p class="text-xs text-muted mt-0.5">Comparativa del promedio general obtenido en cada lapso académico</p>
                    </div>
                    <div class="hidden sm:flex items-center gap-4 text-xs font-semibold">
                        <span class="flex items-center gap-1.5 text-inst">
                            <span class="w-3 h-0.5 bg-[#003399] dark:bg-[#7BA8FF] inline-block"></span> Promedio (pts)
                        </span>
                        <span class="flex items-center gap-1.5 text-[var(--status-success-text)]">
                            <span class="w-3 h-0.5 border-t-2 border-dashed border-[#28A745] inline-block"></span> % Aprobación normalizado
                        </span>
                    </div>
                </div>
                <div class="mt-4">
                    <LineChart
                        :labels="lapsesTrendLabels"
                        :datasets="lapsesTrendDatasets"
                        :maxVal="20"
                    />
                </div>
            </div>

            <!-- Tabla de Rendimiento por Materia -->
            <div class="card-modern rounded-2xl p-5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-5">
                    <div>
                        <h3 class="text-sm font-bold text-main">Rendimiento Detallado por Asignatura</h3>
                        <p class="text-xs text-muted mt-0.5">Sábana estadística consolidada con porcentajes y promedios</p>
                    </div>
                    <div class="relative w-full md:w-64">
                        <i class="fas fa-search absolute left-3 top-2.5 text-muted text-xs"></i>
                        <input
                            v-model="subjectSearch"
                            type="text"
                            placeholder="Buscar materia o código..."
                            class="w-full text-xs pl-8 pr-3 py-2 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-main placeholder:text-muted rounded-xl focus:bg-[var(--ui-bg-surface)] focus:border-[#003399] dark:focus:border-[#7BA8FF] outline-none transition-all"
                        />
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-main">
                        <thead class="bg-[var(--ui-bg-subtle)] text-muted font-bold uppercase tracking-wider text-[10px] border-b border-[var(--ui-border)]">
                            <tr>
                                <th class="py-3 px-4">Código</th>
                                <th class="py-3 px-4">Materia</th>
                                <th class="py-3 px-4 text-center">Evaluados</th>
                                <th class="py-3 px-4 text-center">Aprobados</th>
                                <th class="py-3 px-4 text-center">Reprobados</th>
                                <th class="py-3 px-4 text-center">% Aprobación</th>
                                <th class="py-3 px-4 text-center">Promedio</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--ui-border-subtle)] font-medium">
                            <tr
                                v-for="sub in filteredSubjects"
                                :key="sub.id"
                                class="hover:bg-[var(--inst-primary-soft)]/30 transition-colors"
                            >
                                <td class="py-3 px-4 font-mono text-[11px] text-muted">{{ sub.code }}</td>
                                <td class="py-3 px-4 font-bold text-main">{{ sub.name }}</td>
                                <td class="py-3 px-4 text-center tabular-nums">{{ sub.evaluated }}</td>
                                <td class="py-3 px-4 text-center text-[var(--status-success-text)] font-bold tabular-nums">{{ sub.passed }}</td>
                                <td class="py-3 px-4 text-center text-[var(--status-danger)] font-bold tabular-nums">{{ sub.failed }}</td>
                                <td class="py-3 px-4 text-center">
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase tabular-nums"
                                        :class="sub.pass_rate >= 75 ? 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]' : (sub.pass_rate >= 50 ? 'bg-[var(--status-warning-soft)] text-[var(--status-warning-text)]' : 'bg-[var(--status-danger-soft)] text-[var(--status-danger)]')"
                                    >
                                        {{ sub.pass_rate }}%
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center font-extrabold text-main tabular-nums">
                                    {{ sub.average }}
                                </td>
                            </tr>
                            <tr v-if="filteredSubjects.length === 0">
                                <td colspan="7" class="py-8 text-center text-muted">
                                    No se encontraron materias registradas para los filtros seleccionados.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
