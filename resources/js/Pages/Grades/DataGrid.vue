<script setup>
import { ref, computed, watch } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import axios from 'axios'
import AppLayout from '@/Components/Layout/AppLayout.vue'

const props = defineProps({
    section: Object,
    subject: Object,
    lapse: Object,
    enrollments: Array,
})

const searchQuery = ref('')
const sortOrder = ref('name')
const debounceTimers = {}

// Initialize local state for immediate visual feedback
const localRows = ref(
    props.enrollments.map(enrollment => {
        const grade = enrollment.grades?.[0]
        const scoreVal = grade?.score ?? null
        return {
            enrollment_id: enrollment.id,
            student_name: `${enrollment.student.last_name}, ${enrollment.student.first_name}`,
            cedula: enrollment.student.cedula,
            score: scoreVal,
            saving: false,
            saved: false,
            lastSavedScore: scoreVal
        }
    })
)

watch(() => props.enrollments, (newVal) => {
    // Sync external changes (if any) while avoiding overwriting local typing
    newVal.forEach(enrollment => {
        const grade = enrollment.grades?.[0]
        const local = localRows.value.find(r => r.enrollment_id === enrollment.id)
        if (local && !local.saving && !debounceTimers[local.enrollment_id]) {
            const scoreVal = grade?.score ?? null
            local.score = scoreVal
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
    if (!props.lapse.is_open) return
    let current = parseInt(row.score)
    if (isNaN(current)) current = 0
    if (current < 20) {
        row.score = current + 1
        triggerSave(row, true)
    }
}

function decrementScore(row) {
    if (!props.lapse.is_open) return
    let current = parseInt(row.score)
    if (isNaN(current)) current = 0
    if (current > 1) {
        row.score = current - 1
        triggerSave(row, true)
    }
}

function onInput(row) {
    if (!props.lapse.is_open) return
    triggerSave(row, false)
}

function onBlurOrChange(row) {
    if (!props.lapse.is_open) return
    if (props.subject.grading_type !== 'qualitative') {
        if (row.score !== null && row.score !== '') {
            let s = parseInt(row.score)
            if (!isNaN(s)) {
                if (s > 20) s = 20
                if (s < 1) s = 1
                row.score = s
            } else {
                row.score = null
            }
        }
    }
    triggerSave(row, true)
}

function triggerSave(row, immediate = false) {
    if (!props.lapse.is_open) return
    
    // Clear individual timer for this specific row if exists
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
    let scoreToSend = row.score

    if (props.subject.grading_type !== 'qualitative') {
        if (row.score !== null && row.score !== '') {
            let s = parseInt(row.score)
            if (isNaN(s)) return
            if (s > 20) s = 20
            if (s < 1) s = 1
            row.score = s
            scoreToSend = s
        } else {
            return
        }
    } else {
        if (!scoreToSend) return
    }

    // Skip redundant network call if score has already been saved
    if (scoreToSend === row.lastSavedScore) {
        return
    }

    row.saving = true
    row.saved = false
    row.hasError = false
    row.errorMessage = ''

    axios.patch('/grades', {
        enrollment_id: row.enrollment_id,
        subject_id: props.subject.id,
        lapse_id: props.lapse.id,
        score: scoreToSend,
    })
    .then(() => {
        row.saving = false
        row.saved = true
        row.hasError = false
        row.lastSavedScore = scoreToSend
        setTimeout(() => { row.saved = false }, 2000)
    })
    .catch((err) => {
        row.saving = false
        row.saved = false
        row.hasError = true
        row.errorMessage = err.response?.data?.message || 'Error al guardar la nota'
        console.error('Error al guardar nota:', err)
    })
}
</script>

<template>
    <AppLayout
        :title="`Notas — ${subject.name}`"
        :subtitle="`${section.grade_level?.name} · Sección ${section.name} · ${lapse.name}`"
    >
        <div class="space-y-6 max-w-7xl mx-auto pb-10">
            <!-- Header & Breadcrumbs -->
            <div class="animate-fade-in-up">
                <div class="flex items-center gap-4 mb-4">
                    <Link href="/grades" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted font-bold text-xs uppercase tracking-wider hover:text-inst hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 transition-all flex items-center gap-2 group">
                        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i> Volver
                    </Link>

                    <nav class="flex items-center gap-3 text-[10px] font-bold uppercase tracking-wider text-muted hidden sm:flex">
                        <Link href="/grades" class="hover:text-inst transition-colors">Notas</Link>
                        <i class="fas fa-chevron-right text-[8px]"></i>
                        <span class="text-main">{{ subject.name }}</span>
                    </nav>
                </div>

                <div class="card-modern rounded-2xl p-5 sm:p-6 relative overflow-hidden">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative z-10">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5 mb-1.5">
                                <h1 class="text-xl sm:text-2xl font-extrabold text-main">{{ subject.name }}</h1>
                                <span class="px-2.5 py-0.5 bg-[var(--inst-primary-soft)] text-inst text-[10px] font-bold rounded-lg uppercase tracking-wider">
                                    {{ lapse.name }}
                                </span>
                            </div>
                            <p class="text-muted font-semibold uppercase tracking-wider text-xs">
                                {{ section.grade_level?.name }} — Sección {{ section.name }}
                            </p>
                        </div>
                        
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <div
                                class="flex w-full items-center justify-center gap-2.5 px-4 py-2.5 rounded-xl border"
                                :class="lapse.is_open
                                    ? 'bg-[var(--status-success-soft)] border-[#28A745]/25 text-[var(--status-success-text)]'
                                    : 'bg-[var(--status-danger-soft)] border-[#DC3545]/25 text-[var(--status-danger)]'"
                            >
                                <div
                                    class="w-2.5 h-2.5 rounded-full animate-pulse-slow"
                                    :class="lapse.is_open ? 'bg-[#28A745]' : 'bg-[#DC3545]'"
                                ></div>
                                <span class="text-xs font-bold uppercase tracking-wider">
                                    {{ lapse.is_open ? 'Lapso Abierto' : 'Solo Lectura' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mt-5 pt-4 border-t border-[var(--ui-border-subtle)]">
                        <div class="flex justify-between items-end mb-2">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-muted">Progreso de Carga</span>
                            <span class="text-sm font-extrabold tabular-nums" :class="progress.loaded === progress.total ? 'text-[var(--status-success-text)]' : 'text-inst'">
                                {{ progress.loaded }} / {{ progress.total }} <span class="text-[10px] text-muted ml-1">({{ progress.percentage }}%)</span>
                            </span>
                        </div>
                        <div class="w-full bg-[var(--ui-border)] rounded-full h-2.5 overflow-hidden">
                            <div 
                                class="h-2.5 rounded-full transition-all duration-500 ease-out"
                                :class="progress.loaded === progress.total ? 'bg-[#28A745]' : 'bg-gradient-to-r from-[#003399] to-[#2563EB]'"
                                :style="`width: ${progress.percentage}%`"
                            ></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Lock Warning -->
            <div v-if="!lapse.is_open" class="flex items-center gap-3.5 p-4 bg-[var(--status-warning-soft)] border border-[#FFC107]/30 rounded-2xl">
                <div class="w-8 h-8 kpi-icon-warning rounded-xl flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-lock"></i>
                </div>
                <p class="text-xs font-semibold text-[var(--status-warning-text)] leading-relaxed">
                    Este lapso ha sido cerrado. Los cambios no están permitidos y la información se presenta en modo histórico.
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
                    :class="[getScoreColor(row.score), !lapse.is_open ? 'opacity-75' : 'hover:shadow-sm']"
                >
                    <!-- Info Estudiante -->
                    <div class="flex items-center gap-3.5 flex-1 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-[var(--ui-bg-surface)] text-muted flex items-center justify-center font-bold text-[11px] shrink-0 border border-[var(--ui-border)] tabular-nums">
                            {{ idx + 1 }}
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-sm font-bold text-main truncate">{{ row.student_name }}</h3>
                            <p class="text-xs font-medium text-muted mt-0.5 flex items-center gap-1.5">
                                <i class="fas fa-id-card opacity-60"></i> {{ row.cedula || 'Sin Cédula' }}
                            </p>
                        </div>
                    </div>

                    <!-- Controles de Nota -->
                    <div class="flex items-center justify-between sm:justify-end gap-2.5 w-full sm:w-auto bg-[var(--ui-bg-surface)]/80 p-1.5 rounded-xl border border-[var(--ui-border-subtle)]">
                        
                        <!-- Status Indicator -->
                        <div class="w-6 flex justify-center shrink-0">
                            <i v-if="row.saving" class="fas fa-spinner fa-spin text-muted text-sm"></i>
                            <i v-else-if="row.saved" class="fas fa-check-circle text-[var(--status-success-text)] text-sm"></i>
                            <i v-else-if="row.hasError" class="fas fa-exclamation-circle text-[var(--status-danger)] text-sm animate-pulse" :title="row.errorMessage || 'Error al guardar'"></i>
                        </div>

                        <template v-if="subject.grading_type !== 'qualitative'">
                            <!-- Decrement -->
                            <button 
                                @click="decrementScore(row)"
                                :disabled="!lapse.is_open || !$can('grades.edit')"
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
                                    :disabled="!lapse.is_open || !$can('grades.edit')"
                                    type="number" 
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
                                :disabled="!lapse.is_open || !$can('grades.edit')"
                                class="w-10 h-10 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex items-center justify-center text-base transition-all group active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                            >
                                <i class="fas fa-plus" :class="getIconColor(row.score)"></i>
                            </button>
                        </template>
                        <template v-else>
                            <div class="relative w-24 h-11">
                                <select 
                                    v-model="row.score"
                                    @change="onBlurOrChange(row)"
                                    :disabled="!lapse.is_open || !$can('grades.edit')"
                                    class="w-full h-full border rounded-xl text-center text-base font-extrabold focus:ring-0 outline-none transition-all disabled:opacity-60 appearance-none px-2"
                                    :class="row.hasError 
                                        ? 'border-[#DC3545] bg-[var(--status-danger-soft)] text-[var(--status-danger)]' 
                                        : 'bg-[var(--ui-bg-surface)] border-[var(--ui-border)] text-main focus:border-[#003399] dark:focus:border-[#7BA8FF]'"
                                >
                                    <option :value="null">--</option>
                                    <option value="20.00">A</option>
                                    <option value="16.00">B</option>
                                    <option value="12.00">C</option>
                                    <option value="10.00">D</option>
                                    <option value="5.00">E</option>
                                </select>
                                <i class="fas fa-chevron-down absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>

<style scoped>
/* Ocultar flechas del input number */
input[type=number]::-webkit-inner-spin-button, 
input[type=number]::-webkit-outer-spin-button { 
  -webkit-appearance: none; 
  margin: 0; 
}
input[type=number] {
  -moz-appearance: textfield;
}
</style>