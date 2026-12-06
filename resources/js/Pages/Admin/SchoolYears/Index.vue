<script setup>
import { ref } from 'vue'
import { Link, router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import Modal from '@/Components/UI/Modal.vue'
import Swal from 'sweetalert2'

const props = defineProps({
    years: Array,
    studyPlans: { type: Array, default: () => [] },
})

const showModal = ref(false)
const showPromoteModal = ref(false)
const showMissingModal = ref(false)
const editingYear = ref(null)
const promoteYear = ref(null)
const missingSummaryYear = ref(null)

function openMissingModal(year) {
    missingSummaryYear.value = year
    showMissingModal.value = true
}

function hasOpenLapses(year) {
    return (year?.lapses || []).some(l => l.is_open)
}

function canPromote(year) {
    if (!year) return false
    return !hasOpenLapses(year) && Boolean(year.grade_summary?.is_complete)
}

const defaultPlanId = () => props.studyPlans.find(p => p.is_active)?.id || props.studyPlans[0]?.id || ''

const form = useForm({
    name: '',
    start_date: '',
    end_date: '',
    study_plan_id: defaultPlanId(),
})

const promoteForm = useForm({
    next_school_year_id: '',
})

function resetYearForm() {
    form.name = ''
    form.start_date = ''
    form.end_date = ''
    form.study_plan_id = defaultPlanId()
    form.clearErrors()
}

function openCreateModal() {
    editingYear.value = null
    resetYearForm()
    showModal.value = true
}

function openPromoteModal(year) {
    promoteYear.value = year
    promoteForm.reset()
    promoteForm.next_school_year_id = ''
    promoteForm.clearErrors()
    showPromoteModal.value = true
}

function formatDate(dateStr) {
    if (!dateStr) return '—'
    const dateOnly = dateStr.split('T')[0]
    const parts = dateOnly.split('-')
    if (parts.length === 3) {
        return `${parts[2]}/${parts[1]}/${parts[0]}`
    }
    return dateStr
}

function openEditModal(year) {
    editingYear.value = year
    resetYearForm()
    
    form.name = year.name
    form.start_date = year.start_date ? year.start_date.split('T')[0] : ''
    form.end_date = year.end_date ? year.end_date.split('T')[0] : ''
    form.study_plan_id = year.study_plan_id || defaultPlanId()
    
    showModal.value = true
}

function submit() {
    if (editingYear.value) {
        form.put(`/admin/school-years/${editingYear.value.id}`, {
            onSuccess: () => {
                showModal.value = false
                resetYearForm()
            },
        })
    } else {
        form.post('/admin/school-years', {
            onSuccess: () => {
                showModal.value = false
                resetYearForm()
            },
        })
    }
}

function submitPromote() {
    Swal.fire({
        title: '¿Confirmar Promoción Masiva?',
        text: '¿Está seguro de que desea cerrar este año escolar y realizar la promoción masiva? ESTA ACCIÓN NO SE PUEDE DESHACER.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, Promover',
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-2xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            confirmButton: 'px-6 py-3 bg-amber-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-amber-500/20 hover:bg-amber-400 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-slate-500/20 hover:bg-slate-400 transition-all mx-2'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            promoteForm.post(`/admin/school-years/${promoteYear.value.id}/promote`, {
                onSuccess: () => {
                    showPromoteModal.value = false
                }
            })
        }
    })
}

function toggleActive(year) {
    Swal.fire({
        title: '¿Activar Año Escolar?',
        text: `¿Estás seguro de establecer "${year.name}" como el Año Escolar Activo?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, Activar',
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-2xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            confirmButton: 'px-6 py-3 bg-primary-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-primary-600/20 hover:bg-primary-500 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-slate-500/20 hover:bg-slate-400 transition-all mx-2'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/admin/school-years/${year.id}/toggle`)
        }
    })
}

