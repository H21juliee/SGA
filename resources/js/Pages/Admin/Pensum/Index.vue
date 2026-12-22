<script setup>
import { ref, watch } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import Swal from 'sweetalert2'

const props = defineProps({
    plans: { type: Array, default: () => [] },
    activePlan: { type: Object, default: null },
    isCoordinator: { type: Boolean, default: false },
    canDeletePlan: { type: Boolean, default: false },
    gradeLevels: { type: Array, default: () => [] },
})

const selectedPlanId = ref(props.activePlan?.id || '')
const openLevels = ref({})
const showSubjectModal = ref(false)
const showPlanModal = ref(false)
const editingSubject = ref(null)
const editingPlan = ref(null)

watch(() => props.activePlan?.id, (id) => {
    selectedPlanId.value = id || ''
    openLevels.value = {}
})

const subjectForm = useForm({
    study_plan_id: props.activePlan?.id || '',
    grade_level_id: '',
    name: '',
    code: '',
    weekly_hours: 4,
    sort_order: 1,
    grading_type: 'numeric',
    affects_promotion: true,
    is_mandatory: true,
})

const planForm = useForm({
    code: '',
    name: '',
    resolution: '',
    description: '',
    clone_from_plan_id: props.activePlan?.id || '',
    is_active: true,
})

function toggleLevel(levelId) {
    openLevels.value[levelId] = !openLevels.value[levelId]
}

function changePlan() {
    router.get('/admin/pensum', { study_plan_id: selectedPlanId.value }, { preserveState: false })
}

function openCreatePlan() {
    editingPlan.value = null
    planForm.reset()
    planForm.clearErrors()
    planForm.clone_from_plan_id = props.activePlan?.id || ''
    planForm.is_active = true
    showPlanModal.value = true
}

function openEditPlan() {
    if (!props.activePlan) return
    editingPlan.value = props.activePlan
    planForm.clearErrors()
    planForm.code = props.activePlan.code || ''
    planForm.name = props.activePlan.name || ''
    planForm.resolution = props.activePlan.resolution || ''
    planForm.description = props.activePlan.description || ''
    planForm.clone_from_plan_id = ''
    planForm.is_active = Boolean(props.activePlan.is_active)
    showPlanModal.value = true
}

function submitPlanForm() {
    if (editingPlan.value) {
        planForm.patch(`/admin/pensum/plans/${editingPlan.value.id}`, {
            preserveScroll: true,
            onSuccess: () => { showPlanModal.value = false },
        })
    } else {
        planForm.post('/admin/pensum/plans', {
            preserveScroll: true,
            onSuccess: () => { showPlanModal.value = false },
        })
    }
}

function deletePlan() {
    if (!props.activePlan || !props.canDeletePlan) return

    Swal.fire({
        title: '¿Eliminar Plan de Estudio?',
        text: `Se eliminará el Plan ${props.activePlan.code} — ${props.activePlan.name} y sus áreas sin uso.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar plan',
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            confirmButton: 'px-6 py-3 bg-rose-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-rose-500 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-slate-400 transition-all mx-2',
        },
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(`/admin/pensum/plans/${props.activePlan.id}`)
        }
    })
}

function openCreateSubject(level) {
    editingSubject.value = null
    const nextOrder = (level.subjects?.length || 0) + 1
    subjectForm.study_plan_id = props.activePlan?.id || ''
    subjectForm.grade_level_id = level.id
    subjectForm.name = ''
    subjectForm.code = ''
    subjectForm.weekly_hours = 2
    subjectForm.sort_order = nextOrder
    subjectForm.grading_type = 'numeric'
    subjectForm.affects_promotion = true
    subjectForm.is_mandatory = false
    showSubjectModal.value = true
}

function openEditSubject(subject) {
    editingSubject.value = subject
    subjectForm.study_plan_id = subject.study_plan_id || props.activePlan?.id || ''
    subjectForm.grade_level_id = subject.grade_level_id
    subjectForm.name = subject.name
    subjectForm.code = subject.code
    subjectForm.weekly_hours = subject.weekly_hours ?? 4
    subjectForm.sort_order = subject.sort_order ?? 1
    subjectForm.grading_type = subject.grading_type || 'numeric'
    subjectForm.affects_promotion = Boolean(subject.affects_promotion)
    subjectForm.is_mandatory = Boolean(subject.is_mandatory)
    showSubjectModal.value = true
}

function submitSubjectForm() {
    if (editingSubject.value) {
        subjectForm.patch(`/admin/pensum/subjects/${editingSubject.value.id}`, {
            preserveScroll: true,
            onSuccess: () => { showSubjectModal.value = false },
        })
    } else {
        subjectForm.post('/admin/pensum/subjects', {
            preserveScroll: true,
            onSuccess: () => { showSubjectModal.value = false },
        })
    }
}

function canDeleteSubject(sub) {
    return (sub.academic_loads_count || 0) === 0 && (sub.grades_count || 0) === 0
}

function deleteSubject(sub) {
    Swal.fire({
        title: '¿Eliminar área del pensum?',
        text: `Se eliminará "${sub.name}" (${sub.code}). Esta acción no se puede deshacer.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Sí, eliminar',
        cancelButtonText: 'Cancelar',
        buttonsStyling: false,
        customClass: {
            popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
            title: 'text-xl font-black text-slate-800',
            htmlContainer: 'text-slate-500 font-medium',
            confirmButton: 'px-6 py-3 bg-rose-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-rose-500 transition-all mx-2',
            cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-slate-400 transition-all mx-2',
        },
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(`/admin/pensum/subjects/${sub.id}`, {
                preserveScroll: true,
            })
        }
    })
}
</script>

