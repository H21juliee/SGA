<script setup>
import { ref, computed, watch } from 'vue'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { Link, router, usePage } from '@inertiajs/vue3'

const page = usePage()
const userRoles = computed(() => page.props.auth?.roles ?? [])
const isAdmin = computed(() => userRoles.value.includes('SuperAdmin') || userRoles.value.includes('Administrador'))

const props = defineProps({
    loads: { type: Array, default: () => [] },
    activeYear: { type: Object, default: null },
    lapses: { type: Array, default: () => [] },
    schoolYears: { type: Array, default: () => [] },
    openLapseId: { type: Number, default: null },
    unassignedSubjectsCount: { type: Number, default: 0 },
    isCoordinator: { type: Boolean, default: false },
    isDualRole: { type: Boolean, default: false },
    coordinatedGradeLevels: { type: Array, default: () => [] },
})

const onlyMyLoads = ref(false)

const selectedYearId = ref(props.activeYear?.id)
const gradeLevelId = ref(
    props.isCoordinator && props.coordinatedGradeLevels?.length === 1
        ? props.coordinatedGradeLevels[0].id
        : ''
)
const isLoading = ref(false)
const sectionName = ref('')
const statusFilter = ref('') // '', 'pending', 'complete', 'partial', 'empty'

// Default to active lapse if exists, otherwise to 'annual'
const lapseView = ref(props.openLapseId ? `lapse_${props.openLapseId}` : 'annual')

// Acordeones colapsados por defecto en móvil
const showMobileFilters = ref(false)
const showMobileStats = ref(false)

const statusFilterLabels = {
    '': 'Todos los Estados',
    pending: 'Pendientes',
    complete: 'Completadas',
    partial: 'En Progreso',
    empty: 'Sin Iniciar',
}

const mobileFilterPills = computed(() => {
    const pills = []

    const year = (props.schoolYears || []).find((y) => String(y.id) === String(selectedYearId.value))
    if (year) pills.push(year.name)

    if (lapseView.value === 'annual') {
        pills.push('Consolidado Anual')
    } else {
        const lapseId = String(lapseView.value).replace('lapse_', '')
        const lapse = (props.lapses || []).find((l) => String(l.id) === lapseId)
        if (lapse) pills.push(lapse.name)
    }

    if (gradeLevelId.value) {
        const lvl = (gradeLevels.value || []).find((g) => String(g.id) === String(gradeLevelId.value))
        if (lvl) pills.push(lvl.name)
    } else {
        pills.push('Todos los Años')
    }

    pills.push(sectionName.value ? `Secc. ${sectionName.value}` : 'Todas las Secciones')
    pills.push(statusFilterLabels[statusFilter.value] || 'Todos los Estados')

    return pills
})

watch(() => props.openLapseId, (newOpenId) => {
    if (newOpenId && lapseView.value === 'annual') {
        lapseView.value = `lapse_${newOpenId}`
    }
})

const gradeLevels = computed(() => {
    if (props.isCoordinator && props.coordinatedGradeLevels?.length > 0) {
        return props.coordinatedGradeLevels
    }

    const uniqueLevels = []
    const levelIds = new Set()
    
    props.loads.forEach(load => {
        const lvl = load.section?.grade_level
        if (lvl && !levelIds.has(lvl.id)) {
            uniqueLevels.push(lvl)
            levelIds.add(lvl.id)
        }
    })
    
    return uniqueLevels.sort((a, b) => a.order_num - b.order_num)
})

const isGradeLevelLocked = computed(() => {
    return props.isCoordinator && (gradeLevels.value?.length ?? 0) === 1 && Boolean(gradeLevelId.value)
})

const sections = computed(() => {
    const uniqueNames = new Set()
    
    props.loads.forEach(load => {
        const name = load.section?.name
        if (name) {
            uniqueNames.add(name)
        }
    })
    
    return Array.from(uniqueNames).sort()
})

