<script setup>
import { ref, computed, watch } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import axios from 'axios'
import AppLayout from '@/Components/Layout/AppLayout.vue'

const props = defineProps({
    section: Object,
    subject: Object,
    enrollments: Array,
    isClosed: Boolean,
})

const searchQuery = ref('')
const sortOrder = ref('name')
const debounceTimers = {}

function normalizeScore(rawScore) {
    if (rawScore === null || rawScore === undefined || rawScore === '') return null
    const parsed = parseInt(rawScore, 10)
    return isNaN(parsed) ? null : parsed
}

// Initialize local state for immediate visual feedback
const localRows = ref(
    props.enrollments.map(enrollment => {
        const revGrade = enrollment.revision_grades?.[0]
        const scoreVal = normalizeScore(revGrade?.score)
        return {
            enrollment_id: enrollment.id,
            student_name: `${enrollment.student.last_name}, ${enrollment.student.first_name}`,
            cedula: enrollment.student.cedula,
            base_definitive: enrollment.base_definitive ?? null,
            score: scoreVal,
            status: revGrade?.status ?? 'pending',
            saving: false,
            saved: false,
            lastSavedScore: scoreVal
        }
    })
)

watch(() => props.enrollments, (newVal) => {
    // Sync external changes (if any) while avoiding overwriting local typing
    newVal.forEach(enrollment => {
        const revGrade = enrollment.revision_grades?.[0]
        const local = localRows.value.find(r => r.enrollment_id === enrollment.id)
        if (local && !local.saving && !debounceTimers[local.enrollment_id]) {
            const scoreVal = normalizeScore(revGrade?.score)
            local.score = scoreVal
            local.base_definitive = enrollment.base_definitive ?? null
            local.status = revGrade?.status ?? 'pending'
            local.lastSavedScore = scoreVal
        }
    })
}, { deep: true })

const filteredRows = computed(() => {
    let result = [...localRows.value]
    
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase()
        result = result.filter(row => {
            return row.student_name.toLowerCase().includes(query) || 
                   (row.cedula && row.cedula.toLowerCase().includes(query))
        })
    }
    
    if (sortOrder.value === 'cedula') {
        result.sort((a, b) => {
            const valA = a.cedula || ''
            const valB = b.cedula || ''
            return valA.localeCompare(valB)
        })
    } else {
        result.sort((a, b) => {
            const valA = a.student_name || ''
            const valB = b.student_name || ''
            return valA.localeCompare(valB)
        })
    }
    
    return result
})

const progress = computed(() => {
    const total = localRows.value.length
    const loaded = localRows.value.filter(r => r.score !== null && r.score !== '').length
    const percentage = total === 0 ? 0 : Math.round((loaded / total) * 100)
    return { total, loaded, percentage }
})

function getScoreColor(score) {
    if (score === null || score === '') return 'border-[var(--ui-border)]'
    const s = parseInt(score)
    if (isNaN(s)) return 'border-[var(--ui-border)]'
    if (s < 10) return 'border-[#DC3545]/40 bg-[var(--status-danger-soft)]'
    if (s < 15) return 'border-[#FFC107]/40 bg-[var(--status-warning-soft)]'
    return 'border-[#28A745]/40 bg-[var(--status-success-soft)]'
}

function getIconColor(score) {
    if (score === null || score === '') return 'text-muted group-hover:text-main'
    const s = parseInt(score)
    if (isNaN(s)) return 'text-muted'
    if (s < 10) return 'text-[var(--status-danger)]'
    if (s < 15) return 'text-[var(--status-warning-text)]'
    return 'text-[var(--status-success-text)]'
}

function incrementScore(row) {
    if (props.isClosed) return
    let current = parseInt(row.score)
    if (isNaN(current)) current = 0
    if (current < 20) {
        row.score = current + 1
        triggerSave(row, true)
    }
}

function decrementScore(row) {
    if (props.isClosed) return
    let current = parseInt(row.score)
    if (isNaN(current)) current = 0
    if (current > 1) {
        row.score = current - 1
        triggerSave(row, true)
    }
}

function onInput(row) {
    if (props.isClosed) return
    triggerSave(row, false)
}

function onBlurOrChange(row) {
    if (props.isClosed) return
    let s = parseInt(row.score)
    if (isNaN(s) || row.score === '') {
        row.score = null
        row.status = 'pending'
    } else {
        if (s > 20) row.score = 20
        if (s < 1) row.score = 1
        row.status = row.score >= 10 ? 'approved' : 'failed'
    }
    triggerSave(row, true)
}

