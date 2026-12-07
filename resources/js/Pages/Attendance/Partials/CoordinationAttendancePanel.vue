<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'

const props = defineProps({
    coordinationData: { type: Object, required: true },
    activeYear: { type: Object, default: null },
    schoolYears: { type: Array, default: () => [] },
})

const mode = ref(props.coordinationData?.mode || 'daily')
const selectedYearId = ref(props.activeYear?.id || '')
const selectedDate = ref(props.coordinationData?.filters?.date || '')
const selectedLapseId = ref(props.coordinationData?.filters?.lapse_id || '')
const selectedGradeLevelId = ref(props.coordinationData?.filters?.grade_level_id || '')
const selectedSectionId = ref(props.coordinationData?.filters?.section_id || '')
const loadStatusFilter = ref('all')

// Acordeones colapsados por defecto en móvil
const showMobileFilters = ref(false)
const showMobileStats = ref(false)

const mobileFilterPills = computed(() => {
    const pills = []

    const year = (props.schoolYears || []).find((y) => String(y.id) === String(selectedYearId.value))
    if (year) {
        pills.push(year.name)
    }

    if (mode.value === 'daily' && selectedDate.value) {
        const p = selectedDate.value.split('-')
        pills.push(p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : selectedDate.value)
    } else if (mode.value === 'lapse' && selectedLapseId.value) {
        const lapse = (props.coordinationData?.lapses || []).find((l) => String(l.id) === String(selectedLapseId.value))
        if (lapse) pills.push(lapse.name)
    }

    if (selectedGradeLevelId.value) {
        const grade = (props.coordinationData?.gradeLevels || []).find((g) => String(g.id) === String(selectedGradeLevelId.value))
        if (grade) pills.push(grade.name)
    } else {
        pills.push('Todos los Niveles')
    }

    if (selectedGradeLevelId.value) {
        if (selectedSectionId.value) {
            const sec = (availableSections.value || []).find((s) => String(s.id) === String(selectedSectionId.value))
            if (sec) pills.push(`Secc. ${sec.name}`)
        } else {
            pills.push('Todas las Secciones')
        }
    }

    return pills
})

// Estado para acordeones lazy-load en modo Lapso
const openSubjects = ref({})
const loadingSubjects = ref({})
const subjectDetails = ref({})
const subjectErrors = ref({})
const onlyNoveltiesBySubject = ref({})

watch(() => props.coordinationData, (data) => {
    if (!data) return
    mode.value = data.mode || 'daily'
    const f = data.filters || {}
    if (f.date !== undefined) selectedDate.value = f.date || ''
    if (f.lapse_id !== undefined) selectedLapseId.value = f.lapse_id || ''
    if (f.grade_level_id !== undefined) selectedGradeLevelId.value = f.grade_level_id || ''
    if (f.section_id !== undefined) selectedSectionId.value = f.section_id || ''
    // Reiniciar acordeones al cambiar de sección/lapso/año
    openSubjects.value = {}
    subjectDetails.value = {}
    subjectErrors.value = {}
}, { deep: true })