function getLoadMetrics(load) {
    if (lapseView.value === 'annual') {
        const loaded = load.total_annual_loaded ?? 0
        const expected = load.total_annual_expected ?? 0
        const percentage = load.total_annual_percentage ?? 0
        let status = 'empty'
        if (expected === 0) status = 'empty'
        else if (loaded >= expected) status = 'complete'
        else if (loaded > 0) status = 'partial'
        
        return {
            label: 'Avance Anual Consolidado',
            badge: props.openLapseId ? null : 'Período Cerrado',
            isOpen: false,
            isAnnual: true,
            loaded,
            expected,
            percentage,
            status,
        }
    } else {
        const lapseId = parseInt(lapseView.value.replace('lapse_', ''))
        const lapseData = load.lapses_progress?.[lapseId]
        const lapseMeta = props.lapses.find(l => l.id === lapseId)
        const loaded = lapseData?.loaded ?? 0
        const expected = lapseData?.expected ?? 0
        const percentage = lapseData?.percentage ?? 0
        let status = 'empty'
        if (expected === 0) status = 'empty'
        else if (loaded >= expected) status = 'complete'
        else if (loaded > 0) status = 'partial'

        return {
            label: `Avance ${lapseMeta?.name ?? 'Lapso'}`,
            badge: lapseMeta?.is_open ? 'Abierto' : 'Cerrado',
            isOpen: lapseMeta?.is_open ?? false,
            isAnnual: false,
            loaded,
            expected,
            percentage,
            status,
        }
    }
}

const enrichedProcessedLoads = computed(() => {
    return props.loads.map(load => ({
        ...load,
        metrics: getLoadMetrics(load),
    }))
})

const statsSummary = computed(() => {
    const total = enrichedProcessedLoads.value.length
    let complete = 0
    let partial = 0
    let empty = 0

    enrichedProcessedLoads.value.forEach(l => {
        if (l.metrics.status === 'complete') complete++
        else if (l.metrics.status === 'partial') partial++
        else empty++
    })

    return { total, complete, partial, empty }
})

const filteredLoads = computed(() => {
    let result = enrichedProcessedLoads.value

    if (props.isDualRole && onlyMyLoads.value) {
        result = result.filter(load => Boolean(load.is_own_load))
    }
    
    if (gradeLevelId.value) {
        result = result.filter(load => load.section?.grade_level?.id == gradeLevelId.value)
    }
    
    if (sectionName.value) {
        result = result.filter(load => load.section?.name === sectionName.value)
    }

    if (statusFilter.value === 'pending') {
        result = result.filter(load => load.metrics.status !== 'complete')
    } else if (statusFilter.value === 'complete') {
        result = result.filter(load => load.metrics.status === 'complete')
    } else if (statusFilter.value === 'empty') {
        result = result.filter(load => load.metrics.status === 'empty')
    } else if (statusFilter.value === 'partial') {
        result = result.filter(load => load.metrics.status === 'partial')
    }
    
    return result
})

function changeYear() {
    router.get('/grades', { school_year_id: selectedYearId.value }, {
        preserveState: true,
        preserveScroll: true,
        onStart: () => {
            isLoading.value = true
        },
        onFinish: () => {
            isLoading.value = false
        },
    })
}
</script>