function triggerSave(row, immediate = false) {
    if (props.isClosed) return
    
    // Update local status for immediate UI feedback
    if (row.score !== null && row.score !== '') {
        row.status = row.score >= 10 ? 'approved' : 'failed'
    } else {
        row.status = 'pending'
    }
    
    // Clear previous timer for this student
    if (debounceTimers[row.enrollment_id]) {
        clearTimeout(debounceTimers[row.enrollment_id])
        delete debounceTimers[row.enrollment_id]
    }
    
    if (immediate) {
        saveToServer(row)
    } else {
        debounceTimers[row.enrollment_id] = setTimeout(() => {
            delete debounceTimers[row.enrollment_id]
            saveToServer(row)
        }, 500)
    }
}

function saveToServer(row) {
    let s = parseInt(row.score)
    if (isNaN(s) || row.score === '') {
        return
    }
    if (s > 20) s = 20
    if (s < 1) s = 1
    row.score = s

    if (s === row.lastSavedScore) {
        return
    }

    row.saving = true
    row.saved = false
    row.hasError = false
    row.errorMessage = ''

    axios.patch('/revisions', {
        enrollment_id: row.enrollment_id,
        subject_id: props.subject.id,
        score: s,
    })
    .then((res) => {
        row.saving = false
        row.saved = true
        row.hasError = false
        row.lastSavedScore = s
        if (res.data?.status) {
            row.status = res.data.status
        }
        setTimeout(() => { row.saved = false }, 2000)
    })
    .catch((err) => {
        row.saving = false
        row.saved = false
        row.hasError = true
        row.errorMessage = err.response?.data?.message || 'Error al guardar nota de revisión'
        console.error('Error al guardar nota de revisión:', err)
    })
}
</script>