function applyFilters(resetSection = false) {
    if (resetSection) {
        selectedSectionId.value = ''
    }
    const params = {
        mode: mode.value,
        school_year_id: selectedYearId.value || undefined,
        grade_level_id: selectedGradeLevelId.value || undefined,
        section_id: selectedSectionId.value || undefined,
    }
    if (mode.value === 'lapse') {
        params.lapse_id = selectedLapseId.value || undefined
    } else {
        params.date = selectedDate.value || undefined
    }

    router.get('/attendance/coordination', params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

function switchMode(nextMode) {
    if (mode.value === nextMode) return
    mode.value = nextMode
    applyFilters(false)
}

function detailKey(sub) {
    return `${sub.section_id}-${sub.subject_id}-${sub.lapse_id}`
}

async function toggleSubjectAccordion(sub) {
    const key = detailKey(sub)
    const nextOpen = !openSubjects.value[key]
    openSubjects.value[key] = nextOpen

    if (!nextOpen || subjectDetails.value[key] || loadingSubjects.value[key]) {
        return
    }

    loadingSubjects.value[key] = true
    subjectErrors.value[key] = ''

    try {
        const { data } = await axios.get('/attendance/coordination/subject-detail', {
            params: {
                section_id: sub.section_id,
                subject_id: sub.subject_id,
                lapse_id: sub.lapse_id,
            },
        })
        subjectDetails.value[key] = data
    } catch {
        subjectErrors.value[key] = 'No se pudo cargar el detalle de asistencias de esta materia.'
    } finally {
        loadingSubjects.value[key] = false
    }
}

function filteredStudentsFor(sub) {
    const key = detailKey(sub)
    const detail = subjectDetails.value[key]
    if (!detail?.students) return []
    if (!onlyNoveltiesBySubject.value[key]) return detail.students
    return detail.students.filter(s => (s.absent + s.late + s.excused) > 0)
}

const availableSections = computed(() => {
    if (!selectedGradeLevelId.value) return []
    const all = props.coordinationData?.allSections || []
    return all.filter(sec => String(sec.grade_level_id ?? sec.grade_level?.id) === String(selectedGradeLevelId.value))
})

const filteredLoadSummary = computed(() => {
    const list = props.coordinationData?.loadSummary || []
    if (loadStatusFilter.value === 'loaded') return list.filter(item => item.loaded)
    if (loadStatusFilter.value === 'pending') return list.filter(item => !item.loaded)
    return list
})

function statusBadgeClass(status) {
    if (status === 'absent') return 'bg-rose-50 text-rose-700 border-rose-200'
    if (status === 'late') return 'bg-amber-50 text-amber-700 border-amber-200'
    return 'bg-sky-50 text-sky-700 border-sky-200'
}

function shortStatusCode(status) {
    if (status === 'present') return 'P'
    if (status === 'absent') return 'A'
    if (status === 'late') return 'T'
    if (status === 'excused') return 'J'
    return '—'
}

function shortStatusClass(status) {
    if (status === 'present') return 'bg-emerald-50 text-emerald-700 border-emerald-200'
    if (status === 'absent') return 'bg-rose-50 text-rose-700 border-rose-200 font-black'
    if (status === 'late') return 'bg-amber-50 text-amber-700 border-amber-200 font-black'
    if (status === 'excused') return 'bg-sky-50 text-sky-700 border-sky-200 font-black'
    return 'bg-slate-50 text-slate-400 border-slate-200'
}

function formatShortDate(dateStr) {
    if (!dateStr) return ''
    const parts = String(dateStr).split('-')
    if (parts.length !== 3) return dateStr
    return `${parts[2]}/${parts[1]}`
}

function unlockDailySession(item) {
    Swal.fire({
        title: '¿Reabrir Pase de Asistencia?',
        text: `Se habilitará nuevamente la edición de ${item.subject_name} (${item.grade_level} · ${item.section_name}) para el ${selectedDate.value}.`,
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
                    subject_id: item.subject_id,
                    section_id: item.section_id,
                    date: selectedDate.value,
                },
                preserveScroll: true,
            })
        }
    })
}
</script>

