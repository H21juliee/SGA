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
                    <Link href="/attendance"
                          class="w-9 h-9 rounded-xl bg-[var(--ui-bg-surface)] text-muted hover:text-inst flex items-center justify-center transition-all hover:-translate-x-1 border border-[var(--ui-border)]"
                          title="Volver a Asistencia">
                        <i class="fas fa-arrow-left text-xs"></i>
                    </Link>
                    <nav class="flex items-center gap-3 text-[10px] font-bold uppercase tracking-wider text-muted">
                        <Link href="/attendance" class="hover:text-inst transition-colors">Asistencia</Link>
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

