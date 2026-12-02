<script setup>
import { ref, computed } from 'vue'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { Link, router } from '@inertiajs/vue3'

const props = defineProps({
    sections: { type: Array, default: () => [] },
    activeYear: { type: Object, default: null },
    selectedYear: { type: Object, default: null },
    schoolYears: { type: Array, default: () => [] },
    levels: { type: Array, default: () => [] },
    enrollments: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
})

const currentYear = computed(() => props.selectedYear || props.activeYear)
const schoolYearId = ref(props.filters.school_year_id || currentYear.value?.id || '')
const gradeLevelId = ref(props.filters.grade_level_id || '')

// Buscador y ordenamiento
const searchQuery = ref('')
const sortCol = ref(null)
const sortDir = ref('asc')

const processedEnrollments = computed(() => {
    let result = [...props.enrollments]

    // Búsqueda
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase()
        result = result.filter(enrollment => {
            const student = enrollment.student
            const cedula = student?.cedula?.toLowerCase() || ''
            const name = `${student?.last_name || ''}, ${student?.first_name || ''}`.toLowerCase()
            return cedula.includes(query) || name.includes(query)
        })
    }

    // Ordenamiento
    if (sortCol.value) {
        result.sort((a, b) => {
            let valA = sortCol.value === 'cedula' ? a.student?.cedula : `${a.student?.last_name}, ${a.student?.first_name}`
            let valB = sortCol.value === 'cedula' ? b.student?.cedula : `${b.student?.last_name}, ${b.student?.first_name}`

            // Manejo de nulos
            if (!valA) valA = ''
            if (!valB) valB = ''

            if (typeof valA === 'string') valA = valA.toLowerCase()
            if (typeof valB === 'string') valB = valB.toLowerCase()

            if (valA < valB) return sortDir.value === 'asc' ? -1 : 1
            if (valA > valB) return sortDir.value === 'asc' ? 1 : -1
            return 0
        })
    }

    return result
})

function toggleSort(col) {
    if (sortCol.value === col) {
        if (sortDir.value === 'asc') sortDir.value = 'desc'
        else { sortCol.value = null; sortDir.value = 'asc' }
    } else {
        sortCol.value = col
        sortDir.value = 'asc'
    }
}

function loadFiltered() {
    router.get('/reports', {
        school_year_id: schoolYearId.value,
        grade_level_id: gradeLevelId.value,
    }, { preserveState: true })
}

function printSabana(sectionId, lapseId) {
    window.open(`/reports/print-sabana/${sectionId}/${lapseId}`, '_blank')
}

function printStudents(sectionId) {
    const yearId = currentYear.value?.id
    if (!yearId) return
    const url = `/reports/print-students/${yearId}/${sectionId}`
    window.open(url, '_blank')
}

function selectSection(id) {
    // Resetear filtros al cambiar de vista
    searchQuery.value = ''
    sortCol.value = null
    sortDir.value = 'asc'

    router.get('/reports', { 
        school_year_id: schoolYearId.value,
        grade_level_id: gradeLevelId.value,
        section_id: id 
    }, { preserveState: true })
}

function download(enrollmentId) {
    window.open(`/reports/download/${enrollmentId}`, '_blank')
}

function downloadBatch() {
    window.open(`/reports/download-batch/${props.filters.section_id}`, '_blank')
}
</script>

