<script setup>
import { ref, computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import Swal from 'sweetalert2'

const props = defineProps({
    years: { type: Array, default: () => [] },
    selectedYearId: { type: Number, default: null },
    isCoordinator: { type: Boolean, default: false },
    gradeLevels: { type: Array, default: () => [] },
    teachers: { type: Array, default: () => [] },
    groups: { type: Array, default: () => [] },
    enrollmentsByGrade: { type: Object, default: () => ({}) },
})

const yearId = ref(props.selectedYearId || '')
const selectedYear = computed(() => (props.years || []).find(y => Number(y.id) === Number(yearId.value)) || null)
const isHistoricalYear = computed(() => Boolean(selectedYear.value && (!selectedYear.value.is_active || selectedYear.value.is_closed)))
const openGrades = ref({})

const showGroupModal = ref(false)
const editingGroup = ref(null)
const groupForm = useForm({
    school_year_id: props.selectedYearId || '',
    grade_level_id: '',
    teacher_id: '',
    name: '',
})

const showStudentsModal = ref(false)
const activeGroup = ref(null)
const studentSearch = ref('')
const sectionFilter = ref('')
const selectedEnrollmentIds = ref([])
const savingStudents = ref(false)

function changeYear() {
    router.get('/admin/creation-groups', { school_year_id: yearId.value })
}

function toggleGrade(id) {
    openGrades.value[id] = !openGrades.value[id]
}

function groupsForGrade(gradeId) {
    return props.groups.filter(g => g.grade_level_id === gradeId)
}

function openCreateGroup(grade) {
    editingGroup.value = null
    groupForm.clearErrors()
    groupForm.school_year_id = props.selectedYearId || ''
    groupForm.grade_level_id = grade.id
    groupForm.teacher_id = ''
    groupForm.name = ''
    showGroupModal.value = true
}

function openEditGroup(group) {
    editingGroup.value = group
    groupForm.clearErrors()
    groupForm.school_year_id = group.school_year_id
    groupForm.grade_level_id = group.grade_level_id
    groupForm.teacher_id = group.teacher_id || ''
    groupForm.name = group.name
    showGroupModal.value = true
}

function submitGroup() {
    if (editingGroup.value) {
        groupForm.patch(`/admin/creation-groups/${editingGroup.value.id}`, {
            preserveScroll: true,
            onSuccess: () => { showGroupModal.value = false },
        })
    } else {
        groupForm.post('/admin/creation-groups', {
            preserveScroll: true,
            onSuccess: () => {
                openGrades.value[groupForm.grade_level_id] = true
                showGroupModal.value = false
            },
        })
    }
}

function deleteGroup(group) {
    Swal.fire({
        title: '¿Eliminar Grupo de Creación?',
        text: `Se eliminará el grupo "${group.name}". Los estudiantes permanecerán en sus secciones regulares.`,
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
            router.delete(`/admin/creation-groups/${group.id}`, { preserveScroll: true })
        }
    })
}

function openStudentsModal(group) {
    activeGroup.value = group
    studentSearch.value = ''
    sectionFilter.value = ''
    selectedEnrollmentIds.value = (group.enrollments || []).map(e => e.id)
    showStudentsModal.value = true
}

const modalGradeStudents = computed(() => {
    if (!activeGroup.value) return []
    const list = props.enrollmentsByGrade[activeGroup.value.grade_level_id] || []
    // Mapear a qué otro grupo pertenece cada estudiante en este año
    const otherGroupByEnrollment = {}
    for (const g of props.groups) {
        if (g.id === activeGroup.value.id) continue
        for (const e of g.enrollments || []) {
            otherGroupByEnrollment[e.id] = g.name
        }
    }

    return list
        .map(item => ({
            ...item,
            other_group: otherGroupByEnrollment[item.id] || null,
        }))
        .filter(item => {
            if (sectionFilter.value && item.section_name !== sectionFilter.value) return false
            if (studentSearch.value) {
                const q = studentSearch.value.toLowerCase()
                return item.student_name.toLowerCase().includes(q) || (item.cedula && item.cedula.toLowerCase().includes(q))
            }
            return true
        })
})