<template>
    <AppLayout
        title="Gestión de Notas"
        subtitle="Supervisión y registro de calificaciones por asignatura"
    >
        <div class="space-y-5 max-w-7xl mx-auto">
            <!-- Banner informativo de materias sin docente asignado -->
            <div
                v-if="unassignedSubjectsCount > 0"
                class="rounded-2xl p-4 bg-[var(--status-warning-soft)] border border-[#FFC107]/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
            >
                <div class="flex items-start sm:items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-[#FFC107]/20 text-[var(--status-warning-text)] flex items-center justify-center shrink-0">
                        <i class="fas fa-user-clock text-sm"></i>
                    </div>
                    <div>
                        <p class="text-xs font-extrabold text-[var(--status-warning-text)] uppercase tracking-wider">
                            Docentes pendientes por asignar ({{ unassignedSubjectsCount }})
                        </p>
                        <p class="text-xs font-medium text-main mt-0.5">
                            Todavía faltan {{ unassignedSubjectsCount }} materia(s) o grupo(s) por asignar docente en este período. Notifica al responsable de Carga Académica.
                        </p>
                    </div>
                </div>
                <!--
                <Link
                    v-if="$can('academic_load.view')"
                    href="/admin/academic-loads"
                    class="px-4 py-2 rounded-xl bg-[var(--ui-bg-surface)] border border-[#FFC107]/40 text-xs font-extrabold text-[var(--status-warning-text)] hover:opacity-90 transition-all shrink-0 text-center"
                >
                    Ir a Carga Académica
                </Link>
                -->
            </div>

            <!-- Filters Bar: acordeón en móvil, siempre visible en escritorio -->
            <div class="card-modern rounded-2xl p-3.5 sm:p-5">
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
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 pt-1 md:pt-0">
                    <!-- 1. Año Escolar Selector -->
                    <div class="flex flex-col gap-1">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Año Escolar</label>
                        <div class="relative">
                            <select 
                                v-model="selectedYearId" 
                                @change="changeYear"
                                :disabled="isCoordinator || isLoading"
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all appearance-none cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <option v-for="year in schoolYears" :key="year.id" :value="year.id">
                                    {{ year.name }} {{ year.is_active ? '— (Actual)' : '' }}
                                </option>
                            </select>
                            <i class="fas absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isCoordinator ? 'fa-lock' : 'fa-chevron-down'"></i>
                        </div>
                    </div>

                    <!-- 2. Auditar Lapso -->
                    <div class="flex flex-col gap-1">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Auditar Lapso</label>
                        <div class="relative">
                            <select 
                                v-model="lapseView" 
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option value="annual">📊 Consolidado Anual</option>
                                <option 
                                    v-for="lapse in lapses" 
                                    :key="lapse.id" 
                                    :value="`lapse_${lapse.id}`"
                                >
                                    {{ lapse.is_open ? '🟢' : '⚪' }} {{ lapse.name }} {{ lapse.is_open ? '(Abierto)' : '(Cerrado)' }}
                                </option>
                            </select>
                            <i class="fas fa-calendar-check absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>

                    <!-- 3. Año / Grado -->
                    <div class="flex flex-col gap-1">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Año / Grado</label>
                        <div class="relative">
                            <select 
                                v-model="gradeLevelId" 
                                :disabled="isGradeLevelLocked || isLoading"
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all appearance-none cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <option v-if="!isGradeLevelLocked" value="">Todos los Años</option>
                                <option v-for="lvl in gradeLevels" :key="lvl.id" :value="lvl.id">{{ lvl.name }}</option>
                            </select>
                            <i class="fas absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isGradeLevelLocked ? 'fa-lock' : 'fa-filter'"></i>
                        </div>
                    </div>

                    <!-- 4. Sección -->
                    <div class="flex flex-col gap-1">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Sección</label>
                        <div class="relative">
                            <select 
                                v-model="sectionName" 
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option value="">Todas las Secciones</option>
                                <option v-for="sec in sections" :key="sec" :value="sec">Sección {{ sec }}</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>

                    <!-- 5. Estado de Carga -->
                    <div class="flex flex-col gap-1">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Estado de Carga</label>
                        <div class="relative">
                            <select 
                                v-model="statusFilter" 
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option value="">Todos los Estados</option>
                                <option value="pending">⚠️ Incompletas / Pendientes</option>
                                <option value="complete">✅ Completadas (100%)</option>
                                <option value="partial">🔄 En Progreso (1-99%)</option>
                                <option value="empty">⭕ Sin Iniciar (0%)</option>
                            </select>
                            <i class="fas fa-tasks absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>
                </div>
                    </div>
                </div>

                <!-- Switch Coordinación vs Mis Materias (solo si tiene rol Coordinador + Docente) -->
                <div v-if="isDualRole" class="mt-3 pt-3 border-t border-[var(--ui-border-subtle)] flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex p-1 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)]">
                        <button
                            type="button"
                            @click="onlyMyLoads = false"
                            :class="!onlyMyLoads ? 'bg-[#003399] text-white dark:bg-[#7BA8FF] dark:text-slate-900 shadow-xs' : 'text-muted hover:text-main'"
                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold uppercase tracking-wider transition-all cursor-pointer"
                        >
                            Todas (Coordinación)
                        </button>
                        <button
                            type="button"
                            @click="onlyMyLoads = true"
                            :class="onlyMyLoads ? 'bg-[#003399] text-white dark:bg-[#7BA8FF] dark:text-slate-900 shadow-xs' : 'text-muted hover:text-main'"
                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold uppercase tracking-wider transition-all cursor-pointer"
                        >
                            Mis Materias (Docente)
                        </button>
                    </div>
                    <p class="text-[11px] font-medium text-muted">
                        Solo puedes editar notas en tus materias asignadas; las demás se muestran en modo supervisión.
                    </p>
                </div>
            </div>

            <!-- Contenido de Resultados con Loader -->
            <div class="relative space-y-5">
                <div
                    v-if="isLoading"
                    class="absolute inset-0 z-20 rounded-2xl bg-[var(--ui-bg-main)]/80 backdrop-blur-[2px] flex flex-col items-center justify-start pt-16 px-4"
                >
                    <div class="card-modern rounded-2xl px-6 py-5 flex items-center gap-3.5 shadow-lg border border-[var(--ui-border)]">
                        <svg class="w-5 h-5 animate-spin text-inst shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        <div>
                            <p class="text-xs font-extrabold text-main uppercase tracking-wider">Cargando información...</p>
                            <p class="text-[11px] text-muted font-medium">Actualizando gestión de notas</p>
                        </div>
                    </div>
                </div>

            <!-- Quick Summary Bar: acordeón compacto en móvil, grid completo en escritorio -->
            <div v-if="activeYear && loads.length > 0" class="md:hidden card-modern rounded-2xl overflow-hidden">
                <button
                    type="button"
                    @click="showMobileStats = !showMobileStats"
                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left cursor-pointer"
                >
                    <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                        <span class="text-[10px] font-black uppercase tracking-wider text-muted mr-0.5">Resumen</span>
                        <span class="px-2 py-0.5 rounded-lg bg-[var(--ui-bg-subtle)] text-main border border-[var(--ui-border)] text-[10px] font-black">
                            Total: {{ statsSummary.total }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-500/10 text-[var(--status-success-text)] text-[10px] font-black">
                            Comp: {{ statsSummary.complete }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-500/10 text-[var(--status-warning-text)] text-[10px] font-black">
                            Prog: {{ statsSummary.partial }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-rose-500/10 text-[var(--status-danger)] text-[10px] font-black">
                            Sin inic: {{ statsSummary.empty }}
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
                            <div
                                @click="statusFilter = ''"
                                class="card-modern card-kpi p-3 rounded-xl cursor-pointer transition-all"
                                :class="{ 'ring-2 ring-[#003399] dark:ring-[#7BA8FF]': statusFilter === '' }"
                            >
                                <div class="text-[9px] font-bold uppercase text-muted tracking-wider">Total Materias</div>
                                <div class="text-lg font-extrabold text-main tabular-nums mt-0.5">{{ statsSummary.total }}</div>
                            </div>
                            <div
                                @click="statusFilter = 'complete'"
                                class="card-modern card-kpi card-kpi-success p-3 rounded-xl cursor-pointer transition-all"
                                :class="{ 'ring-2 ring-[#28A745]': statusFilter === 'complete' }"
                            >
                                <div class="text-[9px] font-bold uppercase text-[var(--status-success-text)] tracking-wider flex items-center gap-1">
                                    <i class="fas fa-check-circle text-[10px]"></i> Completadas
                                </div>
                                <div class="text-lg font-extrabold text-[var(--status-success-text)] tabular-nums mt-0.5">{{ statsSummary.complete }}</div>
                            </div>
                            <div
                                @click="statusFilter = 'partial'"
                                class="card-modern card-kpi card-kpi-warning p-3 rounded-xl cursor-pointer transition-all"
                                :class="{ 'ring-2 ring-[#FFC107]': statusFilter === 'partial' }"
                            >
                                <div class="text-[9px] font-bold uppercase text-[var(--status-warning-text)] tracking-wider flex items-center gap-1">
                                    <i class="fas fa-spinner fa-spin text-[10px]"></i> En Progreso
                                </div>
                                <div class="text-lg font-extrabold text-[var(--status-warning-text)] tabular-nums mt-0.5">{{ statsSummary.partial }}</div>
                            </div>
                            <div
                                @click="statusFilter = 'empty'"
                                class="card-modern p-3 rounded-xl border-t-[3px] border-t-[#DC3545] cursor-pointer transition-all"
                                :class="{ 'ring-2 ring-[#DC3545]': statusFilter === 'empty' }"
                            >
                                <div class="text-[9px] font-bold uppercase text-[var(--status-danger)] tracking-wider flex items-center gap-1">
                                    <i class="fas fa-clock text-[10px]"></i> Sin Iniciar
                                </div>
                                <div class="text-lg font-extrabold text-[var(--status-danger)] tabular-nums mt-0.5">{{ statsSummary.empty }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="activeYear && loads.length > 0" class="hidden md:grid md:grid-cols-4 gap-4">
                <div 
                    @click="statusFilter = ''" 
                    class="card-modern card-kpi p-3.5 sm:p-4 rounded-xl cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-[#003399] dark:ring-[#7BA8FF]': statusFilter === '' }"
                >
                    <div class="text-[10px] font-bold uppercase text-muted tracking-wider">Total Materias</div>
                    <div class="text-2xl font-extrabold text-main tabular-nums mt-1">{{ statsSummary.total }}</div>
                </div>

                <div 
                    @click="statusFilter = 'complete'" 
                    class="card-modern card-kpi card-kpi-success p-3.5 sm:p-4 rounded-xl cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-[#28A745]': statusFilter === 'complete' }"
                >
                    <div class="text-[10px] font-bold uppercase text-[var(--status-success-text)] tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-check-circle text-xs"></i> Completadas
                    </div>
                    <div class="text-2xl font-extrabold text-[var(--status-success-text)] tabular-nums mt-1">{{ statsSummary.complete }}</div>
                </div>

                <div 
                    @click="statusFilter = 'partial'" 
                    class="card-modern card-kpi card-kpi-warning p-3.5 sm:p-4 rounded-xl cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-[#FFC107]': statusFilter === 'partial' }"
                >
                    <div class="text-[10px] font-bold uppercase text-[var(--status-warning-text)] tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-spinner fa-spin text-xs"></i> En Progreso
                    </div>
                    <div class="text-2xl font-extrabold text-[var(--status-warning-text)] tabular-nums mt-1">{{ statsSummary.partial }}</div>
                </div>

                <div 
                    @click="statusFilter = 'empty'" 
                    class="card-modern p-3.5 sm:p-4 rounded-xl border-t-[3px] border-t-[#DC3545] cursor-pointer transition-all"
                    :class="{ 'ring-2 ring-[#DC3545]': statusFilter === 'empty' }"
                >
                    <div class="text-[10px] font-bold uppercase text-[var(--status-danger)] tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-clock text-xs"></i> Sin Iniciar
                    </div>
                    <div class="text-2xl font-extrabold text-[var(--status-danger)] tabular-nums mt-1">{{ statsSummary.empty }}</div>
                </div>
            </div>

            <!-- Status Warnings -->
            <div v-if="!activeYear" class="card-modern rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 p-5">
                <div class="flex items-center gap-3 text-[var(--status-warning-text)]">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                    <p class="font-bold text-sm">No hay un año escolar activo configurado para este periodo.</p>
                </div>
            </div>

            <div v-else-if="loads.length === 0" class="card-modern rounded-2xl p-12 text-center">
                <div class="w-16 h-16 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-2xl flex items-center justify-center mx-auto mb-4 text-muted">
                    <i class="fas fa-book-open text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-main">Sin carga académica</h3>
                <p class="text-muted text-sm mt-1 max-w-sm mx-auto">No hay asignaturas asignadas en el año escolar seleccionado.</p>
            </div>

            <!-- Empty Filter Results -->
            <div v-else-if="filteredLoads.length === 0" class="card-modern rounded-2xl p-12 text-center">
                <div class="w-16 h-16 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-2xl flex items-center justify-center mx-auto mb-4 text-muted">
                    <i class="fas fa-search text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-main">No se encontraron materias con el filtro actual</h3>
                <p class="text-muted text-sm mt-1 max-w-sm mx-auto">Intenta cambiar o limpiar los filtros seleccionados arriba.</p>
                <button @click="if (!isGradeLevelLocked) gradeLevelId = ''; sectionName = ''; statusFilter = ''" class="mt-4 px-4 py-2 bg-[var(--inst-primary-soft)] text-inst font-bold text-xs rounded-xl hover:opacity-80 transition cursor-pointer">
                    Limpiar Filtros
                </button>
            </div>

            <!-- Loads Grid -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="load in filteredLoads"
                    :key="load.id"
                    class="card-modern rounded-2xl p-5 relative overflow-hidden group flex flex-col justify-between border-t-[3px]"
                    :class="load.metrics.status === 'complete' 
                        ? 'border-t-[#28A745]' 
                        : (load.metrics.status === 'partial' ? 'border-t-[#FFC107]' : 'border-t-[var(--ui-border)]')"
                >
                    <div>
                        <!-- Section Badge & Students count -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-[var(--inst-primary-soft)] text-inst rounded-lg text-[10px] font-bold uppercase tracking-wider">
                                <i class="fas fa-users opacity-70"></i>
                                {{ load.section?.grade_level?.name }} — {{ load.is_creation_group ? `Grupo: ${load.section?.name}` : `Sec. ${load.section?.name}` }}
                            </div>
                            <span class="text-[11px] font-semibold text-muted tabular-nums">
                                {{ load.students_count }} Estudiantes
                            </span>
                        </div>

                        <!-- Subject Name & Code -->
                        <div class="flex items-start justify-between gap-2 mb-2">
                            <h3 class="text-base font-extrabold text-main group-hover:text-inst transition-colors leading-snug">
                                {{ load.subject?.name }}
                            </h3>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span v-if="isDualRole && load.is_own_load" class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px] uppercase">
                                    Mi Materia
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted font-bold text-[10px]">
                                    {{ load.subject?.code }}
                                </span>
                            </div>
                        </div>

                        <!-- Teacher Info (if Admin or Coordinator) -->
                        <div v-if="(isAdmin || isCoordinator) && load.teacher" class="flex items-center gap-2 mt-1 mb-3 text-xs font-medium text-muted">
                            <i class="fas fa-chalkboard-teacher text-[11px]"></i>
                            <span class="truncate">{{ load.teacher.name }}</span>
                        </div>

                        <!-- Active/Selected Lapse Progress Bar -->
                        <div class="my-3.5 p-3 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)]">
                            <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-muted text-[11px]">{{ load.metrics.label }}:</span>
                                    <span 
                                        v-if="load.metrics.badge" 
                                        class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded"
                                        :class="load.metrics.isOpen 
                                            ? 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]' 
                                            : 'bg-[var(--ui-border)] text-muted'"
                                    >
                                        {{ load.metrics.badge }}
                                    </span>
                                </div>
                                <span 
                                    class="font-bold text-[11px] tabular-nums"
                                    :class="load.metrics.status === 'complete' 
                                        ? 'text-[var(--status-success-text)]' 
                                        : (load.metrics.status === 'partial' ? 'text-[var(--status-warning-text)]' : 'text-muted')"
                                >
                                    {{ load.metrics.loaded }} / {{ load.metrics.expected }} ({{ load.metrics.percentage }}%)
                                </span>
                            </div>
                            <div class="w-full bg-[var(--ui-border)] rounded-full h-2 overflow-hidden">
                                <div
                                    class="h-full rounded-full transition-all duration-500"
                                    :class="load.metrics.status === 'complete' 
                                        ? 'bg-[#28A745]' 
                                        : (load.metrics.status === 'partial' ? 'bg-[#FFC107]' : 'bg-[var(--text-secondary)]/30')"
                                    :style="{ width: `${Math.min(load.metrics.percentage, 100)}%` }"
                                ></div>
                            </div>
                        </div>
                    </div>

                    <!-- Lapses Selection Buttons -->
                    <div class="space-y-2 mt-2 pt-3 border-t border-[var(--ui-border-subtle)]">
                        <p class="text-[10px] font-bold text-muted uppercase tracking-wider">
                            {{ (!isDualRole || load.is_own_load) ? 'Seleccionar Lapso para Calificar' : 'Ver Notas por Lapso (Solo Lectura)' }}
                        </p>
                        <div class="grid grid-cols-3 gap-2">
                            <Link
                                v-for="lapse in lapses"
                                :key="lapse.id"
                                :href="load.is_creation_group ? `/grades/creation-group/${load.creation_group_id}/${lapse.id}` : `/grades/${load.section_id}/${load.subject_id}/${lapse.id}`"
                                class="flex flex-col items-center py-2 px-1 rounded-xl border transition-all duration-200"
                                :class="lapse.is_open
                                    ? 'border-[#28A745]/30 bg-[var(--status-success-soft)] text-[var(--status-success-text)] hover:border-[#28A745]/60'
                                    : 'border-[var(--ui-border)] bg-[var(--ui-bg-subtle)] text-muted hover:text-main'"
                            >
                                <span class="text-[11px] font-bold uppercase tracking-tight truncate w-full text-center">{{ lapse.name }}</span>
                                
                                <div class="mt-0.5 flex items-center gap-1">
                                    <span 
                                        class="text-[10px] font-bold tabular-nums"
                                        :class="(load.lapses_progress?.[lapse.id]?.loaded ?? 0) >= load.students_count && load.students_count > 0 
                                            ? 'text-[var(--status-success-text)]' 
                                            : 'text-muted'"
                                    >
                                        {{ load.lapses_progress?.[lapse.id]?.loaded ?? 0 }}/{{ load.students_count }}
                                    </span>
                                </div>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
            </div>
        </div>
    </AppLayout>
</template>