<template>
    <AppLayout
        title="Reportes y Boletas"
        subtitle="Descarga boletas de calificaciones oficiales y reportes en PDF"
    >
        <div class="space-y-5 max-w-7xl mx-auto">
            <!-- Filter Bar -->
            <div v-if="!filters.section_id" class="card-modern rounded-2xl p-4 flex flex-col sm:flex-row gap-3 items-stretch sm:items-end justify-end">
                    <!-- Selector de Año Escolar -->
                    <div class="flex flex-col gap-1 min-w-[200px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Año Escolar</label>
                        <div class="relative">
                            <select 
                                v-model="schoolYearId" 
                                @change="loadFiltered" 
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer pr-9"
                            >
                                <option v-for="year in schoolYears" :key="year.id" :value="year.id">
                                    {{ year.name }} {{ year.is_active ? '★ (Activo)' : '' }}
                                </option>
                            </select>
                            <i class="fas fa-calendar-alt absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>

                    <!-- Filtro por Nivel -->
                    <div class="flex flex-col gap-1 min-w-[190px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Filtrar por Nivel</label>
                        <div class="relative">
                            <select 
                                v-model="gradeLevelId" 
                                @change="loadFiltered" 
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer pr-9"
                            >
                                <option value="">Todos los Niveles</option>
                                <option v-for="lvl in levels" :key="lvl.id" :value="lvl.id">{{ lvl.name }}</option>
                            </select>
                            <i class="fas fa-filter absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>
            </div>

            <!-- Status Check -->
            <div v-if="!currentYear" class="card-modern rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 p-5">
                <div class="flex items-center gap-3 text-[var(--status-warning-text)]">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                    <p class="font-bold text-sm">No se encontró información para el año escolar seleccionado.</p>
                </div>
            </div>

            <div v-else class="space-y-6">
                <!-- Secciones Selection Grid -->
                <div v-if="!filters.section_id">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-1.5 h-5 bg-[#003399] dark:bg-[#3B76F6] rounded-full"></div>
                            <h3 class="text-base font-extrabold text-main">
                                Secciones Disponibles — <span class="text-inst">{{ currentYear.name }}</span>
                            </h3>
                        </div>
                        <span v-if="currentYear.is_active" class="px-2.5 py-1 bg-[var(--status-success-soft)] text-[var(--status-success-text)] border border-[#28A745]/25 text-[10px] font-bold uppercase tracking-wider rounded-lg">
                            Año Activo
                        </span>
                        <span v-else class="px-2.5 py-1 bg-[var(--ui-bg-subtle)] text-muted border border-[var(--ui-border)] text-[10px] font-bold uppercase tracking-wider rounded-lg">
                            Histórico
                        </span>
                    </div>

                    <div v-if="sections.length === 0" class="p-12 text-center card-modern rounded-2xl">
                        <div class="w-14 h-14 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-2xl flex items-center justify-center mx-auto mb-3 text-muted text-xl">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <h4 class="text-base font-bold text-main">No hay secciones registradas</h4>
                        <p class="text-xs text-muted mt-1">No se encontraron secciones para este año escolar o filtro de nivel seleccionado.</p>
                    </div>
                    
                    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                        <div
                            v-for="section in sections"
                            :key="section.id"
                            class="card-modern card-kpi rounded-2xl p-5 flex flex-col justify-between group"
                        >
                            <div>
                                <div class="flex items-start justify-between mb-3.5">
                                    <div class="w-10 h-10 kpi-icon-primary rounded-xl flex items-center justify-center text-lg">
                                        <i class="fas fa-layer-group"></i>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-lg bg-[var(--ui-bg-subtle)] text-muted text-[10px] font-bold uppercase tracking-wider border border-[var(--ui-border)]">
                                        {{ section.grade_level?.name }}
                                    </span>
                                </div>

                                <h4 class="text-base font-extrabold text-main group-hover:text-inst transition-colors">
                                    Sección {{ section.name }}
                                </h4>
                                <p class="text-xs font-semibold text-muted mt-0.5 uppercase tracking-wider">
                                    {{ section.grade_level?.name }}
                                </p>

                                <div class="h-px bg-[var(--ui-border-subtle)] w-full my-4"></div>
                                
                                <h5 class="text-[10px] font-bold text-muted uppercase tracking-wider mb-2 text-center">Sábanas de Notas</h5>
                                <div class="flex gap-2 mb-3.5">
                                    <button 
                                        v-for="lapse in currentYear.lapses" 
                                        :key="lapse.id"
                                        @click="printSabana(section.id, lapse.id)"
                                        class="flex-1 py-2 bg-[var(--inst-primary-soft)] text-inst hover:bg-[#003399] hover:text-white rounded-xl text-[10px] font-bold uppercase transition-colors cursor-pointer"
                                    >
                                        Lapso {{ lapse.number || lapse.order_num }}
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <button 
                                    @click="selectSection(section.id)"
                                    class="w-full flex items-center justify-center gap-2 py-2.5 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-main hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 hover:text-inst text-xs font-bold uppercase tracking-wider rounded-xl transition-all cursor-pointer"
                                >
                                    <i class="fas fa-users text-xs"></i>
                                    Ver Estudiantes
                                </button>
                                <button
                                    @click="printStudents(section.id)"
                                    class="w-full flex items-center justify-center gap-2 py-2.5 btn-inst text-xs font-bold uppercase tracking-wider rounded-xl cursor-pointer"
                                >
                                    <i class="fas fa-print text-xs"></i>
                                    Lista de Estudiantes
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Students List in Section -->
                <div v-else class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <button 
                            @click="selectSection(null)"
                            class="flex items-center gap-2 px-4 py-2 bg-[var(--ui-bg-surface)] text-muted hover:text-inst font-bold text-xs uppercase tracking-wider rounded-xl border border-[var(--ui-border)] transition-all w-fit cursor-pointer"
                        >
                            <i class="fas fa-arrow-left text-xs"></i>
                            Volver
                        </button>

                        <div class="flex flex-col sm:flex-row items-center gap-3 w-full md:w-auto">
                            <!-- Buscador -->
                            <div class="relative w-full md:w-64">
                                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-muted text-sm"></i>
                                <input 
                                    v-model="searchQuery" 
                                    type="text" 
                                    placeholder="Buscar por cédula o nombre..." 
                                    class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl pl-9 pr-4 py-2 text-sm text-main placeholder:text-muted focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all"
                                >
                            </div>
                            
                            <!-- Ordenar -->
                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <div class="relative w-full sm:w-40">
                                    <select v-model="sortCol" class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl pl-3.5 pr-9 py-2 text-xs text-main font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer">
                                        <option :value="null">Por Nombre</option>
                                        <option value="cedula">Por Cédula</option>
                                    </select>
                                    <i class="fas fa-sort absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                                </div>
                                <button @click="sortDir = sortDir === 'asc' ? 'desc' : 'asc'" class="flex shrink-0 items-center justify-center w-9 h-9 bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl text-muted hover:text-inst transition-colors cursor-pointer" :title="sortDir === 'asc' ? 'Ascendente' : 'Descendente'">
                                    <i class="fas" :class="sortDir === 'asc' ? 'fa-sort-amount-down-alt' : 'fa-sort-amount-up'"></i>
                                </button>
                            </div>

                            <!-- Botón Masivo -->
                            <button 
                                @click="downloadBatch"
                                class="w-full sm:w-auto flex items-center justify-center gap-2 px-5 py-2.5 btn-inst font-bold text-xs uppercase tracking-wider rounded-xl cursor-pointer"
                            >
                                <i class="fas fa-file-pdf"></i>
                                Descargar Todas (Masivo)
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div 
                            v-for="enrollment in processedEnrollments" 
                            :key="enrollment.id"
                            class="card-modern p-3.5 sm:p-4 rounded-xl flex flex-col md:flex-row md:items-center justify-between gap-3 group"
                        >
                            <!-- Info Principal -->
                            <div class="flex items-center gap-3.5 flex-1 min-w-0">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm bg-[var(--inst-primary-soft)] text-inst shrink-0">
                                    {{ enrollment.student?.first_name?.charAt(0) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-main truncate">{{ enrollment.student?.last_name }}, {{ enrollment.student?.first_name }}</h3>
                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mt-0.5 text-xs font-medium text-muted">
                                        <span class="flex items-center gap-1.5 shrink-0"><i class="fas fa-id-card opacity-60"></i> {{ enrollment.student?.cedula || 'Sin Cédula' }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Acciones -->
                            <div class="flex items-center justify-end w-full md:w-auto shrink-0">
                                <button 
                                    @click="download(enrollment.id)"
                                    class="w-full sm:w-auto flex items-center justify-center gap-2 px-4 py-2.5 bg-[var(--inst-primary-soft)] text-inst hover:bg-[#003399] hover:text-white text-xs font-bold uppercase tracking-wider rounded-xl transition-all cursor-pointer"
                                >
                                    <i class="fas fa-file-pdf text-sm"></i>
                                    Descargar Boleta
                                </button>
                            </div>
                        </div>
                        
                        <!-- Empty Section -->
                        <div v-if="processedEnrollments.length === 0" class="p-16 text-center card-modern rounded-2xl">
                            <div class="w-14 h-14 bg-[var(--ui-bg-subtle)] rounded-full flex items-center justify-center mx-auto mb-3 text-muted">
                                <i class="fas fa-search text-xl"></i>
                            </div>
                            <h3 class="text-base font-bold text-main">No hay resultados</h3>
                            <p class="text-muted text-xs mt-1">No se encontraron estudiantes con esos datos de búsqueda.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