const modalSections = computed(() => {
    if (!activeGroup.value) return []
    const list = props.enrollmentsByGrade[activeGroup.value.grade_level_id] || []
    return [...new Set(list.map(i => i.section_name))].sort()
})

function toggleEnrollment(id) {
    const idx = selectedEnrollmentIds.value.indexOf(id)
    if (idx > -1) {
        selectedEnrollmentIds.value.splice(idx, 1)
    } else {
        selectedEnrollmentIds.value.push(id)
    }
}

function saveStudents() {
    if (!activeGroup.value) return
    savingStudents.value = true
    router.put(
        `/admin/creation-groups/${activeGroup.value.id}/enrollments`,
        { enrollment_ids: selectedEnrollmentIds.value },
        {
            preserveScroll: true,
            onFinish: () => { savingStudents.value = false },
            onSuccess: () => { showStudentsModal.value = false },
        }
    )
}
</script>

<template>
    <AppLayout
        title="Grupos de Creación"
        subtitle="Agrupación multi-sección vinculada al área Grupos de Creación, Recreación y Producción"
    >
        <div class="space-y-5 max-w-6xl mx-auto pb-10">
            <!-- Filtro Año Escolar -->
            <div class="card-modern rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <p class="text-xs font-bold text-muted max-w-2xl">
                    Crea grupos por año escolar (Deportes, Danza, Robótica, etc.) e inscribe estudiantes de distintas secciones del mismo año.
                </p>
                <div class="w-full sm:w-64 shrink-0">
                    <label class="block text-[10px] font-black text-muted uppercase tracking-wider mb-1">Año Escolar</label>
                    <div class="relative">
                        <select
                            v-model="yearId"
                            @change="changeYear"
                            :disabled="isCoordinator"
                            class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl pl-3.5 pr-9 py-2 text-xs font-bold text-main outline-none cursor-pointer appearance-none disabled:opacity-75 disabled:cursor-not-allowed"
                        >
                            <option v-for="y in years" :key="y.id" :value="y.id">
                                {{ y.name }} {{ y.is_active ? '— (Actual)' : '' }}
                            </option>
                        </select>
                        <i class="fas absolute right-3 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isCoordinator ? 'fa-lock' : 'fa-chevron-down'"></i>
                    </div>
                </div>
            </div>

            <!-- Acordeones por Año -->
            <div class="space-y-3">
                <div
                    v-for="grade in gradeLevels"
                    :key="grade.id"
                    class="card-modern rounded-2xl border border-[var(--ui-border)] overflow-hidden"
                >
                    <button
                        type="button"
                        @click="toggleGrade(grade.id)"
                        class="w-full text-left px-4 sm:px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-[var(--ui-bg-subtle)]/70 transition-colors cursor-pointer select-none"
                    >
                        <div class="flex items-center gap-3">
                            <div
                                class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 transition-colors"
                                :class="openGrades[grade.id] ? 'bg-[#003399] text-white dark:bg-[#7BA8FF] dark:text-slate-900' : 'bg-[var(--ui-bg-subtle)] text-muted border border-[var(--ui-border)]'"
                            >
                                {{ grade.order_num }}°
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-main uppercase tracking-wide">{{ grade.name }}</h3>
                                <p class="text-[11px] font-bold text-muted">
                                    {{ groupsForGrade(grade.id).length }} {{ groupsForGrade(grade.id).length === 1 ? 'grupo creado' : 'grupos creados' }}
                                </p>
                            </div>
                        </div>

                        <span class="w-7 h-7 rounded-lg bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex items-center justify-center text-muted">
                            <i class="fas fa-chevron-down text-xs transition-transform duration-300 ease-in-out" :class="{ 'rotate-180': openGrades[grade.id] }"></i>
                        </span>
                    </button>

                    <div
                        class="grid transition-all duration-300 ease-in-out"
                        :class="openGrades[grade.id] ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                    >
                        <div class="overflow-hidden">
                            <div class="p-4 sm:p-5 pt-2 border-t border-[var(--ui-border)] space-y-4">
                                <div v-if="groupsForGrade(grade.id).length === 0" class="py-6 text-center text-xs font-bold text-muted">
                                    No hay grupos de creación registrados para {{ grade.name }}.
                                </div>

                                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                                    <div
                                        v-for="group in groupsForGrade(grade.id)"
                                        :key="group.id"
                                        class="p-3.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] flex flex-col justify-between gap-3"
                                    >
                                        <div>
                                            <div class="flex items-start justify-between gap-2">
                                                <h4 class="text-sm font-black text-main">{{ group.name }}</h4>
                                                <span class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-100 text-[10px] font-black tabular-nums shrink-0">
                                                    {{ group.enrollments?.length || 0 }} alum.
                                                </span>
                                            </div>
                                            <p class="text-[11px] font-bold text-muted mt-1">
                                                <i class="fas fa-chalkboard-teacher mr-1"></i>
                                                {{ group.teacher?.name || 'Sin docente asignado' }}
                                            </p>
                                            <p class="text-[10px] text-muted mt-0.5">
                                                Área: {{ group.subject?.name }}
                                            </p>
                                        </div>

                                        <div class="flex items-center gap-2 pt-2 border-t border-[var(--ui-border)]">
                                            <button
                                                v-if="$can('creation_groups.view') || $can('creation_groups.enroll')"
                                                type="button"
                                                @click="openStudentsModal(group)"
                                                class="flex-1 py-1.5 px-2.5 rounded-lg bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-[11px] font-black text-main hover:border-[#003399]/50 transition-all cursor-pointer"
                                            >
                                                <i class="fas fa-users mr-1"></i>
                                                {{ ($can('creation_groups.enroll') && !isHistoricalYear) ? 'Integrantes' : 'Ver Integrantes' }}
                                            </button>
                                            <button
                                                v-if="$can('creation_groups.manage') && !isHistoricalYear"
                                                type="button"
                                                @click="openEditGroup(group)"
                                                class="w-8 h-8 rounded-lg bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted hover:text-[#003399] flex items-center justify-center cursor-pointer"
                                                title="Editar grupo"
                                            >
                                                <i class="fas fa-pen text-[10px]"></i>
                                            </button>
                                            <button
                                                v-if="$can('creation_groups.delete') && !isHistoricalYear && (group.enrollments?.length || 0) === 0"
                                                type="button"
                                                @click="deleteGroup(group)"
                                                class="w-8 h-8 rounded-lg bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted hover:text-rose-600 flex items-center justify-center cursor-pointer"
                                                title="Eliminar grupo"
                                            >
                                                <i class="fas fa-trash text-[10px]"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="$can('creation_groups.manage') && selectedYearId && !isHistoricalYear" class="flex justify-end">
                                    <button
                                        type="button"
                                        @click="openCreateGroup(grade)"
                                        class="px-4 py-2 rounded-xl btn-inst text-xs font-black uppercase tracking-wider cursor-pointer"
                                    >
                                        <i class="fas fa-plus mr-1"></i> Nuevo Grupo en {{ grade.name }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Crear / Editar Grupo -->
        <div v-if="showGroupModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="card-modern w-full max-w-md rounded-3xl p-6 space-y-4 shadow-2xl border border-[var(--ui-border)]">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-main uppercase tracking-wide">
                        {{ editingGroup ? 'Editar Grupo de Creación' : 'Nuevo Grupo de Creación' }}
                    </h3>
                    <button type="button" @click="showGroupModal = false" class="text-muted hover:text-main cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form @submit.prevent="submitGroup" class="space-y-4">
                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-muted uppercase tracking-wider">Nombre del Grupo / Taller</label>
                        <input v-model="groupForm.name" type="text" required placeholder="Ej. Deportes, Danza, Robótica..." class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2.5 text-xs font-bold text-main outline-none" />
                        <p v-if="groupForm.errors.name" class="text-[11px] text-rose-500 font-bold">{{ groupForm.errors.name }}</p>
                    </div>

                    <div class="space-y-1">
                        <label class="text-[10px] font-black text-muted uppercase tracking-wider">Docente Responsable</label>
                        <select v-model="groupForm.teacher_id" class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2.5 text-xs font-bold text-main outline-none">
                            <option value="">Sin asignar</option>
                            <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
                        </select>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showGroupModal = false" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-subtle)] text-xs font-bold text-muted cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit" :disabled="groupForm.processing" class="px-5 py-2 rounded-xl btn-inst text-xs font-black uppercase tracking-wider cursor-pointer disabled:opacity-50">
                            {{ editingGroup ? 'Guardar' : 'Crear Grupo' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Integrantes del Grupo -->
        <div v-if="showStudentsModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="card-modern w-full max-w-2xl rounded-3xl p-6 space-y-4 shadow-2xl border border-[var(--ui-border)] max-h-[85vh] flex flex-col">
                <div class="flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="text-base font-black text-main uppercase tracking-wide">
                            Integrantes — {{ activeGroup?.name }}
                        </h3>
                        <p class="text-xs text-muted font-bold">
                            {{ activeGroup?.grade_level?.name }} · Seleccionados: {{ selectedEnrollmentIds.length }}
                        </p>
                    </div>
                    <button type="button" @click="showStudentsModal = false" class="text-muted hover:text-main cursor-pointer">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 shrink-0">
                    <input
                        v-model="studentSearch"
                        type="text"
                        placeholder="Buscar por nombre o cédula..."
                        class="sm:col-span-2 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none"
                    />
                    <select v-model="sectionFilter" class="bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-2 text-xs font-bold text-main outline-none">
                        <option value="">Todas las secciones</option>
                        <option v-for="sec in modalSections" :key="sec" :value="sec">Sección {{ sec }}</option>
                    </select>
                </div>

                <div class="flex-1 overflow-y-auto space-y-1.5 pr-1">
                    <div v-if="(($can('creation_groups.enroll') && !isHistoricalYear) ? modalGradeStudents : modalGradeStudents.filter(s => selectedEnrollmentIds.includes(s.id))).length === 0" class="py-10 text-center text-xs font-bold text-muted">
                        {{ ($can('creation_groups.enroll') && !isHistoricalYear) ? 'No hay estudiantes matriculados en este año con ese filtro.' : 'Este grupo aún no tiene integrantes inscritos.' }}
                    </div>
                    <label
                        v-for="stu in (($can('creation_groups.enroll') && !isHistoricalYear) ? modalGradeStudents : modalGradeStudents.filter(s => selectedEnrollmentIds.includes(s.id)))"
                        :key="stu.id"
                        class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)]"
                        :class="($can('creation_groups.enroll') && !isHistoricalYear) ? 'hover:border-[#003399]/40 cursor-pointer' : ''"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <input
                                v-if="$can('creation_groups.enroll') && !isHistoricalYear"
                                type="checkbox"
                                :checked="selectedEnrollmentIds.includes(stu.id)"
                                @change="toggleEnrollment(stu.id)"
                                class="rounded text-[#003399]"
                            />
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-main truncate">{{ stu.student_name }}</p>
                                <p class="text-[10px] font-mono text-muted">{{ stu.cedula || 'Sin cédula' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span v-if="$can('creation_groups.enroll') && !isHistoricalYear && stu.other_group" class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 border border-amber-200 text-[10px] font-bold">
                                En: {{ stu.other_group }}
                            </span>
                            <span class="px-2 py-0.5 rounded bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-[10px] font-black text-main">
                                Sec. {{ stu.section_name }}
                            </span>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-[var(--ui-border)] shrink-0">
                    <button type="button" @click="showStudentsModal = false" class="px-4 py-2 rounded-xl bg-[var(--ui-bg-subtle)] text-xs font-bold text-muted cursor-pointer">
                        {{ ($can('creation_groups.enroll') && !isHistoricalYear) ? 'Cancelar' : 'Cerrar' }}
                    </button>
                    <button v-if="$can('creation_groups.enroll') && !isHistoricalYear" type="button" @click="saveStudents" :disabled="savingStudents" class="px-5 py-2 rounded-xl btn-inst text-xs font-black uppercase tracking-wider cursor-pointer disabled:opacity-50">
                        Guardar Integrantes
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
