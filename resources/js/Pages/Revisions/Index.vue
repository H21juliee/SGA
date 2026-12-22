<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { Link, router } from '@inertiajs/vue3'

const props = defineProps({
    loads: { type: Array, default: () => [] },
    activeYear: { type: Object, default: null },
    schoolYears: { type: Array, default: () => [] },
    allLapsesClosed: { type: Boolean, default: false },
    isCoordinator: { type: Boolean, default: false },
    coordinatedGradeLevels: { type: Array, default: () => [] },
})

const selectedYearId = ref(props.activeYear?.id)
const gradeLevelId = ref(
    props.isCoordinator && props.coordinatedGradeLevels?.length === 1
        ? props.coordinatedGradeLevels[0].id
        : ''
)
const isLoading = ref(false)
const sectionName = ref('')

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

const filteredLoads = computed(() => {
    let result = props.loads
    
    if (gradeLevelId.value) {
        result = result.filter(load => load.section?.grade_level?.id == gradeLevelId.value)
    }
    
    if (sectionName.value) {
        result = result.filter(load => load.section?.name === sectionName.value)
    }
    
    return result
})

function changeYear() {
    router.get('/revisions', { school_year_id: selectedYearId.value }, {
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
        title="Evaluación de Revisiones"
        subtitle="Gestione las notas de revisión de estudiantes aplazados"
    >
        <div class="space-y-5 max-w-7xl mx-auto">
            <!-- Filter Bar -->
            <div class="card-modern rounded-2xl p-4 flex flex-wrap items-end justify-end gap-3">
                <div class="flex flex-wrap items-end gap-3 w-full sm:w-auto">
                    <!-- Año Escolar Selector -->
                    <div class="flex flex-col gap-1 min-w-[190px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Año Escolar</label>
                        <div class="relative">
                            <select 
                                v-model="selectedYearId" 
                                @change="changeYear"
                                :disabled="isCoordinator || isLoading"
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <option v-for="year in schoolYears" :key="year.id" :value="year.id">
                                    {{ year.name }} {{ year.is_active ? '— (Año Actual)' : '' }}
                                </option>
                            </select>
                            <i class="fas absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isCoordinator ? 'fa-lock' : 'fa-chevron-down'"></i>
                        </div>
                    </div>

                    <!-- Año (Nivel) Selector -->
                    <div v-if="activeYear && (loads.length > 0 || isCoordinator)" class="flex flex-col gap-1 min-w-[170px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Filtrar por Año</label>
                        <div class="relative">
                            <select 
                                v-model="gradeLevelId" 
                                :disabled="isGradeLevelLocked || isLoading"
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <option v-if="!isGradeLevelLocked" value="">Todos los Años</option>
                                <option v-for="lvl in gradeLevels" :key="lvl.id" :value="lvl.id">{{ lvl.name }}</option>
                            </select>
                            <i class="fas absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isGradeLevelLocked ? 'fa-lock' : 'fa-filter'"></i>
                        </div>
                    </div>

                    <!-- Sección Selector -->
                    <div v-if="activeYear && loads.length > 0" class="flex flex-col gap-1 min-w-[140px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Sección</label>
                        <div class="relative">
                            <select 
                                v-model="sectionName" 
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option value="">Todas</option>
                                <option v-for="sec in sections" :key="sec" :value="sec">Sección {{ sec }}</option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>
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
                            <p class="text-[11px] text-muted font-medium">Actualizando revisiones</p>
                        </div>
                    </div>
                </div>

            <!-- Status Warnings -->
            <div v-if="!activeYear" class="card-modern rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 p-5">
                <div class="flex items-center gap-3 text-[var(--status-warning-text)]">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                    <p class="font-bold text-sm">No hay un año escolar activo configurado para este periodo.</p>
                </div>
            </div>

            <div v-else-if="!allLapsesClosed" class="card-modern rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 p-5">
                <div class="flex items-center gap-3 text-[var(--status-warning-text)]">
                    <i class="fas fa-lock-open text-xl"></i>
                    <p class="font-bold text-sm">Las revisiones no están disponibles. Debe cerrar todos los lapsos del año escolar primero.</p>
                </div>
            </div>

            <div v-else-if="loads.length === 0" class="card-modern rounded-2xl p-12 text-center">
                <div class="w-16 h-16 bg-[var(--status-success-soft)] border border-[#28A745]/25 rounded-2xl flex items-center justify-center mx-auto mb-4 text-[var(--status-success-text)]">
                    <i class="fas fa-check-circle text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-main">Sin materias pendientes de revisión</h3>
                <p class="text-muted text-sm mt-1 max-w-md mx-auto">No hay estudiantes aplazados que requieran evaluación de revisión en el año escolar seleccionado.</p>
            </div>

            <!-- Empty Filter Results -->
            <div v-else-if="filteredLoads.length === 0" class="card-modern rounded-2xl p-12 text-center">
                <div class="w-16 h-16 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-2xl flex items-center justify-center mx-auto mb-4 text-muted">
                    <i class="fas fa-search text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-main">No se encontraron materias</h3>
                <p class="text-muted text-sm mt-1 max-w-sm mx-auto">Intenta ajustar los filtros de año de estudio o sección.</p>
            </div>

            <!-- Loads Grid -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <Link
                    v-for="load in filteredLoads"
                    :key="load.id"
                    :href="`/revisions/${load.section_id}/${load.subject_id}`"
                    class="card-modern rounded-2xl p-5 border-t-[3px] border-t-[#DC3545] group hover:border-[#DC3545]/50 block transition-all"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-2" v-if="load.failed_students_count">
                                <span class="px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider rounded-lg bg-[var(--status-danger-soft)] text-[var(--status-danger)] flex items-center gap-1.5">
                                    <i class="fas fa-user-clock text-[9px]"></i>
                                    {{ load.failed_students_count }} {{ load.failed_students_count === 1 ? 'estudiante a revisión' : 'estudiantes a revisión' }}
                                </span>
                            </div>
                            <h3 class="text-base font-extrabold text-main group-hover:text-[var(--status-danger)] transition-colors leading-tight">
                                {{ load.subject?.name }}
                            </h3>
                            <p class="text-xs font-semibold text-muted mt-1 uppercase tracking-wider">
                                {{ load.section?.grade_level?.name }} · Sección {{ load.section?.name }}
                            </p>
                            <p v-if="load.teacher" class="text-[11px] font-medium text-muted mt-2 flex items-center gap-1.5">
                                <i class="fas fa-chalkboard-teacher opacity-60"></i>
                                <span class="truncate">{{ load.teacher.name }}</span>
                            </p>
                        </div>
                        <div class="w-9 h-9 bg-[var(--status-danger-soft)] text-[var(--status-danger)] rounded-xl flex items-center justify-center text-xs font-bold group-hover:bg-[#DC3545] group-hover:text-white transition-all shrink-0">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>
                </Link>
            </div>
            </div>
        </div>
    </AppLayout>
</template>