function toggleLapse(lapse, year) {
    if (year && (!year.is_active || year.is_closed)) {
        Swal.fire({
            title: 'Periodo Cerrado',
            text: 'No se puede modificar ni abrir un lapso de un periodo escolar inactivo o cerrado.',
            icon: 'warning',
            confirmButtonText: 'Entendido',
            buttonsStyling: false,
            customClass: {
                popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
                title: 'text-2xl font-black text-slate-800',
                htmlContainer: 'text-slate-500 font-medium',
                confirmButton: 'px-6 py-3 bg-primary-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-primary-600/20 hover:bg-primary-500 transition-all mx-2'
            }
        });
        return;
    }

    const action = lapse.is_open ? 'cerrar' : 'abrir';
    Swal.fire({
        title: `¿${action === 'abrir' ? 'Abrir' : 'Cerrar'} Lapso?`,
        text: `¿Estás seguro de ${action} el ${lapse.name}?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: `Sí, ${action}`,
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-2xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            confirmButton: 'px-6 py-3 bg-primary-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-primary-600/20 hover:bg-primary-500 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-slate-500/20 hover:bg-slate-400 transition-all mx-2'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            router.post(`/admin/lapses/${lapse.id}/toggle`, {}, { preserveScroll: true })
        }
    })
}
</script>

<template>
    <AppLayout
        title="Períodos Escolares"
        subtitle="Administra los períodos académicos y lapsos escolares"
    >
        <div class="space-y-6 max-w-12xl mx-auto">
            <!-- Action Row -->
            <div v-if="$can('school_years.manage')" class="flex justify-end">
                <button @click="openCreateModal"
                    class="flex items-center justify-center gap-2 px-5 py-2.5 btn-inst text-xs font-bold uppercase tracking-wider rounded-xl w-full sm:w-auto cursor-pointer"
                >
                    <i class="fas fa-plus"></i>
                    Nuevo Período Escolar
                </button>
            </div>

            <!-- Years Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div
                    v-for="(year, index) in years"
                    :key="year.id"
                    class="glass-card rounded-3xl p-8 relative overflow-hidden transition-all duration-300 group hover:-translate-y-2 animate-fade-in-up shadow-xl"
                    :class="year.is_active ? 'ring-4 ring-primary-100' : ''"
                    :style="{ animationDelay: `${(index + 1) * 50}ms` }"
                >
                    <!-- Background Decoration -->
                    <div v-if="year.is_active" class="absolute -top-12 -right-12 w-32 h-32 bg-primary-500/5 blur-3xl rounded-full"></div>
                    
                    <div class="flex justify-between items-start mb-6">
                        <div>
                            <h3 class="text-2xl font-black text-slate-800">{{ year.name }}</h3>
                            <div class="flex items-center gap-2 mt-2">
                                <i class="far fa-calendar-alt text-slate-300 text-xs"></i>
                                <span class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                    {{ formatDate(year.start_date) }} — {{ formatDate(year.end_date) }}
                                </span>
                            </div>
                            <div v-if="year.study_plan" class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-100 text-[10px] font-black uppercase tracking-wider">
                                <i class="fas fa-book-open text-[9px]"></i>
                                Plan {{ year.study_plan.code }} — {{ year.study_plan.name }}
                            </div>
                        </div>
                        <span
                            v-if="year.is_active"
                            class="px-3 py-1 text-[10px] font-black rounded-lg bg-emerald-50 text-emerald-600 border border-emerald-100 uppercase tracking-widest shadow-sm"
                        >
                            ACTIVO
                        </span>
                        <span
                            v-else-if="year.is_closed"
                            class="px-3 py-1 text-[10px] font-black rounded-lg bg-slate-100 text-slate-400 border border-slate-200 uppercase tracking-widest shadow-sm"
                        >
                            CERRADO
                        </span>
                    </div>

                    <!-- Lapses List -->
                    <div v-if="year.lapses?.length > 0" class="mb-6 space-y-3">
                        <div v-for="lapse in year.lapses" :key="lapse.id" class="flex justify-between items-center p-3.5 rounded-2xl bg-slate-50 border border-slate-100 group-hover:bg-white transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-white flex items-center justify-center text-primary-500 shadow-sm">
                                    <i class="fas fa-bookmark text-xs"></i>
                                </div>
                                <div>
                                    <span class="text-xs font-black text-slate-600 uppercase tracking-wider block">{{ lapse.name }}</span>
                                    <span v-if="$can('school_years.toggle_lapse') && year.is_active && !year.is_closed" class="text-[10px] font-semibold text-slate-400">
                                        {{ lapse.is_open ? 'Clic para cerrar carga' : 'Clic para habilitar carga' }}
                                    </span>
                                </div>
                            </div>
                            <button 
                                v-if="$can('school_years.toggle_lapse') && year.is_active && !year.is_closed" 
                                type="button"
                                @click="toggleLapse(lapse, year)"
                                class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl border transition-all cursor-pointer shadow-sm"
                                :class="lapse.is_open 
                                    ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-600 hover:bg-emerald-500/25' 
                                    : 'bg-slate-200/60 dark:bg-slate-700/60 border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-200 hover:border-primary-400'"
                                :title="lapse.is_open ? 'Cerrar lapso' : 'Abrir lapso'"
                            >
                                <span class="text-[10px] font-black uppercase tracking-wider flex items-center gap-1">
                                    <i class="fas" :class="lapse.is_open ? 'fa-lock-open' : 'fa-lock'"></i>
                                    {{ lapse.is_open ? 'Abierto' : 'Cerrado' }}
                                </span>
                                <span
                                    class="w-9 h-5 rounded-full p-0.5 transition-colors flex items-center"
                                    :class="lapse.is_open ? 'bg-emerald-500 justify-end' : 'bg-slate-400 dark:bg-slate-500 justify-start'"
                                >
                                    <span class="w-4 h-4 rounded-full bg-white shadow-sm"></span>
                                </span>
                            </button>
                            <span 
                                v-else
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-[9px] font-black uppercase tracking-widest rounded-xl border select-none opacity-60 cursor-not-allowed"
                                :class="lapse.is_open 
                                    ? 'bg-emerald-50 text-emerald-600 border-emerald-200' 
                                    : 'bg-slate-100 text-slate-400 border-slate-200'"
                                title="Solo se pueden abrir o cerrar lapsos del período escolar activo"
                            >
                                <i class="fas" :class="lapse.is_open ? 'fa-lock-open' : 'fa-lock'"></i>
                                {{ lapse.is_open ? 'Abierto' : 'Cerrado' }}
                            </span>
                        </div>
                    </div>

                    <!-- Grade Completion Summary (Active Year) -->
                    <div v-if="year.is_active && !year.is_closed && year.grade_summary" class="mb-6 p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-black uppercase tracking-wider text-slate-600 text-[10px]">
                                Carga de Notas del Pensum
                            </span>
                            <span
                                class="font-black tabular-nums text-[11px]"
                                :class="year.grade_summary.is_complete ? 'text-emerald-600' : 'text-amber-600'"
                            >
                                {{ year.grade_summary.loaded }} / {{ year.grade_summary.expected }} ({{ year.grade_summary.percentage }}%)
                            </span>
                        </div>
                        <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                            <div
                                class="h-full rounded-full transition-all duration-500"
                                :class="year.grade_summary.is_complete ? 'bg-emerald-500' : 'bg-amber-500'"
                                :style="{ width: `${Math.min(year.grade_summary.percentage, 100)}%` }"
                            ></div>
                        </div>
                        <div v-if="!year.grade_summary.is_complete" class="flex items-center justify-between gap-2 pt-1">
                            <span class="text-[11px] font-bold text-amber-600">
                                Faltan {{ year.grade_summary.missing_count }} notas por cargar
                            </span>
                            <button
                                type="button"
                                @click="openMissingModal(year)"
                                class="px-2.5 py-1 rounded-lg bg-amber-500/15 border border-amber-500/30 text-[10px] font-black uppercase text-amber-700 hover:bg-amber-500/25 transition-colors cursor-pointer"
                            >
                                Ver faltantes ({{ year.grade_summary.missing_items.length }})
                            </button>
                        </div>
                        <p v-else class="text-[11px] font-bold text-emerald-600 flex items-center gap-1.5 pt-0.5">
                            <i class="fas fa-check-circle"></i> Todas las notas del pensum están cargadas.
                        </p>
                    </div>

                    <!-- Actions Footer -->
                    <div class="flex items-center gap-3 pt-6 border-t-2 border-slate-50">
                        <button
                            v-if="year.is_active && $can('school_years.promote')"
                            @click="openPromoteModal(year)"
                            class="flex-1 flex items-center justify-center gap-2 py-3 text-[10px] font-black uppercase tracking-widest bg-red-50 text-red-600 hover:bg-red-600 hover:text-white rounded-2xl transition-all border-2 border-red-100 hover:border-red-600 shadow-sm"
                        >
                            <i class="fas fa-lock"></i>
                            Cerrar y Promover
                        </button>
                        <button
                            v-if="$can('school_years.toggle') && !year.is_active && !year.is_closed"
                            @click="toggleActive(year)"
                            class="flex-1 flex items-center justify-center gap-2 py-3 text-[10px] font-black uppercase tracking-widest bg-primary-50 text-primary-600 hover:bg-primary-600 hover:text-white rounded-2xl transition-all border-2 border-primary-100 hover:border-primary-600 shadow-sm"
                        >
                            <i class="fas fa-check-circle"></i>
                            Hacer Activo
                        </button>
                        <button
                            v-if="$can('school_years.manage') && !year.is_closed"
                            @click="openEditModal(year)"
                            class="flex-1 flex items-center justify-center gap-2 py-3 text-[10px] font-black uppercase tracking-widest bg-slate-50 text-slate-500 hover:bg-slate-800 hover:text-white rounded-2xl transition-all border-2 border-slate-100 hover:border-slate-800 shadow-sm"
                        >
                            <i class="fas fa-edit"></i>
                            Editar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Create/Edit Modal -->
        <Modal :show="showModal" @close="showModal = false" max-width="md">
            <div class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h3 class="text-2xl font-black text-slate-800">
                            {{ editingYear ? 'Editar' : 'Nuevo' }} <span class="text-primary-500">Año Escolar</span>
                        </h3>
                        <p class="text-sm font-medium text-slate-400 mt-1">Configura el nuevo periodo académico</p>
                    </div>
                    <button @click="showModal = false" class="w-10 h-10 rounded-full bg-slate-50 text-slate-400 hover:bg-slate-100 transition-all">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="space-y-2">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Nombre (ej. 2026-2027)</label>
                        <input v-model="form.name" type="text" class="w-full bg-slate-50 border-2 border-slate-400 rounded-2xl px-4 py-3 text-slate-700 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all" required>
                        <p v-if="form.errors.name" class="text-xs text-red-500 font-bold mt-1 ml-1">{{ form.errors.name }}</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Fecha de Inicio</label>
                            <input v-model="form.start_date" type="date" class="w-full bg-slate-50 border-2 border-slate-400 rounded-2xl px-4 py-3 text-slate-700 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all" required>
                            <p v-if="form.errors.start_date" class="text-xs text-red-500 font-bold mt-1 ml-1">{{ form.errors.start_date }}</p>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Fecha de Fin</label>
                            <input v-model="form.end_date" type="date" class="w-full bg-slate-50 border-2 border-slate-400 rounded-2xl px-4 py-3 text-slate-700 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all" required>
                            <p v-if="form.errors.end_date" class="text-xs text-red-500 font-bold mt-1 ml-1">{{ form.errors.end_date }}</p>
                        </div>
                    </div>

                    <div v-if="studyPlans.length > 0" class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Plan de Estudio (Pensum)</label>
                            <span
                                v-if="!editingYear && studyPlans.find(p => p.is_active)"
                                class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black uppercase tracking-wider"
                            >
                                Activo por defecto: {{ studyPlans.find(p => p.is_active).code }}
                            </span>
                        </div>
                        <select v-model="form.study_plan_id" class="w-full bg-slate-50 border-2 border-slate-400 rounded-2xl px-4 py-3 text-slate-700 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all" required>
                            <option v-for="plan in studyPlans" :key="plan.id" :value="plan.id">
                                Plan {{ plan.code }} — {{ plan.name }} {{ plan.is_active ? '(Activo)' : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.study_plan_id" class="text-xs text-red-500 font-bold mt-1 ml-1">{{ form.errors.study_plan_id }}</p>
                    </div>

                    <div class="flex items-center justify-end gap-4 mt-12">
                        <button type="button" @click="showModal = false" class="px-6 py-3 text-sm font-black uppercase tracking-widest text-slate-400 hover:text-slate-600 transition-all">
                            Cancelar
                        </button>
                        <button 
                            type="submit" 
                            :disabled="form.processing" 
                            class="px-10 py-3.5 bg-primary-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-primary-600/20 hover:bg-primary-500 hover:-translate-y-0.5 transition-all"
                        >
                            <i class="fas fa-save mr-2"></i>
                            Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Promote Modal -->
        <Modal :show="showPromoteModal" @close="showPromoteModal = false" max-width="lg">
            <div class="p-8">
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h3 class="text-2xl font-black text-slate-800">Cerrar y <span class="text-red-500">Promover</span></h3>
                        <p class="text-sm font-medium text-slate-400 mt-1">
                            Cierre definitivo del año <span class="text-slate-700 font-black">{{ promoteYear?.name }}</span>
                        </p>
                    </div>
                    <button v-if="$can('school_years.promote')" @click="showPromoteModal = false" class="w-10 h-10 rounded-full bg-slate-50 text-slate-400 hover:bg-slate-100 transition-all">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form @submit.prevent="submitPromote" class="space-y-8">
                    <div class="space-y-3">
                        <label class="text-[11px] font-black text-slate-400 uppercase tracking-widest ml-1">Año Escolar de Destino</label>
                        <div class="relative">
                            <select 
                                v-model="promoteForm.next_school_year_id" 
                                class="w-full bg-slate-50 border-2 border-slate-400 rounded-2xl px-4 py-4 text-slate-700 text-sm font-bold focus:border-red-400 focus:bg-white focus:ring-0 outline-none transition-all appearance-none cursor-pointer shadow-sm"
                                required
                            >
                                <option value="">Seleccione el año siguiente...</option>
                                <option 
                                    v-for="year in years.filter(y => !y.is_closed && y.id !== promoteYear?.id)" 
                                    :key="year.id" 
                                    :value="year.id"
                                >
                                    {{ year.name }} {{ year.study_plan ? `— Plan ${year.study_plan.code}` : '' }}
                                </option>
                            </select>
                            <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-slate-300 pointer-events-none"></i>
                        </div>
                        <p v-if="promoteForm.errors.next_school_year_id" class="text-xs text-red-500 font-bold mt-1 ml-1">{{ promoteForm.errors.next_school_year_id }}</p>
                    </div>

                    <!-- Checklist de Pre-cierre -->
                    <div v-if="promoteYear" class="space-y-2 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">Requisitos para Cerrar y Promover</p>
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="flex items-center gap-2" :class="!hasOpenLapses(promoteYear) ? 'text-emerald-600' : 'text-rose-600'">
                                <i class="fas" :class="!hasOpenLapses(promoteYear) ? 'fa-check-circle' : 'fa-times-circle'"></i>
                                Todos los lapsos cerrados
                            </span>
                            <span class="text-[11px] font-black uppercase">{{ !hasOpenLapses(promoteYear) ? 'OK' : 'Hay lapso abierto' }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs font-bold">
                            <span class="flex items-center gap-2" :class="promoteYear.grade_summary?.is_complete ? 'text-emerald-600' : 'text-rose-600'">
                                <i class="fas" :class="promoteYear.grade_summary?.is_complete ? 'fa-check-circle' : 'fa-times-circle'"></i>
                                Notas del pensum cargadas al 100%
                            </span>
                            <button
                                v-if="!promoteYear.grade_summary?.is_complete"
                                type="button"
                                @click="showPromoteModal = false; openMissingModal(promoteYear)"
                                class="text-[11px] font-black underline text-amber-600 cursor-pointer"
                            >
                                Faltan {{ promoteYear.grade_summary?.missing_count ?? 0 }} (Ver)
                            </button>
                            <span v-else class="text-[11px] font-black uppercase text-emerald-600">100%</span>
                        </div>
                    </div>

                    <div class="bg-red-50 border-2 border-red-100 p-6 rounded-3xl relative overflow-hidden">
                        <div class="absolute -top-4 -right-4 text-red-100 opacity-50">
                            <i class="fas fa-shield-alt text-6xl rotate-12"></i>
                        </div>
                        <div class="flex gap-4 relative z-10">
                            <div class="w-10 h-10 bg-white rounded-xl flex items-center justify-center text-red-500 shadow-sm flex-shrink-0">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="space-y-1">
                                <h4 class="text-xs font-black text-red-700 uppercase tracking-widest">Acción Crítica</h4>
                                <p class="text-xs text-red-600 font-bold leading-relaxed">
                                    Este proceso cerrará definitivamente el año actual. Los estudiantes serán promovidos según su rendimiento. 
                                    <span class="block mt-1 underline">Esta acción no se puede deshacer.</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-4">
                        <button v-if="$can('school_years.promote')" type="button" @click="showPromoteModal = false" class="px-6 py-3 text-sm font-black uppercase tracking-widest text-slate-400 hover:text-slate-600 transition-all">
                            Cancelar
                        </button>
                        <button 
                            type="submit" 
                            :disabled="promoteForm.processing || !promoteForm.next_school_year_id || !canPromote(promoteYear)" 
                            class="px-10 py-3.5 bg-red-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg shadow-red-600/20 hover:bg-red-500 hover:-translate-y-0.5 transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                        >
                            {{ promoteForm.processing ? 'Procesando...' : 'Confirmar Cierre y Promoción' }}
                        </button>
                    </div>
                </form>
            </div>
        </Modal>

        <!-- Modal Faltantes de Notas -->
        <Modal :show="showMissingModal" @close="showMissingModal = false" max-width="2xl">
            <div class="p-6 sm:p-8 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-black text-slate-800 uppercase tracking-wide">
                            Notas Pendientes — {{ missingSummaryYear?.name }}
                        </h3>
                        <p class="text-xs font-bold text-slate-400">
                            Faltan {{ missingSummaryYear?.grade_summary?.missing_count ?? 0 }} calificaciones por registrar antes de poder cerrar el año.
                        </p>
                    </div>
                    <button type="button" @click="showMissingModal = false" class="w-9 h-9 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="max-h-[60vh] overflow-y-auto space-y-2 pr-1">
                    <div
                        v-for="(item, idx) in (missingSummaryYear?.grade_summary?.missing_items || [])"
                        :key="idx"
                        class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3"
                    >
                        <div class="min-w-0">
                            <p class="text-xs font-black text-slate-800 truncate">
                                {{ item.subject_name }}
                            </p>
                            <p class="text-[11px] font-bold text-slate-500">
                                {{ item.grade_level }} · Sec. {{ item.section_name }} · {{ item.lapse_name }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2.5 shrink-0">
                            <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-[10px] font-black text-amber-700 tabular-nums">
                                {{ item.loaded }} / {{ item.expected }} (faltan {{ item.missing }})
                            </span>
                            <Link
                                :href="item.is_creation_group ? '/grades' : `/grades/${item.section_id}/${item.subject_id}/${item.lapse_id}`"
                                class="px-3 py-1.5 rounded-lg bg-primary-600 text-white text-[10px] font-black uppercase tracking-wider hover:bg-primary-500 transition-colors"
                            >
                                Cargar
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>
