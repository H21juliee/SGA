<script setup>
import { computed, ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'

const props = defineProps({
    section: Object,
    subject: Object,
    lapse: Object,
    allLapses: Array,
    dates: Array,
    enrollments: Array,
    isSchoolYearEditable: { type: Boolean, default: true },
})

const selectedLapseId = ref(props.lapse.id)

function changeLapse() {
    router.get(`/attendance/history/${props.section.id}/${props.subject.id}/${selectedLapseId.value}`)
}

const getStatusColor = (status) => {
    switch (status) {
        case 'present': return 'bg-emerald-50 text-emerald-600 border border-emerald-100'
        case 'absent': return 'bg-red-50 text-red-600 border border-red-100'
        case 'late': return 'bg-amber-50 text-amber-600 border border-amber-100'
        case 'excused': return 'bg-blue-50 text-blue-600 border border-blue-100'
        default: return 'bg-slate-50 text-slate-300'
    }
}

const getStatusInitial = (status) => {
    switch (status) {
        case 'present': return 'P'
        case 'absent': return 'A'
        case 'late': return 'T'
        case 'excused': return 'J'
        default: return '-'
    }
}

const matrix = computed(() => {
    return props.enrollments.map(en => {
        const studentData = {}
        en.attendances.forEach(att => {
            // Asegurar que tomamos solo la parte de la fecha YYYY-MM-DD
            const dateStr = att.date.substring(0, 10)
            studentData[dateStr] = {
                status: att.status,
                notes: att.notes
            }
        })
        
        const totalAbsences = en.attendances.filter(a => a.status === 'absent').length
        const totalClasses = props.dates.length
        const attendanceRate = totalClasses > 0 ? Math.round(((totalClasses - totalAbsences) / totalClasses) * 100) : 100

        return {
            id: en.id,
            name: `${en.student.last_name}, ${en.student.first_name}`,
            cedula: en.student.cedula ?? '\u2014',
            attendance: studentData,
            totalAbsences,
            attendanceRate
        }
    })
})

// Search
const search = ref('')

const filteredMatrix = computed(() => {
    const q = search.value.trim().toLowerCase()
    if (!q) return matrix.value
    return matrix.value.filter(row =>
        row.name.toLowerCase().includes(q) ||
        (row.cedula && row.cedula.toLowerCase().includes(q))
    )
})

const formatDate = (dateStr) => {
    // Tomar solo los primeros 10 caracteres (YYYY-MM-DD)
    const pureDate = dateStr.substring(0, 10)
    const [year, month, day] = pureDate.split('-')
    return `${day}/${month}/${year}`
}

// Edición directa desde historial (solo con permiso attendance.unlock)
const statusOptions = [
    { value: 'present', initial: 'P', label: 'Presente', activeClass: 'bg-emerald-500 text-white border-emerald-600 shadow-sm' },
    { value: 'absent', initial: 'A', label: 'Ausente', activeClass: 'bg-red-500 text-white border-red-600 shadow-sm' },
    { value: 'late', initial: 'T', label: 'Tarde', activeClass: 'bg-amber-500 text-white border-amber-600 shadow-sm' },
    { value: 'excused', initial: 'J', label: 'Justificado', activeClass: 'bg-blue-600 text-white border-blue-700 shadow-sm' },
]

const editingCell = ref(null)
const editStatus = ref('present')
const editNotes = ref('')
const isSaving = ref(false)

function openEditModal(row, date) {
    const pureDate = date.substring(0, 10)
    const current = row.attendance[pureDate]
    editingCell.value = {
        enrollmentId: row.id,
        studentName: row.name,
        cedula: row.cedula,
        date: pureDate,
    }
    editStatus.value = current?.status || 'present'
    editNotes.value = current?.notes || ''
}

function closeEditModal() {
    if (isSaving.value) return
    editingCell.value = null
    editNotes.value = ''
}

function saveAdjustment() {
    if (!editingCell.value || isSaving.value) return
    isSaving.value = true

    router.patch('/attendance/history-adjust', {
        enrollment_id: editingCell.value.enrollmentId,
        subject_id: props.subject.id,
        lapse_id: props.lapse.id,
        date: editingCell.value.date,
        status: editStatus.value,
        notes: editNotes.value.trim() || null,
    }, {
        preserveScroll: true,
        onSuccess: () => {
            editingCell.value = null
            editNotes.value = ''
        },
        onFinish: () => {
            isSaving.value = false
        },
    })
}
</script>

<template>
    <AppLayout
        title="Matriz de Asistencia"
        :subtitle="`${subject.name} · ${section.grade_level?.name} · Sección ${section.name}`"
    >
        <div class="space-y-6 max-w-7xl mx-auto">
            <!-- Header & Breadcrumbs -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <Link :href="($can('attendance.coordinate') && !$can('attendance.view')) ? '/attendance/coordination' : '/attendance'"
                          class="w-9 h-9 rounded-xl bg-[var(--ui-bg-surface)] text-muted hover:text-inst flex items-center justify-center transition-all hover:-translate-x-1 border border-[var(--ui-border)]"
                          title="Volver a Asistencia">
                        <i class="fas fa-arrow-left text-xs"></i>
                    </Link>
                    <nav class="flex items-center gap-3 text-[10px] font-bold uppercase tracking-wider text-muted">
                        <Link :href="($can('attendance.coordinate') && !$can('attendance.view')) ? '/attendance/coordination' : '/attendance'" class="hover:text-inst transition-colors">Asistencia</Link>
                        <i class="fas fa-chevron-right text-[8px]"></i>
                        <span class="text-main">Historial de Matriz</span>
                    </nav>
                </div>

                <div class="flex flex-col sm:flex-row items-end gap-3">
                        <div class="flex flex-col gap-1 w-full sm:w-64">
                            <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Buscar Estudiante</label>
                            <div class="relative">
                                <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-xs pointer-events-none"></i>
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Nombre o cédula..."
                                    class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl pl-9 pr-4 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all placeholder:text-muted"
                                />
                                <button v-if="search" @click="search = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-muted hover:text-main transition-colors">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            </div>
                        </div>
                        <div class="flex flex-col gap-1 min-w-[190px]">
                            <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Filtrar por Lapso</label>
                        <div class="relative">
                            <select 
                                v-model="selectedLapseId" 
                                @change="changeLapse"
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option v-for="l in allLapses" :key="l.id" :value="l.id">{{ l.name }}</option>
                            </select>
                            <i class="fas fa-filter absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                        </div><!-- end lapse selector -->
                    </div><!-- end flex row -->
            </div>

            <!-- Historical Period Notice -->
            <div v-if="!isSchoolYearEditable" class="flex items-center gap-3 p-3.5 rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 text-xs font-semibold text-[var(--status-warning-text)]">
                <i class="fas fa-lock"></i>
                <span>Este período escolar está cerrado o es histórico. El historial se muestra en modo de solo lectura.</span>
            </div>

            <!-- Matrix Table -->
            <div class="card-modern rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="bg-[var(--ui-bg-subtle)] border-b border-[var(--ui-border)]">
                                <th class="px-5 py-3.5 text-xs font-bold text-muted uppercase tracking-wider sticky left-0 bg-[var(--ui-bg-subtle)] z-20 min-w-[220px]">Estudiante</th>
                                <th v-for="date in dates" :key="date" class="px-2 py-3.5 text-center text-[10px] font-bold text-muted uppercase min-w-[70px] leading-tight border-l border-[var(--ui-border-subtle)]">
                                    {{ formatDate(date).split('/').slice(0,2).join('/') }}<br/>
                                    <span class="text-[9px] opacity-60 font-semibold">{{ formatDate(date).split('/')[2] }}</span>
                                </th>
                                <th class="px-5 py-3.5 text-center text-xs font-bold text-muted uppercase tracking-wider bg-[var(--ui-bg-subtle)] border-l border-[var(--ui-border)]">Faltas</th>
                                <th class="px-5 py-3.5 text-center text-xs font-bold text-muted uppercase tracking-wider bg-[var(--ui-bg-subtle)] border-l border-[var(--ui-border)]">% Asist.</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--ui-border-subtle)]">
                            <tr v-for="row in filteredMatrix" :key="row.id" class="group hover:bg-[var(--inst-primary-soft)]/30 transition-colors">
                                <td class="px-5 py-3.5 sticky left-0 bg-[var(--ui-bg-surface)] z-10 border-r border-[var(--ui-border)] transition-colors">
                                    <p class="font-bold text-main leading-tight">{{ row.name }}</p>
                                    <p class="text-[11px] font-medium text-muted mt-0.5">{{ row.cedula }}</p>
                                </td>
                                <td v-for="date in dates" :key="date" class="px-1 py-2.5 text-center border-l border-[var(--ui-border-subtle)]">
                                    <button
                                        v-if="$can('attendance.unlock') && isSchoolYearEditable"
                                        type="button"
                                        @click="openEditModal(row, date)"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-[11px] font-extrabold relative transition-all cursor-pointer hover:scale-110 hover:ring-2 hover:ring-[#003399]/40 dark:hover:ring-[#7BA8FF]/50"
                                        :class="row.attendance[date.substring(0, 10)] ? getStatusColor(row.attendance[date.substring(0, 10)].status) : 'bg-slate-50 dark:bg-slate-800/40 text-muted border border-dashed border-[var(--ui-border)]'"
                                        :title="row.attendance[date.substring(0, 10)]?.notes ? `${row.attendance[date.substring(0, 10)].notes} (Clic para editar)` : 'Clic para ajustar asistencia'"
                                    >
                                        {{ row.attendance[date.substring(0, 10)] ? getStatusInitial(row.attendance[date.substring(0, 10)].status) : '-' }}

                                        <!-- Note Indicator -->
                                        <span
                                            v-if="row.attendance[date.substring(0, 10)]?.notes"
                                            class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-[#0044CC] rounded-full border-2 border-[var(--ui-bg-surface)]"
                                        ></span>
                                    </button>
                                    <template v-else>
                                        <div 
                                            v-if="row.attendance[date.substring(0, 10)]"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-xl text-[11px] font-extrabold relative transition-all"
                                            :class="getStatusColor(row.attendance[date.substring(0, 10)].status)"
                                            :title="row.attendance[date.substring(0, 10)].notes || ''"
                                        >
                                            {{ getStatusInitial(row.attendance[date.substring(0, 10)].status) }}
                                            
                                            <!-- Note Indicator -->
                                            <div 
                                                v-if="row.attendance[date.substring(0, 10)].notes" 
                                                class="absolute -top-1 -right-1 w-2.5 h-2.5 bg-[#0044CC] rounded-full border-2 border-[var(--ui-bg-surface)]"
                                            ></div>
                                        </div>
                                        <div v-else class="text-muted opacity-30 font-bold">-</div>
                                    </template>
                                </td>
                                <td class="px-5 py-3.5 text-center font-extrabold tabular-nums border-l border-[var(--ui-border)]" :class="row.totalAbsences > 3 ? 'text-[var(--status-danger)]' : 'text-muted'">
                                    {{ row.totalAbsences }}
                                </td>
                                <td class="px-5 py-3.5 text-center border-l border-[var(--ui-border)]">
                                    <div class="flex flex-col items-center gap-1">
                                        <span 
                                            class="px-2 py-0.5 rounded-lg text-[10px] font-bold uppercase tracking-wider tabular-nums"
                                            :class="row.attendanceRate < 75 ? 'bg-[var(--status-danger-soft)] text-[var(--status-danger)]' : 'bg-[var(--status-success-soft)] text-[var(--status-success-text)]'"
                                        >
                                            {{ row.attendanceRate }}%
                                        </span>
                                        <div class="w-12 h-1 bg-[var(--ui-border)] rounded-full overflow-hidden">
                                            <div 
                                                class="h-full transition-all duration-500" 
                                                :class="row.attendanceRate < 75 ? 'bg-[#DC3545]' : 'bg-[#28A745]'"
                                                :style="{ width: `${row.attendanceRate}%` }"
                                            ></div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <!-- Empty search state -->
                <div v-if="dates.length > 0 && filteredMatrix.length === 0" class="p-10 text-center">
                    <div class="w-12 h-12 bg-[var(--ui-bg-subtle)] rounded-full flex items-center justify-center mx-auto mb-3 text-muted">
                        <i class="fas fa-search text-lg"></i>
                    </div>
                    <p class="text-muted font-semibold text-sm">Sin resultados para <span class="text-main">"{{ search }}"</span></p>
                    <button @click="search = ''" class="mt-2 text-xs font-bold text-inst hover:underline uppercase tracking-wider">Limpiar búsqueda</button>
                </div>

                <!-- Empty State -->
                <div v-if="enrollments.length === 0" class="p-16 text-center">
                    <div class="w-14 h-14 bg-[var(--ui-bg-subtle)] rounded-full flex items-center justify-center mx-auto mb-3 text-muted">
                        <i class="fas fa-folder-open text-xl"></i>
                    </div>
                    <h3 class="text-base font-bold text-main">Sin estudiantes inscritos</h3>
                    <p class="text-muted text-xs mt-1">No hay estudiantes inscritos en esta sección para este lapso.</p>
                </div>
            </div>

            <!-- Legend Section -->
            <div class="flex flex-wrap items-center justify-center gap-6 p-4 card-modern rounded-2xl">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-[var(--status-success-soft)] text-[var(--status-success-text)] flex items-center justify-center text-[10px] font-bold">P</div>
                    <span class="text-[10px] font-bold text-muted uppercase tracking-wider">Presente</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-[var(--status-danger-soft)] text-[var(--status-danger)] flex items-center justify-center text-[10px] font-bold">A</div>
                    <span class="text-[10px] font-bold text-muted uppercase tracking-wider">Ausente</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-[var(--status-warning-soft)] text-[var(--status-warning-text)] flex items-center justify-center text-[10px] font-bold">T</div>
                    <span class="text-[10px] font-bold text-muted uppercase tracking-wider">Tarde</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-[var(--inst-primary-soft)] text-inst flex items-center justify-center text-[10px] font-bold">J</div>
                    <span class="text-[10px] font-bold text-muted uppercase tracking-wider">Justificado</span>
                </div>
                <div v-if="$can('attendance.unlock') && isSchoolYearEditable" class="flex items-center gap-2 text-[10px] font-bold text-inst uppercase tracking-wider border-l border-[var(--ui-border)] pl-5">
                    <i class="fas fa-pen-to-square"></i>
                    <span>Haz clic en una celda para ajustar</span>
                </div>
            </div>
        </div>

        <!-- Modal de Ajuste de Asistencia -->
        <div
            v-if="editingCell"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs"
            @click.self="closeEditModal"
        >
            <div class="w-full max-w-md bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-[var(--ui-border)] flex items-center justify-between bg-[var(--ui-bg-subtle)]">
                    <div>
                        <h3 class="text-sm font-extrabold text-main">Ajustar Asistencia</h3>
                        <p class="text-[11px] font-semibold text-muted mt-0.5">{{ formatDate(editingCell.date) }} · {{ subject.name }}</p>
                    </div>
                    <button
                        type="button"
                        @click="closeEditModal"
                        :disabled="isSaving"
                        class="w-8 h-8 rounded-lg text-muted hover:text-main hover:bg-[var(--ui-bg-surface)] flex items-center justify-center transition-colors"
                    >
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                <div class="p-5 space-y-4">
                    <div class="p-3 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border-subtle)]">
                        <p class="text-xs font-extrabold text-main">{{ editingCell.studentName }}</p>
                        <p class="text-[11px] font-medium text-muted mt-0.5">{{ editingCell.cedula }}</p>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-muted uppercase tracking-wider mb-2">Estado</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                v-for="opt in statusOptions"
                                :key="opt.value"
                                type="button"
                                @click="editStatus = opt.value"
                                class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl border text-xs font-bold transition-all cursor-pointer"
                                :class="editStatus === opt.value
                                    ? opt.activeClass
                                    : 'bg-[var(--ui-bg-surface)] text-main border-[var(--ui-border)] hover:bg-[var(--ui-bg-subtle)]'"
                            >
                                <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[10px] font-extrabold bg-black/10">
                                    {{ opt.initial }}
                                </span>
                                <span>{{ opt.label }}</span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold text-muted uppercase tracking-wider mb-1.5">Observación (Opcional)</label>
                        <textarea
                            v-model="editNotes"
                            rows="2"
                            maxlength="255"
                            placeholder="Motivo del ajuste o nota..."
                            class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-medium focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all resize-none placeholder:text-muted"
                        ></textarea>
                    </div>
                </div>

                <div class="px-5 py-3.5 border-t border-[var(--ui-border)] bg-[var(--ui-bg-subtle)] flex items-center justify-end gap-2">
                    <button
                        type="button"
                        @click="closeEditModal"
                        :disabled="isSaving"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-muted hover:text-main hover:bg-[var(--ui-bg-surface)] transition-colors"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        @click="saveAdjustment"
                        :disabled="isSaving"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-[#003399] hover:bg-[#002266] text-white transition-all flex items-center gap-2 disabled:opacity-60 cursor-pointer"
                    >
                        <i v-if="isSaving" class="fas fa-spinner fa-spin"></i>
                        <span>{{ isSaving ? 'Guardando...' : 'Guardar Ajuste' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>


<style scoped>
.sticky {
    position: sticky;
    left: 0;
}
</style>

