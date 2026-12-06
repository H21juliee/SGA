<script setup>
import { ref, computed, watch } from 'vue'
import { router, Link } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import Swal from 'sweetalert2'

const props = defineProps({
    section: Object,
    subject: Object,
    date: String,
    lapse: Object,
    enrollments: Array,
    isLocked: Boolean,
    isManualLocked: { type: Boolean, default: false },
    lockNotes: { type: String, default: '' },
})

const hasSavedRecords = computed(() =>
    (props.enrollments || []).some(e => (e.attendances?.length ?? 0) > 0)
)

const currentDate = ref(props.date)
const searchQuery = ref('')
const sortCol = ref('student_name')
const activeNoteId = ref(null)
const today = new Date().toISOString().split('T')[0]

// Initialize local state for immediate visual feedback
const localRows = ref(
    props.enrollments.map(enrollment => {
        const att = enrollment.attendances?.[0]
        return {
            enrollment_id: enrollment.id,
            student_name: `${enrollment.student.last_name}, ${enrollment.student.first_name}`,
            cedula: enrollment.student.cedula,
            status: att?.status ?? 'present',
            notes: att?.notes ?? '',
            saving: false
        }
    })
)

watch(() => props.enrollments, (newVal) => {
    // Only update if not currently typing a note or if lengths differ
    localRows.value = newVal.map(enrollment => {
        const att = enrollment.attendances?.[0]
        const existing = localRows.value.find(r => r.enrollment_id === enrollment.id)
        return {
            enrollment_id: enrollment.id,
            student_name: `${enrollment.student.last_name}, ${enrollment.student.first_name}`,
            cedula: enrollment.student.cedula,
            status: att?.status ?? 'present',
            notes: existing?.notes !== undefined && existing.notes !== (att?.notes ?? '') && activeNoteId.value === enrollment.id 
                    ? existing.notes 
                    : (att?.notes ?? ''),
            saving: false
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
    
    if (sortCol.value === 'cedula') {
        result.sort((a, b) => (a.cedula || '').localeCompare(b.cedula || ''))
    } else {
        result.sort((a, b) => a.student_name.localeCompare(b.student_name))
    }
    
    return result
})

const stats = computed(() => {
    return {
        present: localRows.value.filter(r => r.status === 'present').length,
        absent: localRows.value.filter(r => r.status === 'absent').length,
        late: localRows.value.filter(r => r.status === 'late').length,
        excused: localRows.value.filter(r => r.status === 'excused').length,
        total: localRows.value.length
    }
})

function updateDate() {
    router.get(`/attendance/${props.section.id}`, { 
        date: currentDate.value,
        subject_id: props.subject.id 
    }, { preserveState: true })
}

function setStatus(row, newStatus) {
    if (props.isLocked || row.status === newStatus) return
    row.status = newStatus
    saveRow(row)
}

function updateNotes(row) {
    if (props.isLocked) return
    saveRow(row)
}

function saveNote(row) {
    if (props.isLocked) return
    saveRow(row)
    activeNoteId.value = null
}

function saveRow(row) {
    row.saving = true
    router.patch('/attendance', {
        enrollment_id: row.enrollment_id,
        subject_id: props.subject.id,
        date: props.date,
        status: row.status,
        notes: row.notes,
        lapse_id: props.lapse?.id,
    }, { 
        preserveScroll: true, 
        preserveState: true,
        onFinish: () => { row.saving = false }
    })
}

function markAllPresent() {
    if (props.isLocked) return
    
    localRows.value.forEach(row => {
        if (row.status !== 'present') {
            row.status = 'present'
        }
    })

    const changes = localRows.value.map(row => ({
        enrollment_id: row.enrollment_id,
        subject_id: props.subject.id,
        date: props.date,
        status: row.status,
        notes: row.notes,
        lapse_id: props.lapse?.id,
    }))

    router.post('/attendance/batch', { changes }, { preserveScroll: true, preserveState: true })
}

function finalizeAttendance() {
    Swal.fire({
        title: '¿Finalizar Asistencia?',
        text: 'Una vez finalizada, no se podrán realizar más cambios para este día.',
        icon: 'warning',
        input: 'textarea',
        inputLabel: 'Criterio u observación global del día (opcional)',
        inputPlaceholder: 'Ej. La sección no asistió a clase por situación fortuita o actividad especial...',
        inputAttributes: {
            maxlength: 500,
            rows: 3,
        },
        showCancelButton: true,
        confirmButtonText: 'Sí, finalizar',
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-2xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            input: 'text-xs font-semibold text-slate-700 rounded-xl border border-slate-200 p-3 mt-2',
            confirmButton: 'px-6 py-3 bg-emerald-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-emerald-600/20 hover:bg-emerald-500 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-slate-500/20 hover:bg-slate-400 transition-all mx-2'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const changes = localRows.value.map(row => ({
                enrollment_id: row.enrollment_id,
                subject_id: props.subject.id,
                date: props.date,
                status: row.status,
                notes: row.notes,
                lapse_id: props.lapse?.id,
            }))

            router.post('/attendance/lock', {
                subject_id: props.subject.id,
                section_id: props.section.id,
                date: props.date,
                session_note: result.value || null,
                changes,
            })
        }
    })
}

function unlockAttendance() {
    Swal.fire({
        title: '¿Reabrir Pase de Asistencia?',
        text: 'Se habilitará nuevamente la edición de esta fecha para el docente.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Sí, reabrir',
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            confirmButton: 'px-6 py-3 bg-amber-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-amber-400 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-slate-400 transition-all mx-2'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete('/attendance/lock', {
                data: {
                    subject_id: props.subject.id,
                    section_id: props.section.id,
                    date: props.date,
                },
                preserveScroll: true,
            })
        }
    })
}

function toggleNote(rowId) {
    if (activeNoteId.value === rowId) {
        activeNoteId.value = null
    } else {
        activeNoteId.value = rowId
    }
}
</script>

<template>
    <AppLayout
        :title="`Asistencia — ${subject.name}`"
        :subtitle="`${section.grade_level?.name} · Sección ${section.name}`"
    >
        <div class="space-y-6 max-w-7xl mx-auto pb-10">
            <!-- Header & Breadcrumbs -->
            <div>
                <div class="flex items-center gap-4 mb-4">
                    <Link href="/attendance" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted font-bold text-xs uppercase tracking-wider hover:text-inst hover:border-[#003399]/30 dark:hover:border-[#7BA8FF]/40 transition-all flex items-center gap-2 group">
                        <i class="fas fa-arrow-left group-hover:-translate-x-1 transition-transform"></i> Volver
                    </Link>

                    <nav class="flex items-center gap-3 text-[10px] font-bold uppercase tracking-wider text-muted hidden sm:flex">
                        <Link href="/attendance" class="hover:text-inst transition-colors">Asistencia</Link>
                        <i class="fas fa-chevron-right text-[8px]"></i>
                        <span class="text-main">{{ section.grade_level?.name }} — {{ section.name }}</span>
                    </nav>
                </div>

                <div class="card-modern rounded-2xl p-5 sm:p-6 relative overflow-hidden">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative z-10">
                        <div>
                            <div class="flex flex-wrap items-center gap-2.5 mb-1.5">
                                <h1 class="text-xl sm:text-2xl font-extrabold text-main">{{ subject.name }}</h1>
                                <span v-if="lapse" class="px-2.5 py-0.5 bg-[var(--inst-primary-soft)] text-inst text-[10px] font-bold rounded-lg uppercase tracking-wider">
                                    {{ lapse.name }}
                                </span>
                                <span v-else class="px-2.5 py-0.5 bg-[var(--status-danger-soft)] text-[var(--status-danger)] text-[10px] font-bold rounded-lg uppercase tracking-wider">
                                    Sin Lapso Abierto
                                </span>
                                <span
                                    v-if="isManualLocked"
                                    class="px-2.5 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold rounded-lg uppercase tracking-wider"
                                >
                                    <i class="fas fa-lock mr-1"></i> Sesión Finalizada
                                </span>
                                <span
                                    v-else-if="hasSavedRecords"
                                    class="px-2.5 py-0.5 bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold rounded-lg uppercase tracking-wider"
                                >
                                    <i class="fas fa-database mr-1"></i> Guardado en BD
                                </span>
                                <span
                                    v-else
                                    class="px-2.5 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold rounded-lg uppercase tracking-wider"
                                >
                                    <i class="fas fa-exclamation-circle mr-1"></i> Sin registrar en BD
                                </span>
                            </div>
                            <p class="text-muted font-semibold uppercase tracking-wider text-xs">
                                {{ section.grade_level?.name }} — Sección {{ section.name }}
                            </p>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row items-start sm:items-end gap-3 w-full lg:w-auto">
                            <div class="flex flex-col gap-1 w-full sm:w-[190px]">
                                <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Fecha de Asistencia</label>
                                <div class="relative">
                                    <input 
                                        type="date" 
                                        v-model="currentDate" 
                                        :max="today"
                                        @change="updateDate"
                                        class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-bold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all cursor-pointer"
                                    >
                                </div>
                            </div>

                            <Link
                                v-if="lapse"
                                :href="`/attendance/history/${section.id}/${subject.id}/${lapse.id}`"
                                class="w-full sm:w-auto flex items-center justify-center gap-2 px-4 py-2.5 bg-[var(--ui-bg-subtle)] text-main border border-[var(--ui-border)] text-xs font-bold uppercase tracking-wider rounded-xl hover:border-[#003399]/40 transition-all"
                            >
                                <i class="fas fa-history"></i>
                                Historial
                            </Link>

                            <button v-if="!isLocked && $can('attendance.manage')" 
                                @click="finalizeAttendance"
                                class="w-full sm:w-auto flex items-center justify-center gap-2 px-5 py-2.5 bg-[#28A745] text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:opacity-90 transition-all cursor-pointer"
                            >
                                <i class="fas fa-lock-open"></i>
                                Finalizar Pase
                            </button>
                            <div v-else class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                                <div class="flex-1 sm:flex-initial flex items-center justify-center gap-2 px-5 py-2.5 bg-[var(--ui-bg-subtle)] text-muted text-xs font-bold uppercase tracking-wider rounded-xl border border-[var(--ui-border)] cursor-not-allowed">
                                    <i class="fas fa-lock text-[var(--status-warning-text)]"></i>
                                    {{ !lapse ? 'Bloqueado (Sin Lapso)' : 'Sesión Finalizada' }}
                                </div>
                                <button
                                    v-if="isManualLocked && $can('attendance.coordinate')"
                                    type="button"
                                    @click="unlockAttendance"
                                    class="flex items-center justify-center gap-1.5 px-4 py-2.5 bg-amber-500 text-white text-xs font-bold uppercase tracking-wider rounded-xl hover:bg-amber-400 transition-all cursor-pointer"
                                    title="Reabrir pase de asistencia"
                                >
                                    <i class="fas fa-unlock"></i>
                                    Reabrir
                                </button>
                            </div>
                        </div>
                    </div>

                    <div v-if="isManualLocked && lockNotes" class="mt-4 pt-3 border-t border-[var(--ui-border)] flex items-start gap-2.5 text-xs">
                        <i class="fas fa-comment-alt text-amber-500 mt-0.5 shrink-0"></i>
                        <div>
                            <span class="font-black uppercase tracking-wider text-[10px] text-amber-600 block">Criterio Global del Día</span>
                            <p class="font-semibold text-main mt-0.5">{{ lockNotes }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats & Tools -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <!-- Estadísticas -->
                <div class="flex flex-wrap items-center gap-3 w-full sm:w-auto bg-[var(--ui-bg-surface)] p-2.5 px-4 rounded-xl border border-[var(--ui-border)]">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-muted pr-2 border-r border-[var(--ui-border)]">
                        Resumen
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-[var(--status-success-text)] tabular-nums">
                        <div class="w-2 h-2 rounded-full bg-[#28A745]"></div> {{ stats.present }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-[var(--status-danger)] tabular-nums">
                        <div class="w-2 h-2 rounded-full bg-[#DC3545]"></div> {{ stats.absent }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-[var(--status-warning-text)] tabular-nums">
                        <div class="w-2 h-2 rounded-full bg-[#FFC107]"></div> {{ stats.late }}
                    </div>
                    <div class="flex items-center gap-1.5 text-xs font-bold text-inst tabular-nums">
                        <div class="w-2 h-2 rounded-full bg-[#0044CC] dark:bg-[#7BA8FF]"></div> {{ stats.excused }}
                    </div>
                </div>

                <!-- Buscador, Filtro y Acciones -->
                <div class="flex flex-col md:flex-row items-center gap-2.5 w-full md:w-auto">
                    <div class="flex items-center gap-2 w-full md:w-auto">
                        <div class="relative flex-1 md:w-56">
                            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-muted text-sm"></i>
                            <input 
                                v-model="searchQuery" 
                                type="text" 
                                placeholder="Buscar por nombre o cédula..." 
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl pl-9 pr-4 py-2 text-sm text-main placeholder:text-muted focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all"
                            >
                        </div>
                        
                        <div class="relative w-36 shrink-0">
                            <select v-model="sortCol" class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer">
                                <option value="student_name">Por Apellido</option>
                                <option value="cedula">Por Cédula</option>
                            </select>
                            <i class="fas fa-sort absolute right-3 top-1/2 -translate-y-1/2 text-muted text-xs pointer-events-none"></i>
                        </div>
                    </div>
                    
                    <button v-if="!isLocked && $can('attendance.manage')" 
                        @click="markAllPresent"
                        class="shrink-0 w-full md:w-auto md:px-4 py-2 h-10 flex items-center justify-center gap-2 btn-inst rounded-xl text-xs font-bold uppercase tracking-wider cursor-pointer"
                        title="Marcar todos como Presentes"
                    >
                        <i class="fas fa-check-double"></i>
                        <span class="inline">Todos Presentes</span>
                    </button>
                </div>
            </div>

            <!-- Lock Warning -->
            <div v-if="isLocked" class="flex items-center gap-3.5 p-4 bg-[var(--status-warning-soft)] border border-[#FFC107]/30 rounded-2xl">
                <div class="w-8 h-8 kpi-icon-warning rounded-xl flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-shield-halved"></i>
                </div>
                <p class="text-xs font-semibold text-[var(--status-warning-text)] leading-relaxed">
                    Modo Lectura. Esta sesión ya fue finalizada y está protegida.
                </p>
            </div>

            <!-- Attendance List -->
            <div class="card-modern rounded-2xl">
                <div v-if="filteredRows.length === 0" class="p-10 text-center text-muted font-semibold">
                    <i class="fas fa-search text-3xl mb-3 opacity-30"></i>
                    <p>No se encontraron estudiantes.</p>
                </div>

                <div class="divide-y divide-[var(--ui-border-subtle)]">
                    <div 
                        v-for="(row, idx) in filteredRows" 
                        :key="row.enrollment_id"
                        class="p-3.5 sm:p-4 hover:bg-[var(--inst-primary-soft)]/30 transition-colors flex flex-col sm:flex-row sm:items-center justify-between gap-3"
                        :class="[
                            {'opacity-75': isLocked},
                            idx === 0 ? 'rounded-t-2xl' : '',
                            idx === filteredRows.length - 1 ? 'rounded-b-2xl' : ''
                        ]"
                        :style="activeNoteId === row.enrollment_id ? 'position: relative; z-index: 50;' : 'position: relative; z-index: 1;'"
                    >
                        <!-- Info Estudiante -->
                        <div class="flex items-center gap-3.5">
                            <div class="w-8 h-8 rounded-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted flex items-center justify-center font-bold text-[11px] tabular-nums">
                                {{ idx + 1 }}
                            </div>
                            <div>
                                <h3 class="text-sm font-bold text-main">{{ row.student_name }}</h3>
                                <p class="text-xs font-medium text-muted mt-0.5"><i class="fas fa-id-card opacity-60 mr-1"></i> {{ row.cedula || 'Sin Cédula' }}</p>
                            </div>
                        </div>

                        <!-- Botones de Asistencia -->
                        <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto ml-11 sm:ml-0">
                            <!-- Presente -->
                            <button 
                                @click="setStatus(row, 'present')"
                                :disabled="isLocked || !$can('attendance.manage')"
                                class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center text-sm font-extrabold transition-all transform active:scale-95 disabled:active:scale-100 disabled:cursor-not-allowed cursor-pointer"
                                :class="row.status === 'present' ? 'bg-[#28A745] text-white shadow-md scale-105 z-10' : 'bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted hover:text-main'"
                                title="Presente"
                            >
                                P
                            </button>
                            <!-- Ausente -->
                            <button 
                                @click="setStatus(row, 'absent')"
                                :disabled="isLocked || !$can('attendance.manage')"
                                class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center text-sm font-extrabold transition-all transform active:scale-95 disabled:active:scale-100 disabled:cursor-not-allowed cursor-pointer"
                                :class="row.status === 'absent' ? 'bg-[#DC3545] text-white shadow-md scale-105 z-10' : 'bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted hover:text-main'"
                                title="Ausente"
                            >
                                A
                            </button>
                            <!-- Tardanza -->
                            <button 
                                @click="setStatus(row, 'late')"
                                :disabled="isLocked || !$can('attendance.manage')"
                                class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center text-sm font-extrabold transition-all transform active:scale-95 disabled:active:scale-100 disabled:cursor-not-allowed cursor-pointer"
                                :class="row.status === 'late' ? 'bg-[#FFC107] text-[#212529] shadow-md scale-105 z-10' : 'bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted hover:text-main'"
                                title="Tardanza"
                            >
                                T
                            </button>
                            <!-- Justificado -->
                            <button 
                                @click="setStatus(row, 'excused')"
                                :disabled="isLocked || !$can('attendance.manage')"
                                class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center text-sm font-extrabold transition-all transform active:scale-95 disabled:active:scale-100 disabled:cursor-not-allowed cursor-pointer"
                                :class="row.status === 'excused' ? 'bg-[#0044CC] text-white shadow-md scale-105 z-10' : 'bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-muted hover:text-main'"
                                title="Justificado"
                            >
                                J
                            </button>

                            <div class="w-px h-7 bg-[var(--ui-border)] mx-1"></div>

                            <!-- Botón Observaciones -->
                            <div class="relative">
                                <button 
                                    @click.stop="toggleNote(row.enrollment_id)"
                                    class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl flex items-center justify-center text-sm transition-all cursor-pointer"
                                    :class="row.notes ? 'bg-[var(--inst-primary-soft)] text-inst font-bold' : 'text-muted hover:bg-[var(--ui-bg-subtle)] hover:text-main'"
                                    title="Observaciones"
                                >
                                    <i class="fas fa-comment-dots" :class="{'animate-pulse': row.saving}"></i>
                                </button>
                                
                                <!-- Backdrop invisible para cerrar al hacer clic afuera -->
                                <div 
                                    v-if="activeNoteId === row.enrollment_id" 
                                    @click.stop="activeNoteId = null" 
                                    class="fixed inset-0 z-40 cursor-default"
                                ></div>

                                <!-- Caja de Texto Flotante para Notas -->
                                <div 
                                    v-if="activeNoteId === row.enrollment_id"
                                    @click.stop
                                    class="absolute right-0 w-72 bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] p-3.5 rounded-2xl shadow-2xl z-50"
                                    :class="idx >= Math.max(1, filteredRows.length - 2) ? 'bottom-full mb-3' : 'top-full mt-3'"
                                >
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="text-[10px] font-bold uppercase text-muted tracking-wider flex items-center gap-1.5">
                                            <i class="fas fa-comment-alt text-inst"></i> Observación
                                        </span>
                                        <button @click="activeNoteId = null" class="text-muted hover:text-main transition-colors p-1">
                                            <i class="fas fa-times text-xs"></i>
                                        </button>
                                    </div>
                                    <textarea 
                                        v-model="row.notes"
                                        :disabled="isLocked || !$can('attendance.manage')"
                                        class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs text-main focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none resize-none disabled:opacity-60 font-medium transition-all"
                                        rows="3"
                                        placeholder="Escribe el motivo..."
                                    ></textarea>
                                    <div class="mt-2.5 flex items-center justify-between">
                                        <button 
                                            @click="activeNoteId = null"
                                            type="button"
                                            class="px-3 py-1.5 text-muted hover:text-main text-[10px] font-bold uppercase tracking-wider transition-colors"
                                        >
                                            Cerrar
                                        </button>
                                        <button 
                                            v-if="!isLocked"
                                            @click="saveNote(row)" 
                                            class="px-4 py-1.5 btn-inst text-[10px] font-bold uppercase tracking-wider rounded-xl cursor-pointer"
                                        >
                                            Guardar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </AppLayout>
</template>