<template>
    <AppLayout
        title="Pensum y Materias"
        subtitle="Planes de estudio, catálogo de áreas curriculares y carga horaria semanal"
    >
        <div class="space-y-5 max-w-6xl mx-auto pb-10">
            <!-- Encabezado y Selector de Plan -->
            <div class="card-modern rounded-2xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-lg bg-[#003399]/10 text-[#003399] dark:bg-[#7BA8FF]/15 dark:text-[#7BA8FF] text-[11px] font-black uppercase tracking-wider">
                            Plan {{ activePlan?.code || '—' }}
                        </span>
                        <h2 class="text-lg font-black text-main">{{ activePlan?.name || 'Sin Plan Seleccionado' }}</h2>
                        <span
                            v-if="activePlan"
                            class="px-2 py-0.5 rounded-lg text-[10px] font-black uppercase tracking-wider border"
                            :class="activePlan.is_active
                                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                : 'bg-slate-100 text-slate-600 border-slate-200'"
                        >
                            {{ activePlan.is_active ? 'Activo' : 'Histórico' }}
                        </span>
                    </div>
                    <p v-if="activePlan?.resolution" class="text-xs font-bold text-muted">
                        {{ activePlan.resolution }}
                    </p>
                    <p v-if="activePlan?.description" class="text-xs text-muted max-w-3xl">
                        {{ activePlan.description }}
                    </p>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end gap-3 shrink-0">
                    <div class="min-w-[230px]">
                        <label class="text-[10px] font-black text-muted uppercase tracking-wider ml-1">Consultar Plan</label>
                        <div class="relative mt-1">
                            <select
                                v-model="selectedPlanId"
                                @change="changePlan"
                                :disabled="isCoordinator"
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl pl-3.5 pr-9 py-2 text-xs font-bold text-main outline-none cursor-pointer appearance-none disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <option v-for="p in plans" :key="p.id" :value="p.id">
                                    {{ p.code }} — {{ p.name }} {{ p.is_active ? '(Activo)' : '(Histórico)' }}
                                </option>
                            </select>
                            <i class="fas absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isCoordinator ? 'fa-lock' : 'fa-chevron-down'"></i>
                        </div>
                    </div>

                    <button
                        v-if="$can('pensum.manage') && activePlan"
                        type="button"
                        @click="openEditPlan"
                        class="px-4 py-2.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-xs font-black text-main uppercase tracking-wider cursor-pointer hover:border-[#003399]/50 flex items-center justify-center gap-2"
                    >
                        <i class="fas fa-pen"></i>
                        Editar Plan
                    </button>

                    <button
                        v-if="$can('pensum.manage') && activePlan && canDeletePlan"
                        type="button"
                        @click="deletePlan"
                        class="px-4 py-2.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-black text-rose-700 uppercase tracking-wider cursor-pointer hover:bg-rose-100 flex items-center justify-center gap-2"
                        title="Eliminar plan sin uso"
                    >
                        <i class="fas fa-trash"></i>
                        Eliminar
                    </button>

                    <button
                        v-if="$can('pensum.manage')"
                        type="button"
                        @click="openCreatePlan"
                        class="px-4 py-2.5 rounded-xl btn-inst text-xs font-black uppercase tracking-wider cursor-pointer flex items-center justify-center gap-2"
                    >
                        <i class="fas fa-plus"></i>
                        Nuevo Plan
                    </button>
                </div>
            </div>

            <!-- Acordeones por Año (Contraídos por defecto con suavizado) -->
            <div class="space-y-3">
                <div
                    v-for="level in gradeLevels"
                    :key="level.id"
                    class="card-modern rounded-2xl border border-[var(--ui-border)] overflow-hidden transition-all"
                >
                    <button
                        type="button"
                        @click="toggleLevel(level.id)"
                        class="w-full text-left px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[var(--ui-bg-subtle)]/70 transition-colors select-none cursor-pointer"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <div
                                class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 transition-colors"
                                :class="openLevels[level.id] ? 'bg-[#003399] text-white dark:bg-[#7BA8FF] dark:text-slate-900' : 'bg-[var(--ui-bg-subtle)] text-muted border border-[var(--ui-border)]'"
                            >
                                {{ level.order_num }}°
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-black text-main uppercase tracking-wide">{{ level.name }}</h3>
                                <p class="text-[11px] font-bold text-muted">
                                    {{ level.subjects.length }} {{ level.subjects.length === 1 ? 'área de formación' : 'áreas de formación' }}
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <span
                                class="px-2.5 py-1 rounded-xl text-[11px] font-black tabular-nums border"
                                :class="level.total_hours === level.target_hours
                                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                    : 'bg-amber-50 text-amber-700 border-amber-200'"
                                :title="`Meta normativa: ${level.target_hours}h semanales`"
                            >
                                {{ level.total_hours }}h / {{ level.target_hours }}h
                            </span>

                            <span class="w-7 h-7 rounded-lg bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex items-center justify-center text-muted">
                                <i
                                    class="fas fa-chevron-down text-xs transition-transform duration-300 ease-in-out"
                                    :class="{ 'rotate-180': openLevels[level.id] }"
                                ></i>
                            </span>
                        </div>
                    </button>

                    <!-- Contenido del Acordeón con Transición Suavizada -->
                    <div
                        class="grid transition-all duration-300 ease-in-out"
                        :class="openLevels[level.id] ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                    >
                        <div class="overflow-hidden">
                            <div class="p-4 sm:p-5 pt-2 border-t border-[var(--ui-border)] space-y-4">
                                <div v-if="level.subjects.length === 0" class="py-6 text-center text-xs font-bold text-muted">
                                    No hay áreas registradas para {{ level.name }} en este plan.
                                </div>

                                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                    <div
                                        v-for="sub in level.subjects"
                                        :key="sub.id"
                                        class="p-3 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:border-[#003399]/40 transition-all"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-[10px] font-black text-muted tabular-nums">#{{ sub.sort_order }}</span>
                                                    <h4 class="text-xs font-extrabold text-main leading-tight">{{ sub.name }}</h4>
                                                </div>
                                                <p class="text-[10px] font-mono text-muted mt-0.5">{{ sub.code }}</p>
                                            </div>

                                            <div class="flex items-center gap-1 shrink-0">
                                                <span class="px-2 py-0.5 rounded-lg bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-[10px] font-black text-main tabular-nums">
                                                    {{ sub.weekly_hours }}h
                                                </span>
                                                <button
                                                    v-if="$can('subjects.manage')"
                                                    type="button"
                                                    @click="openEditSubject(sub)"
                                                    class="w-6 h-6 rounded-lg bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted hover:text-[#003399] dark:hover:text-[#7BA8FF] flex items-center justify-center transition-colors cursor-pointer"
                                                    title="Editar reglas del área"
                                                >
                                                    <i class="fas fa-pen text-[10px]"></i>
                                                </button>
                                                <button
                                                    v-if="$can('subjects.manage') && canDeleteSubject(sub)"
                                                    type="button"
                                                    @click="deleteSubject(sub)"
                                                    class="w-6 h-6 rounded-lg bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted hover:text-rose-600 flex items-center justify-center transition-colors cursor-pointer"
                                                    title="Eliminar área (sin notas ni cargas)"
                                                >
                                                    <i class="fas fa-trash text-[10px]"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-1 mt-2">
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                                :class="sub.grading_type === 'qualitative'
                                                    ? 'bg-sky-50 text-sky-700 border border-sky-200'
                                                    : 'bg-slate-100 text-slate-700 border border-slate-200'"
                                            >
                                                {{ sub.grading_type === 'qualitative' ? 'Cualitativa' : 'Numérica' }}
                                            </span>
                                            <span
                                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase"
                                                :class="sub.affects_promotion
                                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                    : 'bg-amber-50 text-amber-700 border border-amber-200'"
                                            >
                                                {{ sub.affects_promotion ? 'Promoción' : 'Sin pendiente' }}
                                            </span>
                                            <span
                                                v-if="!sub.is_mandatory"
                                                class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase bg-purple-50 text-purple-700 border border-purple-200"
                                            >
                                                Complementaria
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="$can('subjects.manage') && activePlan" class="flex justify-end">
                                    <button
                                        type="button"
                                        @click="openCreateSubject(level)"
                                        class="px-4 py-2 rounded-xl border border-dashed border-[var(--ui-border)] text-[11px] font-black text-muted hover:text-[#003399] hover:border-[#003399]/50 transition-all cursor-pointer"
                                    >
                                        <i class="fas fa-plus mr-1"></i> Añadir área en {{ level.name }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Crear / Editar Plan de Estudio -->
        <div v-if="showPlanModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="card-modern w-full max-w-lg rounded-3xl p-6 space-y-4 shadow-2xl border border-[var(--ui-border)]">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-main uppercase tracking-wide">
                        {{ editingPlan ? 'Editar Plan de Estudio' : 'Nuevo Plan de Estudio' }}
                    </h3>
                    <button type="button" @click="showPlanModal = false" class="text-muted hover:text-main cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form @submit.prevent="submitPlanForm" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Código Oficial</label>
                            <input v-model="planForm.code" type="text" required placeholder="Ej. 32000" class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                            <p v-if="planForm.errors.code" class="text-[11px] text-rose-500 font-bold">{{ planForm.errors.code }}</p>
                        </div>
                        <div class="sm:col-span-2 space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Nombre del Plan</label>
                            <input v-model="planForm.name" type="text" required placeholder="Ej. Reforma Media General" class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-muted uppercase tracking-wider">Resolución / Gaceta (Opcional)</label>
                        <input v-model="planForm.resolution" type="text" placeholder="Ej. Resolución N.° ..." class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                    </div>

                    <div v-if="!editingPlan" class="space-y-1">
                        <label class="text-[10px] font-black text-muted uppercase tracking-wider">Clonar áreas desde un plan existente</label>
                        <select v-model="planForm.clone_from_plan_id" class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none">
                            <option value="">Iniciar en blanco (sin áreas)</option>
                            <option v-for="p in plans" :key="p.id" :value="p.id">
                                Clonar áreas de {{ p.code }} — {{ p.name }}
                            </option>
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-muted uppercase tracking-wider">Descripción (Opcional)</label>
                        <textarea v-model="planForm.description" rows="2" class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none"></textarea>
                    </div>

                    <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] cursor-pointer">
                        <input v-model="planForm.is_active" type="checkbox" class="rounded text-[#003399]" />
                        <span class="text-xs font-bold text-main">Marcar como Plan Activo por defecto para nuevos años escolares</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showPlanModal = false" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-subtle)] text-xs font-bold text-muted cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="planForm.processing" class="px-5 py-2 rounded-xl btn-inst text-xs font-black uppercase tracking-wider cursor-pointer disabled:opacity-50">
                            {{ editingPlan ? 'Guardar Plan' : 'Crear Plan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Crear / Editar Área del Pensum -->
        <div v-if="showSubjectModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="card-modern w-full max-w-lg rounded-3xl p-6 space-y-4 shadow-2xl border border-[var(--ui-border)]">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-main uppercase tracking-wide">
                        {{ editingSubject ? 'Editar Reglas del Área' : 'Nueva Área en el Pensum' }}
                    </h3>
                    <button type="button" @click="showSubjectModal = false" class="text-muted hover:text-main cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form @submit.prevent="submitSubjectForm" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2 space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Nombre del Área</label>
                            <input v-model="subjectForm.name" type="text" required class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                            <p v-if="subjectForm.errors.name" class="text-[11px] text-rose-500 font-bold">{{ subjectForm.errors.name }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Código</label>
                            <input v-model="subjectForm.code" type="text" required class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                            <p v-if="subjectForm.errors.code" class="text-[11px] text-rose-500 font-bold">{{ subjectForm.errors.code }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Horas / Sem</label>
                            <input v-model.number="subjectForm.weekly_hours" type="number" min="1" max="20" required class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                            <p v-if="subjectForm.errors.weekly_hours" class="text-[11px] text-rose-500 font-bold">{{ subjectForm.errors.weekly_hours }}</p>
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Orden Oficial</label>
                            <input v-model.number="subjectForm.sort_order" type="number" min="1" max="999" required class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="text-[10px] font-black text-muted uppercase tracking-wider">Evaluación</label>
                            <select v-model="subjectForm.grading_type" class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none">
                                <option value="numeric">Numérica</option>
                                <option value="qualitative">Cualitativa</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] cursor-pointer">
                            <input v-model="subjectForm.affects_promotion" type="checkbox" class="rounded text-[#003399]" />
                            <span class="text-xs font-bold text-main">Cuenta para promoción / pendiente</span>
                        </label>
                        <label class="flex items-center gap-2.5 p-2.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] cursor-pointer">
                            <input v-model="subjectForm.is_mandatory" type="checkbox" class="rounded text-[#003399]" />
                            <span class="text-xs font-bold text-main">Área obligatoria del Plan</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showSubjectModal = false" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-subtle)] text-xs font-bold text-muted cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="subjectForm.processing" class="px-5 py-2 rounded-xl btn-inst text-xs font-black uppercase tracking-wider cursor-pointer disabled:opacity-50">
                            {{ editingSubject ? 'Guardar Cambios' : 'Agregar Área' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