<template>
    <AppLayout
        :title="`Revisiones — ${subject.name}`"
        :subtitle="`${section.grade_level?.name} · Sección ${section.name}`"
    >
        <div class="space-y-6 max-w-7xl mx-auto pb-10">
            <!-- Header & Breadcrumbs -->
            <div class="animate-fade-in-up">
                <div class="flex items-center gap-4 mb-4">
                    <Link href="/revisions" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted font-bold text-xs uppercase tracking-wider hover:text-[var(--status-danger)] transition-all flex items-center gap-2 group">
                        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i> Volver
                    </Link>

                    <nav class="flex items-center gap-3 text-[10px] font-bold uppercase tracking-wider text-muted hidden sm:flex">
                        <Link href="/revisions" class="hover:text-[var(--status-danger)] transition-colors">Revisiones</Link>
                        <i class="fas fa-chevron-right text-[8px]"></i>
                        <span class="text-main">{{ subject.name }}</span>
                    </nav>
                </div>

                <div class="card-modern rounded-2xl p-5 sm:p-6 relative overflow-hidden">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative z-10">
                        <div>
                            <div class="flex flex-wrap items-center gap-3 mb-1.5">
                                <h1 class="text-xl sm:text-2xl font-extrabold text-main">Evaluación de Revisión</h1>
                            </div>
                            <p class="text-muted font-semibold uppercase tracking-wider text-xs flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-main rounded-lg">
                                    {{ section.grade_level?.name }} — Sec. {{ section.name }}
                                </span>
                                <span class="text-[var(--status-danger)]">{{ subject.name }}</span>
                            </p>
                        </div>
                        
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <div
                                class="flex w-full items-center justify-center gap-2.5 px-4 py-2.5 rounded-xl border"
                                :class="!isClosed
                                    ? 'bg-[var(--status-warning-soft)] border-[#FFC107]/30 text-[var(--status-warning-text)]'
                                    : 'bg-[var(--ui-bg-subtle)] border-[var(--ui-border)] text-muted'"
                            >
                                <div
                                    class="w-2.5 h-2.5 rounded-full animate-pulse-slow"
                                    :class="!isClosed ? 'bg-[#FFC107]' : 'bg-[var(--text-secondary)]'"
                                ></div>
                                <span class="text-xs font-bold uppercase tracking-wider">
                                    {{ !isClosed ? 'Carga Abierta' : 'Año Cerrado (Solo Lectura)' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mt-5 pt-4 border-t border-[var(--ui-border-subtle)]">
                        <div class="flex justify-between items-end mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-muted">Progreso de Evaluaciones</span>
                            <span class="text-sm font-extrabold tabular-nums" :class="progress.loaded === progress.total ? 'text-[var(--status-success-text)]' : 'text-[var(--status-warning-text)]'">
                                {{ progress.loaded }} / {{ progress.total }} <span class="text-[10px] text-muted ml-1">({{ progress.percentage }}%)</span>
                            </span>
                        </div>
                        <div class="w-full bg-[var(--ui-border)] rounded-full h-2.5 overflow-hidden">
                            <div 
                                class="h-2.5 rounded-full transition-all duration-500 ease-out"
                                :class="progress.loaded === progress.total ? 'bg-[#28A745]' : 'bg-[#FFC107]'"
                                :style="`width: ${progress.percentage}%`"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="localRows.length === 0" class="card-modern rounded-2xl p-12 text-center">
                <div class="w-16 h-16 bg-[var(--status-success-soft)] rounded-2xl flex items-center justify-center mx-auto mb-4 text-[var(--status-success-text)]">
                    <i class="fas fa-check-circle text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-main">No hay aplazados</h3>
                <p class="text-muted text-sm mt-1 max-w-sm mx-auto">Todos los estudiantes aprobaron esta materia durante los lapsos regulares.</p>
            </div>

            <template v-else>
                <!-- Lock Warning -->
                <div v-if="isClosed" class="flex items-center gap-3.5 p-4 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-2xl">
                    <div class="w-8 h-8 bg-[var(--ui-bg-surface)] text-muted rounded-xl flex items-center justify-center flex-shrink-0 border border-[var(--ui-border)]">
                        <i class="fas fa-lock"></i>
                    </div>
                    <p class="text-xs font-semibold text-muted leading-relaxed">
                        El año escolar está cerrado. Los cambios en las notas de revisión no están permitidos.
                    </p>
                </div>

                <!-- Buscador y Ordenamiento -->
                <div class="flex flex-col sm:flex-row items-center gap-3 w-full">
                    <div class="relative w-full flex-1">
                        <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-muted"></i>
                        <input 
                            v-model="searchQuery" 
                            type="text" 
                            placeholder="Buscar estudiante por nombre o cédula..." 
                            class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl pl-11 pr-4 py-2.5 text-sm text-main placeholder:text-muted focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all"
                        >
                    </div>
                    <div class="w-full sm:w-auto relative">
                        <select v-model="sortOrder" class="w-full sm:w-56 bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-2.5 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer">
                            <option value="name">Ordenar por Apellido</option>
                            <option value="cedula">Ordenar por Cédula</option>
                        </select>
                        <i class="fas fa-sort absolute right-4 top-1/2 -translate-y-1/2 text-muted pointer-events-none"></i>
                    </div>
                </div>

                <!-- Grades List (Card Based) -->
                <div class="space-y-2.5">
                    <div v-if="filteredRows.length === 0" class="p-10 card-modern rounded-2xl text-center text-muted font-semibold">
                        <i class="fas fa-search text-3xl mb-3 opacity-30"></i>
                        <p>No se encontraron estudiantes.</p>
                    </div>

                    <div 
                        v-for="(row, idx) in filteredRows" 
                        :key="row.enrollment_id"
                        class="bg-[var(--ui-bg-surface)] p-3.5 sm:p-4 rounded-xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        :class="[getScoreColor(row.score), isClosed ? 'opacity-75' : 'hover:shadow-sm']"
                    >
                        <!-- Info Estudiante -->
                        <div class="flex items-center gap-3.5 flex-1 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-[var(--ui-bg-surface)] text-muted flex items-center justify-center font-bold text-[11px] shrink-0 border border-[var(--ui-border)] tabular-nums">
                                {{ idx + 1 }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-main truncate">{{ row.student_name }}</h3>
                                <div class="flex flex-wrap items-center gap-2 mt-0.5">
                                    <p class="text-xs font-medium text-muted flex items-center gap-1.5">
                                        <i class="fas fa-id-card opacity-60"></i> {{ row.cedula || 'Sin Cédula' }}
                                    </p>
                                    <span
                                        v-if="row.base_definitive !== null && row.base_definitive !== undefined"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-[var(--status-warning-soft)] border border-[#FFC107]/40 text-xs font-extrabold text-[var(--status-warning-text)] tabular-nums shadow-sm"
                                        title="Definitiva promedio de los 3 lapsos"
                                    >
                                        <i class="fas fa-calculator text-[10px] opacity-80"></i>
                                        Def. Base: {{ Number(row.base_definitive).toFixed(2) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Status Badge (Aprobado/Reprobado) -->
                        <div class="hidden sm:flex w-24 justify-center">
                            <span v-if="row.status === 'approved'" class="text-[10px] font-bold uppercase tracking-wider text-[var(--status-success-text)] bg-[var(--status-success-soft)] px-2.5 py-1 rounded-md">Aprobado</span>
                            <span v-else-if="row.status === 'failed'" class="text-[10px] font-bold uppercase tracking-wider text-[var(--status-danger)] bg-[var(--status-danger-soft)] px-2.5 py-1 rounded-md">Reprobado</span>
                            <span v-else class="text-[10px] font-bold uppercase tracking-wider text-muted bg-[var(--ui-bg-subtle)] px-2.5 py-1 rounded-md">Pendiente</span>
                        </div>

                        <!-- Controles de Nota -->
                        <div class="flex items-center justify-between sm:justify-end gap-2.5 w-full sm:w-auto bg-[var(--ui-bg-surface)]/80 p-1.5 rounded-xl border border-[var(--ui-border-subtle)]">
                            
                            <!-- Mobile Status Badge -->
                            <div class="sm:hidden flex w-full justify-center">
                                <span v-if="row.status === 'approved'" class="text-[10px] font-bold uppercase tracking-wider text-[var(--status-success-text)] bg-[var(--status-success-soft)] px-2 py-1 rounded-md">Aprobado</span>
                                <span v-else-if="row.status === 'failed'" class="text-[10px] font-bold uppercase tracking-wider text-[var(--status-danger)] bg-[var(--status-danger-soft)] px-2 py-1 rounded-md">Reprobado</span>
                                <span v-else class="text-[10px] font-bold uppercase tracking-wider text-muted bg-[var(--ui-bg-subtle)] px-2 py-1 rounded-md">Pendiente</span>
                            </div>

                            <!-- Status Indicator -->
                            <div class="w-6 flex justify-center shrink-0">
                                <i v-if="row.saving" class="fas fa-spinner fa-spin text-muted text-sm"></i>
                                <i v-else-if="row.saved" class="fas fa-check-circle text-[var(--status-success-text)] text-sm"></i>
                                <i v-else-if="row.hasError" class="fas fa-exclamation-circle text-[var(--status-danger)] text-sm animate-pulse" :title="row.errorMessage || 'Error al guardar'"></i>
                            </div>

                            <!-- Decrement -->
                            <button 
                                @click="decrementScore(row)"
                                :disabled="isClosed || !$can('revisions.edit')"
                                class="w-10 h-10 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex items-center justify-center text-base transition-all group active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                            >
                                <i class="fas fa-minus" :class="getIconColor(row.score)"></i>
                            </button>

                            <!-- Input Note -->
                            <div class="relative w-16 h-11">
                                <input 
                                    v-model="row.score"
                                    @input="onInput(row)"
                                    @change="onBlurOrChange(row)"
                                    @blur="onBlurOrChange(row)"
                                    @keyup.enter="onBlurOrChange(row)"
                                    :disabled="isClosed || !$can('revisions.edit')"
                                    type="number" 
                                    step="1"
                                    inputmode="numeric"
                                    min="1" 
                                    max="20"
                                    class="w-full h-full border rounded-xl text-center text-base font-extrabold tabular-nums focus:ring-0 outline-none transition-all disabled:opacity-60"
                                    :class="row.hasError 
                                        ? 'border-[#DC3545] bg-[var(--status-danger-soft)] text-[var(--status-danger)]' 
                                        : 'bg-[var(--ui-bg-surface)] border-[var(--ui-border)] text-main focus:border-[#003399] dark:focus:border-[#7BA8FF]'"
                                    placeholder="--"
                                >
                            </div>

                            <!-- Increment -->
                            <button 
                                @click="incrementScore(row)"
                                :disabled="isClosed || !$can('revisions.edit')"
                                class="w-10 h-10 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex items-center justify-center text-base transition-all group active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                            >
                                <i class="fas fa-plus" :class="getIconColor(row.score)"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>

<style scoped>
input[type=number]::-webkit-inner-spin-button, 
input[type=number]::-webkit-outer-spin-button { 
  -webkit-appearance: none; 
  margin: 0; 
}
input[type=number] {
  -moz-appearance: textfield;
}
</style>