<template>
    <div class="space-y-5">
        <!-- Switch de Modo: Por Fecha vs Consolidado por Lapso -->
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex p-1 rounded-2xl bg-slate-100 border border-slate-200">
                <button
                    type="button"
                    @click="switchMode('daily')"
                    :class="mode === 'daily' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800'"
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer"
                >
                    <i class="fas fa-calendar-day mr-1.5"></i> Por Fecha (Diario)
                </button>
                <button
                    type="button"
                    @click="switchMode('lapse')"
                    :class="mode === 'lapse' ? 'bg-primary-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800'"
                    class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer"
                >
                    <i class="fas fa-layer-group mr-1.5"></i> Consolidado por Lapso
                </button>
            </div>
        </div>

        <!-- Filtros simples: acordeón en móvil, siempre visible en escritorio -->
        <div class="card-modern rounded-2xl p-3.5 sm:p-4">
            <button
                type="button"
                @click="showMobileFilters = !showMobileFilters"
                class="md:hidden w-full flex items-start justify-between gap-2 text-left cursor-pointer"
            >
                <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-xs font-black uppercase tracking-wider text-slate-700 mr-1">
                        <i class="fas fa-sliders-h text-xs text-primary-600 shrink-0"></i>
                        Filtros
                    </span>
                    <span
                        v-for="(pill, idx) in mobileFilterPills"
                        :key="idx"
                        class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-200 text-[10px] font-black"
                    >
                        {{ pill }}
                    </span>
                </div>
                <i
                    class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-300 shrink-0 mt-1"
                    :class="{ 'rotate-180': showMobileFilters }"
                ></i>
            </button>

            <div
                class="grid transition-all duration-300 ease-in-out md:grid-rows-[1fr] md:opacity-100"
                :class="showMobileFilters ? 'grid-rows-[1fr] opacity-100 mt-3 md:mt-0' : 'grid-rows-[0fr] opacity-0 mt-0'"
            >
                <div class="overflow-hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-1 md:pt-0">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider ml-1">Año Escolar</label>
                            <select
                                v-model="selectedYearId"
                                @change="applyFilters(true)"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 outline-none cursor-pointer"
                            >
                                <option v-for="year in schoolYears" :key="year.id" :value="year.id">
                                    {{ year.name }} {{ year.is_active ? '— (Actual)' : '' }}
                                </option>
                            </select>
                        </div>

                        <div v-if="mode === 'daily'" class="space-y-1">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider ml-1">Fecha de Carga</label>
                            <input
                                v-model="selectedDate"
                                @change="applyFilters(false)"
                                type="date"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 outline-none cursor-pointer"
                            />
                        </div>

                        <div v-else class="space-y-1">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider ml-1">Lapso Académico</label>
                            <select
                                v-model="selectedLapseId"
                                @change="applyFilters(false)"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 outline-none cursor-pointer"
                            >
                                <option v-for="l in coordinationData.lapses" :key="l.id" :value="String(l.id)">
                                    {{ l.name }} {{ l.status === 'open' ? '— (Abierto)' : '' }}
                                </option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider ml-1">Año / Nivel</label>
                            <select
                                v-model="selectedGradeLevelId"
                                @change="applyFilters(true)"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 outline-none cursor-pointer"
                            >
                                <option value="">Todos los Niveles</option>
                                <option v-for="g in coordinationData.gradeLevels" :key="g.id" :value="String(g.id)">
                                    {{ g.name }}
                                </option>
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-slate-400 uppercase tracking-wider ml-1">Sección</label>
                            <select
                                v-model="selectedSectionId"
                                @change="applyFilters(false)"
                                :disabled="!selectedGradeLevelId"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 outline-none cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                            >
                                <option v-if="!selectedGradeLevelId" value="">Seleccione un año primero</option>
                                <option v-else value="">Todas las Secciones</option>
                                <option v-for="sec in availableSections" :key="sec.id" :value="String(sec.id)">
                                    Sección {{ sec.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================ -->
        <!-- MODO 1: POR FECHA (DIARIO)                                       -->
        <!-- ================================================================ -->
        <template v-if="mode === 'daily'">
            <!-- KPIs diarios: acordeón compacto en móvil, grid completo en escritorio -->
            <div class="md:hidden glass-card rounded-2xl border border-slate-200/80 overflow-hidden">
                <button
                    type="button"
                    @click="showMobileStats = !showMobileStats"
                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left cursor-pointer"
                >
                    <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 mr-0.5">Resumen</span>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-black">
                            Carg: {{ coordinationData.kpis?.loaded_count ?? 0 }}/{{ coordinationData.kpis?.total_loads ?? 0 }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-black">
                            Pend: {{ coordinationData.kpis?.pending_count ?? 0 }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700 text-[10px] font-black">
                            Aus: {{ coordinationData.kpis?.absent_count ?? 0 }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-amber-50/70 text-amber-600 text-[10px] font-black">
                            Tard: {{ coordinationData.kpis?.late_count ?? 0 }}
                        </span>
                        <span class="px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700 text-[10px] font-black">
                            Just: {{ coordinationData.kpis?.excused_count ?? 0 }}
                        </span>
                    </div>
                    <i
                        class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-300 shrink-0"
                        :class="{ 'rotate-180': showMobileStats }"
                    ></i>
                </button>
                <div
                    class="grid transition-all duration-300 ease-in-out"
                    :class="showMobileStats ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                >
                    <div class="overflow-hidden">
                        <div class="grid grid-cols-2 gap-2.5 px-3.5 pb-3.5 pt-2 border-t border-slate-100">
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-emerald-600">Cargadas</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">
                                    {{ coordinationData.kpis?.loaded_count ?? 0 }}
                                    <span class="text-xs font-bold text-slate-400">/ {{ coordinationData.kpis?.total_loads ?? 0 }}</span>
                                </p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-amber-600">Pendientes</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.pending_count ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-rose-600">Ausentes</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.absent_count ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-amber-500">Tardanzas</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.late_count ?? 0 }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70 col-span-2">
                                <p class="text-[9px] font-black uppercase tracking-wider text-sky-600">Justificados</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.excused_count ?? 0 }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hidden md:grid md:grid-cols-5 gap-3">
                <div class="glass-card rounded-2xl p-3 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Cargadas</p>
                    <p class="text-xl font-black text-slate-800 mt-0.5">
                        {{ coordinationData.kpis?.loaded_count ?? 0 }}
                        <span class="text-xs font-bold text-slate-400">/ {{ coordinationData.kpis?.total_loads ?? 0 }}</span>
                    </p>
                </div>
                <div class="glass-card rounded-2xl p-3 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-amber-600">Pendientes</p>
                    <p class="text-xl font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.pending_count ?? 0 }}</p>
                </div>
                <div class="glass-card rounded-2xl p-3 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-rose-600">Ausentes</p>
                    <p class="text-xl font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.absent_count ?? 0 }}</p>
                </div>
                <div class="glass-card rounded-2xl p-3 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-amber-500">Tardanzas</p>
                    <p class="text-xl font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.late_count ?? 0 }}</p>
                </div>
                <div class="glass-card rounded-2xl p-3 border border-slate-200/80 col-span-2 sm:col-span-1">
                    <p class="text-[10px] font-black uppercase tracking-wider text-sky-600">Justificados</p>
                    <p class="text-xl font-black text-slate-800 mt-0.5">{{ coordinationData.kpis?.excused_count ?? 0 }}</p>
                </div>
            </div>

            <!-- Control de Carga por Fecha -->
            <div class="glass-card rounded-3xl p-4 sm:p-5 border border-slate-200/80 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                            <i class="fas fa-clipboard-check text-primary-600"></i>
                            Control de Carga — {{ selectedDate }}
                        </h3>
                        <p class="text-xs text-slate-400 font-bold">Estado de registro por sección, materia y docente</p>
                    </div>

                    <div class="flex gap-1.5">
                        <button
                            v-for="tab in [
                                { id: 'all', label: 'Todas' },
                                { id: 'loaded', label: 'Cargadas' },
                                { id: 'pending', label: 'Pendientes' },
                            ]"
                            :key="tab.id"
                            type="button"
                            @click="loadStatusFilter = tab.id"
                            :class="loadStatusFilter === tab.id ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                            class="px-3 py-1.5 rounded-xl text-[11px] font-black uppercase tracking-wider transition-all cursor-pointer"
                        >
                            {{ tab.label }}
                        </button>
                    </div>
                </div>

                <div v-if="filteredLoadSummary.length === 0" class="py-8 text-center text-xs font-bold text-slate-400">
                    No hay materias para los filtros seleccionados.
                </div>

                <div v-else class="space-y-2">
                    <div
                        v-for="item in filteredLoadSummary"
                        :key="item.id"
                        class="bg-white p-2 sm:p-2 rounded-2xl border-2 border-slate-100 hover:border-slate-300 transition-all flex flex-col md:flex-row md:items-center justify-between gap-3"
                    >
                        <div class="min-w-0 flex-1 flex items-center gap-3">
                            <span
                                class="w-9 h-9 rounded-xl flex items-center justify-center text-xs font-black shrink-0"
                                :class="item.loaded ? 'bg-emerald-50 text-emerald-600 border border-emerald-200' : 'bg-amber-50 text-amber-600 border border-amber-200'"
                            >
                                <i class="fas" :class="item.loaded ? 'fa-check' : 'fa-clock'"></i>
                            </span>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-black text-slate-800 uppercase">{{ item.subject_name }}</span>
                                    <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-[10px] font-black uppercase">
                                        {{ item.grade_level }} · Sec. {{ item.section_name }}
                                    </span>
                                    <span v-if="item.is_locked" class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black uppercase">
                                        <i class="fas fa-lock mr-1"></i> Cerrada
                                    </span>
                                </div>
                                <p class="text-[11px] font-bold text-slate-500 truncate">
                                    Docente: {{ item.teacher_name }}
                                </p>
                                <p
                                    v-if="item.session_note"
                                    class="mt-1.5 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200/80 rounded-lg px-2.5 py-1 inline-flex items-start gap-1.5"
                                >
                                    <i class="fas fa-comment-alt text-amber-500 mt-0.5 shrink-0"></i>
                                    <span><strong>Criterio del día:</strong> {{ item.session_note }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between md:justify-end gap-3 shrink-0">
                            <div v-if="item.loaded" class="flex items-center gap-1.5 text-[11px] font-black">
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700">{{ item.present }} P</span>
                                <span v-if="item.absent > 0" class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700">{{ item.absent }} A</span>
                                <span v-if="item.late > 0" class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700">{{ item.late }} T</span>
                                <span v-if="item.excused > 0" class="px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700">{{ item.excused }} J</span>
                            </div>
                            <span v-else class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-black uppercase">
                                Pendiente
                            </span>

                            <div class="flex items-center gap-1.5 bg-slate-50 p-1 rounded-xl border border-slate-100">
                                <Link
                                    v-if="item.active_lapse_id"
                                    :href="`/attendance/history/${item.section_id}/${item.subject_id}/${item.active_lapse_id}`"
                                    class="w-8 h-8 rounded-lg bg-white text-slate-500 hover:text-primary-600 hover:bg-primary-50 border border-slate-200 flex items-center justify-center transition-all"
                                    title="Ver Historial de la Materia"
                                >
                                    <i class="fas fa-history text-[11px]"></i>
                                </Link>
                                <Link
                                    :href="`/attendance/${item.section_id}?subject_id=${item.subject_id}&date=${selectedDate}`"
                                    class="w-8 h-8 rounded-lg bg-white text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 border border-slate-200 flex items-center justify-center transition-all"
                                    title="Ir a Pase de Lista"
                                >
                                    <i class="fas fa-check-double text-[11px]"></i>
                                </Link>
                                <button
                                    v-if="item.is_locked"
                                    type="button"
                                    @click="unlockDailySession(item)"
                                    class="w-8 h-8 rounded-lg bg-white text-amber-600 hover:bg-amber-50 border border-amber-200 flex items-center justify-center transition-all cursor-pointer"
                                    title="Reabrir Pase de Asistencia"
                                >
                                    <i class="fas fa-unlock text-[11px]"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detallado de Inasistencias del Día -->
            <div class="glass-card rounded-3xl p-4 sm:p-5 border border-slate-200/80 space-y-4">
                <div>
                    <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                        <i class="fas fa-user-times text-rose-500"></i>
                        Detallado de Inasistencias, Tardanzas y Justificaciones ({{ coordinationData.absencesDetail?.length ?? 0 }})
                    </h3>
                    <p class="text-xs text-slate-400 font-bold">Estudiantes con novedad registrada en {{ selectedDate }}</p>
                </div>

                <div v-if="!coordinationData.absencesDetail || coordinationData.absencesDetail.length === 0" class="py-8 text-center text-xs font-bold text-slate-400">
                    Sin inasistencias ni novedades registradas para la fecha seleccionada.
                </div>

                <div v-else class="space-y-2">
                    <div
                        v-for="row in coordinationData.absencesDetail"
                        :key="row.id"
                        class="bg-white p-2 sm:p-2 rounded-2xl border-2 border-slate-100 hover:border-slate-300 transition-all flex flex-col md:flex-row md:items-center justify-between gap-3"
                    >
                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="px-2 py-0.5 rounded-lg border text-[10px] font-black uppercase"
                                    :class="statusBadgeClass(row.status)"
                                >
                                    {{ row.status_label }}
                                </span>
                                <span class="text-xs font-black text-slate-800 uppercase">{{ row.student_name }}</span>
                                <span v-if="row.student_cedula" class="text-[11px] font-bold text-slate-400">{{ row.student_cedula }}</span>
                            </div>
                            <p class="text-[11px] font-bold text-slate-500">
                                {{ row.grade_level_name }} · Sec. {{ row.section_name }} · <span class="text-primary-600">{{ row.subject_name }}</span>
                                <span v-if="row.notes" class="italic text-slate-400"> — "{{ row.notes }}"</span>
                            </p>
                        </div>

                        <div class="flex items-center justify-between md:justify-end gap-2.5 shrink-0">
                            <span
                                v-if="row.lapse_absences_count > 0"
                                class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[10px] font-black uppercase"
                            >
                                {{ row.lapse_absences_count }} falta(s) en lapso
                            </span>
                            <Link
                                v-if="row.student_id"
                                :href="`/admin/students/${row.student_id}`"
                                class="w-8 h-8 rounded-lg bg-white text-slate-500 hover:text-primary-600 hover:bg-primary-50 border border-slate-200 flex items-center justify-center transition-all"
                                title="Ver Expediente del Estudiante"
                            >
                                <i class="fas fa-folder-open text-[11px]"></i>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- ================================================================ -->
        <!-- MODO 2: CONSOLIDADO POR LAPSO (ACORDEONES LAZY-LOAD)             -->
        <!-- ================================================================ -->
        <template v-else>
            <div v-if="!coordinationData.subjects || coordinationData.subjects.length === 0" class="glass-card rounded-3xl p-12 text-center space-y-2">
                <i class="fas fa-book-open text-3xl text-slate-300"></i>
                <p class="text-sm font-black text-slate-600">No hay materias asignadas para el filtro seleccionado.</p>
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="sub in coordinationData.subjects"
                    :key="detailKey(sub)"
                    class="border-2 border-slate-200/80 rounded-3xl overflow-hidden bg-white shadow-sm transition-all"
                >
                    <!-- Header del Acordeón -->
                    <button
                        type="button"
                        @click="toggleSubjectAccordion(sub)"
                        class="w-full text-left bg-slate-50/80 hover:bg-slate-100/80 px-4 sm:px-6 py-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3 transition-colors select-none cursor-pointer"
                        :class="{ 'border-b border-slate-200/80': openSubjects[detailKey(sub)] }"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 transition-colors"
                                :class="openSubjects[detailKey(sub)] ? 'bg-primary-600 text-white' : 'bg-slate-200 text-slate-600'"
                            >
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h4 class="text-sm font-black text-slate-800 uppercase">{{ sub.subject_name }}</h4>
                                    <span class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 text-[10px] font-black uppercase">
                                        {{ sub.dates_count }} {{ sub.dates_count === 1 ? 'clase' : 'clases' }} cargadas
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 font-bold truncate">
                                    {{ sub.grade_level }} · Sec. {{ sub.section_name }} · Docente: {{ sub.teacher_name }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between md:justify-end gap-3 shrink-0">
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-black">
                                <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700">{{ sub.present }} P</span>
                                <span class="px-2 py-0.5 rounded-lg bg-rose-50 text-rose-700">{{ sub.absent }} A</span>
                                <span class="px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700">{{ sub.late }} T</span>
                                <span class="px-2 py-0.5 rounded-lg bg-sky-50 text-sky-700">{{ sub.excused }} J</span>
                            </div>
                            <div
                                class="w-8 h-8 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 transition-transform duration-200"
                                :class="{ 'rotate-180': openSubjects[detailKey(sub)] }"
                            >
                                <i class="fas fa-chevron-down text-xs"></i>
                            </div>
                        </div>
                    </button>

                    <!-- Cuerpo del Acordeón con transición suave -->
                    <div
                        class="grid transition-all duration-300 ease-in-out"
                        :class="openSubjects[detailKey(sub)] ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                    >
                        <div class="overflow-hidden">
                            <div class="p-4 sm:p-6 space-y-5">
                                <div v-if="loadingSubjects[detailKey(sub)]" class="py-8 text-center space-y-2">
                                    <i class="fas fa-circle-notch fa-spin text-xl text-primary-600"></i>
                                    <p class="text-xs font-bold text-slate-400">Cargando asistencias del lapso...</p>
                                </div>

                                <p v-else-if="subjectErrors[detailKey(sub)]" class="text-xs font-bold text-rose-600">
                                    {{ subjectErrors[detailKey(sub)] }}
                                </p>

                                <template v-else-if="subjectDetails[detailKey(sub)]">
                                    <div v-if="subjectDetails[detailKey(sub)].dates.length === 0" class="py-6 text-center text-xs font-bold text-slate-400">
                                        No hay pases de asistencia registrados en este lapso para {{ sub.subject_name }}.
                                    </div>

                                    <template v-else>
                                        <!-- Barra de controles de la matriz -->
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                                                <input
                                                    v-model="onlyNoveltiesBySubject[detailKey(sub)]"
                                                    type="checkbox"
                                                    class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                                                />
                                                <span class="text-xs font-black text-slate-600 uppercase">Mostrar solo estudiantes con faltas / tardanzas</span>
                                            </label>

                                            <Link
                                                :href="`/attendance/history/${sub.section_id}/${sub.subject_id}/${sub.lapse_id}`"
                                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-black uppercase tracking-wider transition-all"
                                            >
                                                <i class="fas fa-external-link-alt mr-1"></i> Abrir Historial Completo
                                            </Link>
                                        </div>

                                        <!-- Matriz Estudiantes x Fechas -->
                                        <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                                            <table class="w-full text-xs text-left">
                                                <thead class="bg-slate-50 text-[10px] font-black uppercase text-slate-500 border-b border-slate-200">
                                                    <tr>
                                                        <th class="px-3 py-2.5 sticky left-0 bg-slate-50 z-10 min-w-[200px]">Estudiante</th>
                                                        <th
                                                            v-for="d in subjectDetails[detailKey(sub)].dates"
                                                            :key="d"
                                                            class="px-2 py-2.5 text-center whitespace-nowrap"
                                                            :title="d"
                                                        >
                                                            {{ formatShortDate(d) }}
                                                        </th>
                                                        <th class="px-2 py-2.5 text-center text-rose-600">A</th>
                                                        <th class="px-2 py-2.5 text-center text-amber-600">T</th>
                                                        <th class="px-2 py-2.5 text-center text-sky-600">J</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    <tr v-for="st in filteredStudentsFor(sub)" :key="st.enrollment_id" class="hover:bg-slate-50/70">
                                                        <td class="px-3 py-2 font-bold text-slate-800 uppercase sticky left-0 bg-white z-10 whitespace-nowrap">
                                                            {{ st.full_name }}
                                                        </td>
                                                        <td
                                                            v-for="d in subjectDetails[detailKey(sub)].dates"
                                                            :key="d"
                                                            class="px-1.5 py-2 text-center"
                                                        >
                                                            <span
                                                                class="inline-flex items-center justify-center w-6 h-6 rounded-lg border text-[10px] font-bold"
                                                                :class="shortStatusClass(st.statuses[d]?.status)"
                                                                :title="st.statuses[d]?.notes || ''"
                                                            >
                                                                {{ shortStatusCode(st.statuses[d]?.status) }}
                                                            </span>
                                                        </td>
                                                        <td class="px-2 py-2 text-center font-black text-rose-600">{{ st.absent }}</td>
                                                        <td class="px-2 py-2 text-center font-black text-amber-600">{{ st.late }}</td>
                                                        <td class="px-2 py-2 text-center font-black text-sky-600">{{ st.excused }}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>

                                        <!-- Detallado de Inasistencias, Tardanzas y Justificaciones -->
                                        <div class="space-y-2.5 pt-2">
                                            <h5 class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-2">
                                                <i class="fas fa-list-alt text-rose-500"></i>
                                                Detallado de Inasistencias, Tardanzas y Justificaciones ({{ subjectDetails[detailKey(sub)].novelties.length }})
                                            </h5>

                                            <div v-if="subjectDetails[detailKey(sub)].novelties.length === 0" class="text-xs font-bold text-slate-400">
                                                Sin faltas, tardanzas ni justificaciones registradas en este lapso.
                                            </div>

                                            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                                <div
                                                    v-for="nov in subjectDetails[detailKey(sub)].novelties"
                                                    :key="nov.id"
                                                    class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2"
                                                >
                                                    <div class="min-w-0">
                                                        <div class="flex flex-wrap items-center gap-1.5">
                                                            <span class="px-1.5 py-0.5 rounded border text-[10px] font-black uppercase" :class="statusBadgeClass(nov.status)">
                                                                {{ nov.status_label }}
                                                            </span>
                                                            <span class="text-[11px] font-black text-slate-500">{{ nov.date }}</span>
                                                            <span class="text-xs font-black text-slate-800 uppercase truncate">{{ nov.student_name }}</span>
                                                        </div>
                                                        <p v-if="nov.notes" class="text-[11px] font-bold text-slate-500 italic mt-0.5">
                                                            "{{ nov.notes }}"
                                                        </p>
                                                    </div>
                                                    <Link
                                                        v-if="nov.student_id"
                                                        :href="`/admin/students/${nov.student_id}`"
                                                        class="w-7 h-7 rounded-lg bg-white text-slate-500 hover:text-primary-600 border border-slate-200 flex items-center justify-center shrink-0"
                                                        title="Ver Expediente"
                                                    >
                                                        <i class="fas fa-folder-open text-[10px]"></i>
                                                    </Link>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</template>
