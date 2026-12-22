<template>
    <AppLayout
        title="Planificación de Carga Académica"
        subtitle="Asigna docentes a las materias por sección"
    >
        <div class="space-y-6">
            <!-- Top Bar: Mode Switch + School Year Filter -->
            <div v-if="isHistoricalYear" class="flex items-center gap-3 p-3.5 rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 text-xs font-semibold text-[var(--status-warning-text)]">
                <i class="fas fa-lock"></i>
                <span>Período histórico o cerrado: la carga académica se muestra en modo de solo lectura.</span>
            </div>
            <div class="glass-card rounded-2xl p-4 sm:p-5 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="inline-flex p-1 rounded-2xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] self-start">
                    <button
                        v-if="!isCoordinator"
                        type="button"
                        @click="viewMode = 'teacher'"
                        :class="viewMode === 'teacher' ? 'bg-[#003399] text-white shadow-sm dark:bg-[#7BA8FF] dark:text-slate-900' : 'text-muted hover:text-main'"
                        class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer flex items-center gap-2"
                    >
                        <i class="fas fa-chalkboard-teacher"></i>
                        Por Docente (Rápido)
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'section'"
                        :class="viewMode === 'section' ? 'bg-[#003399] text-white shadow-sm dark:bg-[#7BA8FF] dark:text-slate-900' : 'text-muted hover:text-main'"
                        class="px-4 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all cursor-pointer flex items-center gap-2"
                    >
                        <i class="fas fa-layer-group"></i>
                        Por Sección
                    </button>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 w-full lg:w-auto">
                    <div v-if="viewMode === 'teacher'" class="w-full sm:w-72">
                        <label class="block text-[11px] font-bold text-muted uppercase tracking-wider mb-1">
                            Docente a Asignar
                            <span v-if="selectedTeacherId" class="ml-1 text-[#003399] dark:text-[#7BA8FF]">
                                ({{ teacherHoursMap[selectedTeacherId] || 0 }}h/sem)
                            </span>
                        </label>
                        <SearchableSelect
                            v-model="selectedTeacherId"
                            :options="teachersOptions"
                            placeholder="Seleccione un docente..."
                        />
                    </div>

                    <div class="w-full sm:w-60">
                        <label class="block text-[10px] font-black text-muted uppercase tracking-wider ml-1 mb-1">Año Escolar</label>
                        <div class="relative">
                            <select
                                v-model="schoolYearId"
                                @change="loadData"
                                :disabled="isCoordinator"
                                class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl pl-3.5 pr-9 py-2.5 text-xs font-bold text-main focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer disabled:opacity-75 disabled:cursor-not-allowed"
                            >
                                <option v-if="!isCoordinator" value="">Seleccione un año...</option>
                                <option v-for="year in years" :key="year.id" :value="year.id">
                                    {{ year.name }} {{ year.is_active ? '— (Actual)' : '' }}
                                </option>
                            </select>
                            <i class="fas absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs" :class="isCoordinator ? 'fa-lock' : 'fa-chevron-down'"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MODO 1: POR DOCENTE (MATRIZ RÁPIDA MATERIAS x SECCIONES) -->
            <div v-if="tree.length > 0 && viewMode === 'teacher'" class="space-y-4">
                <div v-if="!selectedTeacherId" class="glass-card rounded-2xl p-10 text-center text-sm font-bold text-muted">
                    Selecciona un docente arriba para asignarle materias en varias secciones y años con un solo clic.
                </div>

                <div v-else-if="(selectedTeacher?.grade_level_ids || []).length === 0" class="glass-card rounded-2xl p-8 text-center border-2 border-amber-300/70 bg-amber-50/40 dark:bg-amber-950/20">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-2xl bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-300 flex items-center justify-center text-xl">
                        <i class="fas fa-user-lock"></i>
                    </div>
                    <p class="text-sm font-extrabold text-main">Docente sin años académicos asignados</p>
                    <p class="text-xs font-medium text-muted mt-1 max-w-md mx-auto">
                        {{ selectedTeacher?.name }} aún no tiene años asignados en su perfil. Dirección debe habilitar sus años en el módulo de Usuarios antes de asignarle carga académica.
                    </p>
                </div>

                <div v-else-if="teacherAllowedGrades.length === 0" class="glass-card rounded-2xl p-8 text-center text-sm font-bold text-muted">
                    No hay secciones configuradas para los años asignados a {{ selectedTeacher?.name }} en este período escolar.
                </div>

                <template v-else>
                    <div v-for="grade in teacherAllowedGrades" :key="'tm-' + grade.id" class="glass-card rounded-2xl overflow-hidden shadow-sm">
                        <button
                            type="button"
                            @click="toggleGrade(grade.id)"
                            class="w-full flex justify-between items-center p-4 sm:p-5 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-800/80 transition-colors border-b border-slate-100 dark:border-slate-800 cursor-pointer"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center font-extrabold text-lg">
                                    {{ grade.name.charAt(0) }}
                                </div>
                                <h3 class="font-bold text-main text-base sm:text-lg">{{ grade.name }}</h3>
                                <span class="px-3 py-1 rounded-full text-xs font-bold" :class="getGradeCompletionClass(grade)">
                                    {{ getGradeAssignedCount(grade) }} / {{ getGradeTotalCount(grade) }} Asignadas
                                </span>
                            </div>
                            <i class="fas fa-chevron-down transition-transform duration-300 text-muted" :class="{'rotate-180': openGrades.includes(grade.id)}"></i>
                        </button>

                        <div
                            class="grid transition-all duration-300 ease-in-out"
                            :class="openGrades.includes(grade.id) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                        >
                            <div class="overflow-hidden">
                                <!-- Vista Móvil (< md): Acordeón compacto por materia -->
                                <div class="md:hidden p-3 space-y-2">
                                    <div
                                        v-for="row in getGradeSubjectMatrix(grade)"
                                        :key="'m-' + row.subject.id"
                                        class="rounded-2xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] overflow-hidden"
                                    >
                                        <button
                                            type="button"
                                            @click="toggleMobileSubject(grade.id, row.subject.id)"
                                            class="w-full flex items-center justify-between gap-2 p-3 text-left hover:bg-slate-100/60 dark:hover:bg-slate-800/60 transition-colors cursor-pointer"
                                        >
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="text-xs font-extrabold text-main truncate">{{ row.subject.name }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-[10px] font-black text-muted tabular-nums shrink-0">
                                                    {{ row.subject.weekly_hours ?? 4 }}h
                                                </span>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span
                                                    v-if="getRowMissingCount(grade, row) > 0"
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60"
                                                >
                                                    {{ getRowMissingCount(grade, row) === 1 ? 'Falta 1 sec.' : `Faltan ${getRowMissingCount(grade, row)} sec.` }}
                                                </span>
                                                <span
                                                    v-else
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60"
                                                >
                                                    Completa
                                                </span>
                                                <i
                                                    class="fas fa-chevron-down text-xs text-muted transition-transform duration-300"
                                                    :class="{ 'rotate-180': isMobileSubjectOpen(grade.id, row.subject.id) }"
                                                ></i>
                                            </div>
                                        </button>

                                        <div
                                            class="grid transition-all duration-300 ease-in-out"
                                            :class="isMobileSubjectOpen(grade.id, row.subject.id) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                        >
                                            <div class="overflow-hidden">
                                                <div class="p-3 pt-2.5 border-t border-[var(--ui-border)] space-y-2.5">
                                                    <div v-if="canAssignLoad" class="flex items-center justify-between gap-2">
                                                        <span class="text-[10px] font-bold uppercase tracking-wider text-muted">Secciones</span>
                                                        <button
                                                            type="button"
                                                            @click="toggleRowForTeacher(grade, row)"
                                                            class="px-2.5 py-1 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all cursor-pointer"
                                                            :class="isRowFullyAssignedToSelected(grade, row)
                                                                ? 'bg-slate-100 dark:bg-slate-800 text-muted border-slate-200 dark:border-slate-700'
                                                                : 'bg-primary-50 text-primary-700 border-primary-200'"
                                                        >
                                                            {{ isRowFullyAssignedToSelected(grade, row) ? 'Quitar todas' : 'Asignar todas' }}
                                                        </button>
                                                    </div>

                                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                                        <button
                                                            v-for="sec in grade.sections"
                                                            :key="'mc-' + sec.id"
                                                            type="button"
                                                            :disabled="!canAssignLoad"
                                                            @click="toggleMatrixCell(sec, row.cells[sec.id])"
                                                            class="px-2.5 py-2 rounded-xl text-[11px] font-black transition-all border cursor-pointer disabled:opacity-50 text-center"
                                                            :class="matrixCellClass(row.cells[sec.id])"
                                                        >
                                                            <span class="block text-[9px] uppercase opacity-75">Sec. {{ sec.name }}</span>
                                                            <span v-if="row.cells[sec.id]?.teacher_id === Number(selectedTeacherId)" class="block mt-0.5">
                                                                <i class="fas fa-check mr-0.5"></i> Asignado
                                                            </span>
                                                            <span v-else-if="!row.cells[sec.id]?.teacher_id" class="block mt-0.5">
                                                                Sin docente
                                                            </span>
                                                            <span v-else class="block mt-0.5 truncate">
                                                                {{ teacherShortName(row.cells[sec.id].teacher_id, row.cells[sec.id].teacher_name) }}
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Vista Escritorio (md+): Tabla matriz -->
                                <div class="hidden md:block p-4 sm:p-5 overflow-x-auto">
                                    <table class="w-full text-left border-collapse">
                                        <thead>
                                            <tr class="border-b border-slate-200 dark:border-slate-700 text-[10px] font-black uppercase tracking-wider text-muted">
                                                <th class="py-2.5 pr-4">Materia</th>
                                                <th v-for="sec in grade.sections" :key="sec.id" class="py-2.5 px-2 text-center">
                                                    Sec. {{ sec.name }}
                                                </th>
                                                <th v-if="canAssignLoad" class="py-2.5 pl-3 text-right">Acción Rápida</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            <tr v-for="row in getGradeSubjectMatrix(grade)" :key="row.subject.id" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                                <td class="py-3 pr-4">
                                                    <div class="flex items-center gap-2">
                                                        <span class="text-xs font-extrabold text-main">{{ row.subject.name }}</span>
                                                        <span class="px-1.5 py-0.5 rounded bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-[10px] font-black text-muted tabular-nums">
                                                            {{ row.subject.weekly_hours ?? 4 }}h
                                                        </span>
                                                    </div>
                                                </td>
                                                <td v-for="sec in grade.sections" :key="sec.id" class="py-2.5 px-1.5 text-center">
                                                    <button
                                                        type="button"
                                                        :disabled="!$can('academic_load.assign')"
                                                        @click="toggleMatrixCell(sec, row.cells[sec.id])"
                                                        class="w-full min-w-[92px] px-2.5 py-1.5 rounded-xl text-[11px] font-black transition-all border cursor-pointer disabled:opacity-50"
                                                        :class="matrixCellClass(row.cells[sec.id])"
                                                        :title="matrixCellTitle(row.cells[sec.id])"
                                                    >
                                                        <template v-if="row.cells[sec.id]?.teacher_id === Number(selectedTeacherId)">
                                                            <i class="fas fa-check mr-1"></i> Asignado
                                                        </template>
                                                        <template v-else-if="!row.cells[sec.id]?.teacher_id">
                                                            Sin docente
                                                        </template>
                                                        <template v-else>
                                                            <span class="truncate block max-w-[110px] mx-auto">{{ teacherShortName(row.cells[sec.id].teacher_id, row.cells[sec.id].teacher_name) }}</span>
                                                        </template>
                                                    </button>
                                                </td>
                                                <td v-if="canAssignLoad" class="py-2.5 pl-3 text-right whitespace-nowrap">
                                                    <button
                                                        type="button"
                                                        @click="toggleRowForTeacher(grade, row)"
                                                        class="px-3 py-1.5 rounded-xl text-[10px] font-black uppercase tracking-wider border transition-all cursor-pointer"
                                                        :class="isRowFullyAssignedToSelected(grade, row)
                                                            ? 'bg-slate-100 dark:bg-slate-800 text-muted border-slate-200 dark:border-slate-700 hover:bg-rose-50 hover:text-rose-600'
                                                            : 'bg-primary-50 text-primary-700 border-primary-200 hover:bg-primary-600 hover:text-white'"
                                                    >
                                                        {{ isRowFullyAssignedToSelected(grade, row) ? 'Quitar todas' : 'Todas' }}
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- MODO 2: POR SECCIÓN (VISTA ACTUAL) -->
            <div v-if="tree.length > 0 && viewMode === 'section'" class="space-y-4">
                <div v-for="grade in tree" :key="grade.id" class="glass-card rounded-2xl overflow-hidden shadow-sm">
                    <!-- Accordion Header (Grade Level) -->
                    <button 
                        @click="toggleGrade(grade.id)"
                        class="w-full flex justify-between items-center p-5 bg-white hover:bg-slate-50 transition-colors border-b border-slate-100"
                    >
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center font-extrabold text-xl">
                                {{ grade.name.charAt(0) }}
                            </div>
                            <h3 class="font-bold text-slate-700 text-lg">{{ grade.name }}</h3>
                            
                            <!-- Progress Badge (Aggregated for all sections in grade) -->
                            <span class="ml-4 px-3 py-1 rounded-full text-xs font-bold" 
                                  :class="getGradeCompletionClass(grade)">
                                {{ getGradeAssignedCount(grade) }} / {{ getGradeTotalCount(grade) }} Asignadas
                            </span>
                        </div>
                        <i class="fas fa-chevron-down transition-transform duration-300" :class="{'rotate-180': openGrades.includes(grade.id)}"></i>
                    </button>

                    <!-- Accordion Body -->
                    <div
                        class="grid transition-all duration-300 ease-in-out"
                        :class="openGrades.includes(grade.id) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                    >
                        <div :class="settledGrades.includes(grade.id) ? 'overflow-visible' : 'overflow-hidden'">
                            <div class="p-5 bg-slate-50/50 space-y-6 border-t border-slate-100">
                        
                        <!-- Sections within Grade Level -->
                        <div v-for="(section, sIndex) in grade.sections" :key="section.id" class="bg-white rounded-2xl p-4 border border-slate-100 shadow-sm relative transition-all" :style="{ zIndex: Math.max(1, 20 - sIndex) }">
                            <!-- Section Accordion Header -->
                            <button @click="toggleSection(section.id)" class="w-full flex justify-between items-center bg-white hover:opacity-80 transition-opacity cursor-pointer">
                                <h4 class="font-bold text-slate-800 text-md flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg bg-primary-50 text-primary-600 flex items-center justify-center text-sm font-bold shadow-sm">
                                        {{ section.name }}
                                    </div>
                                    Sección {{ section.name }}
                                </h4>
                                <div class="flex items-center gap-4">
                                    <span class="px-3 py-1 rounded-full text-xs font-bold" :class="getSectionCompletionClass(section)">
                                        {{ getSectionAssignedCount(section) }} / {{ section.subjects.length }}
                                    </span>
                                    <div class="w-6 h-6 flex items-center justify-center rounded-full bg-slate-50 text-slate-400">
                                        <i class="fas fa-chevron-down transition-transform duration-300" :class="{'rotate-180': openSections.includes(section.id)}"></i>
                                    </div>
                                </div>
                            </button>
                            
                            <!-- Subjects Grid -->
                            <div
                                class="grid transition-all duration-300 ease-in-out"
                                :class="openSections.includes(section.id) ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                            >
                                <div :class="settledSections.includes(section.id) ? 'overflow-visible' : 'overflow-hidden'">
                                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 mt-5 pt-5 border-t border-slate-100">
                                        <div
                                            v-for="(subject, index) in section.subjects"
                                            :key="subject.id"
                                            class="rounded-xl p-4 flex flex-col justify-between transition-all hover:shadow-md relative"
                                            :class="!subject.is_creation_group && !subject.teacher_id
                                                ? 'bg-rose-50/70 dark:bg-rose-950/25 border-2 border-rose-400 dark:border-rose-500/70 hover:border-rose-500'
                                                : 'bg-slate-50 dark:bg-slate-800/60 border border-slate-100 dark:border-slate-700 hover:border-primary-200 hover:bg-white'"
                                            :style="{ zIndex: Math.max(1, 25 - index) }"
                                        >
                                            <div class="mb-3">
                                                <div class="font-bold text-slate-700 dark:text-slate-100 flex items-center justify-between gap-2 text-sm">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <i
                                                            class="fas fa-book shrink-0"
                                                            :class="!subject.is_creation_group && !subject.teacher_id ? 'text-rose-500' : 'text-primary-400'"
                                                        ></i>
                                                        <span class="truncate">{{ subject.name }}</span>
                                                    </span>
                                                    <div class="flex items-center gap-1.5 shrink-0">
                                                        <span
                                                            v-if="!subject.is_creation_group && !subject.teacher_id"
                                                            class="px-2 py-0.5 rounded-lg bg-rose-100 dark:bg-rose-900/60 border border-rose-300 dark:border-rose-700 text-[10px] font-black text-rose-700 dark:text-rose-200 uppercase"
                                                        >
                                                            Sin docente
                                                        </span>
                                                        <span class="px-2 py-0.5 rounded-lg bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[10px] font-black text-slate-500 dark:text-slate-300 tabular-nums">
                                                            {{ subject.weekly_hours ?? 4 }}h/sem
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <div>
                                                <template v-if="subject.is_creation_group">
                                                    <div class="p-2.5 rounded-xl bg-primary-50/70 border border-primary-100 flex items-center justify-between gap-2">
                                                        <span class="text-[11px] font-bold text-primary-700">
                                                            Gestionado por Grupos de Creación
                                                        </span>
                                                        <Link href="/admin/creation-groups" class="px-2.5 py-1 rounded-lg bg-white border border-primary-200 text-[10px] font-black text-primary-700 hover:bg-primary-600 hover:text-white transition-colors shrink-0">
                                                            Configurar
                                                        </Link>
                                                    </div>
                                                </template>
                                                <template v-else>
                                                    <label class="block text-xs font-bold text-slate-500 mb-1">Docente Asignado</label>
                                                    <div v-if="canAssignLoad" class="flex gap-2">
                                                        <div class="flex-1">
                                                            <SearchableSelect
                                                                :modelValue="subject.teacher_id"
                                                                :options="getTeachersOptionsForGrade(grade.id, subject.teacher_id)"
                                                                placeholder="Sin asignar"
                                                                @update:modelValue="handleTeacherChange(section, subject, $event)"
                                                            />
                                                        </div>
                                                    </div>
                                                    <div
                                                        v-else
                                                        class="w-full rounded-xl px-3.5 py-2.5 text-xs font-bold border flex items-center gap-2"
                                                        :class="subject.teacher_id
                                                            ? 'bg-[var(--ui-bg-subtle)] border-[var(--ui-border)] text-main'
                                                            : 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-200 dark:border-rose-800/50 text-rose-600 dark:text-rose-300'"
                                                    >
                                                        <i class="fas text-[11px]" :class="subject.teacher_id ? 'fa-user-check text-primary-500' : 'fa-user-slash'"></i>
                                                        <span class="truncate">{{ getAssignedTeacherName(subject.teacher_id) }}</span>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div v-if="tree.length === 0 && schoolYearId" class="glass-card rounded-2xl p-12 text-center text-slate-500">
                <div class="text-4xl mb-4 text-slate-300"><i class="fas fa-folder-open"></i></div>
                <p>No hay secciones configuradas para este año escolar.</p>
            </div>
            <div v-else-if="tree.length === 0" class="glass-card rounded-2xl p-12 text-center text-slate-500">
                <div class="text-4xl mb-4 text-slate-300"><i class="fas fa-calendar-alt"></i></div>
                <p>Seleccione un año escolar para gestionar la carga académica.</p>
            </div>
        </div>
    </AppLayout>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import SearchableSelect from '@/Components/UI/SearchableSelect.vue'
import Swal from 'sweetalert2'

const props = defineProps({
    tree: { type: Array, default: () => [] },
    years: { type: Array, default: () => [] },
    teachers: { type: Array, default: () => [] },
    isCoordinator: { type: Boolean, default: false },
    filters: { type: Object, default: () => ({}) },
})

const viewMode = ref(props.isCoordinator ? 'section' : 'teacher')
const selectedTeacherId = ref(props.teachers[0]?.id || null)
const schoolYearId = ref(props.filters.school_year_id || '')
const selectedYear = computed(() => (props.years || []).find(y => Number(y.id) === Number(schoolYearId.value)) || null)
const isHistoricalYear = computed(() => Boolean(selectedYear.value && (!selectedYear.value.is_active || selectedYear.value.is_closed)))
const page = usePage()
const canAssignLoad = computed(() => {
    const perms = page.props.auth?.permissions || []
    return perms.includes('academic_load.assign') && !isHistoricalYear.value
})
const openGrades = ref([])
const openSections = ref([]) // IDs de secciones expandidas
const openMobileSubjects = ref([])
const settledGrades = ref([])
const settledSections = ref([])

function toggleAnimated(openList, settledList, id) {
    const index = openList.value.indexOf(id)
    if (index > -1) {
        settledList.value = settledList.value.filter(x => x !== id)
        openList.value.splice(index, 1)
    } else {
        openList.value.push(id)
        setTimeout(() => {
            if (openList.value.includes(id) && !settledList.value.includes(id)) {
                settledList.value.push(id)
            }
        }, 320)
    }
}

function toggleSection(id) {
    toggleAnimated(openSections, settledSections, id)
}

const teacherHoursMap = computed(() => {
    const map = {}
    for (const grade of props.tree || []) {
        for (const section of grade.sections || []) {
            for (const sub of section.subjects || []) {
                if (sub.teacher_id) {
                    map[sub.teacher_id] = (map[sub.teacher_id] || 0) + (Number(sub.weekly_hours) || 4)
                }
            }
        }
    }
    return map
})

const teachersOptions = computed(() => {
    // FIX: SearchableSelect requires 'value' and 'label' properties, not 'id' and 'name'
    return props.teachers.map(t => {
        const hrs = teacherHoursMap.value[t.id] || 0
        return { value: t.id, label: hrs > 0 ? `${t.name} (${hrs}h/sem)` : t.name }
    })
})

function getAssignedTeacherName(teacherId) {
    if (!teacherId) return 'Sin asignar'
    const teacher = props.teachers.find(t => Number(t.id) === Number(teacherId))
    return teacher?.name || 'Sin asignar'
}

const selectedTeacher = computed(() =>
    props.teachers.find(t => Number(t.id) === Number(selectedTeacherId.value)) || null
)

const teacherAllowedGrades = computed(() => {
    if (!selectedTeacher.value) return []
    const allowedIds = (selectedTeacher.value.grade_level_ids || []).map(Number)
    if (allowedIds.length === 0) return []
    return props.tree.filter(g => allowedIds.includes(Number(g.id)))
})

function getTeachersOptionsForGrade(gradeId, currentTeacherId = null) {
    const targetGradeId = Number(gradeId)
    return props.teachers
        .filter(t => {
            const allowedIds = (t.grade_level_ids || []).map(Number)
            return allowedIds.includes(targetGradeId) || (currentTeacherId && Number(t.id) === Number(currentTeacherId))
        })
        .map(t => {
            const hrs = teacherHoursMap.value[t.id] || 0
            return { value: t.id, label: hrs > 0 ? `${t.name} (${hrs}h/sem)` : t.name }
        })
}

function loadData() {
    router.get('/admin/academic-loads', { 
        school_year_id: schoolYearId.value
    }, { preserveState: true })
}

function toggleGrade(id) {
    toggleAnimated(openGrades, settledGrades, id)
}

function toggleMobileSubject(gradeId, subjectId) {
    const key = `${gradeId}-${subjectId}`
    const idx = openMobileSubjects.value.indexOf(key)
    if (idx > -1) {
        openMobileSubjects.value.splice(idx, 1)
    } else {
        openMobileSubjects.value.push(key)
    }
}

function isMobileSubjectOpen(gradeId, subjectId) {
    return openMobileSubjects.value.includes(`${gradeId}-${subjectId}`)
}

function getRowMissingCount(grade, row) {
    return (grade.sections || []).filter(sec => !row.cells[sec.id]?.teacher_id).length
}

function getGradeSubjectMatrix(grade) {
    const firstSec = grade.sections?.[0]
    if (!firstSec) return []

    return firstSec.subjects
        .filter(s => !s.is_creation_group)
        .map(sub => {
            const cells = {}
            for (const sec of grade.sections) {
                cells[sec.id] = sec.subjects.find(x => x.id === sub.id) || null
            }
            return { subject: sub, cells }
        })
}

function teacherShortName(teacherId, teacherName = null) {
    const t = props.teachers.find(x => Number(x.id) === Number(teacherId))
    const fullName = t?.name || teacherName
    if (!fullName) return 'Sin asignar'
    const parts = fullName.trim().split(/\s+/)
    return parts.slice(0, 2).join(' ')
}

function matrixCellClass(cell) {
    if (!cell?.teacher_id) {
        return 'bg-rose-50 dark:bg-rose-950/30 border-rose-400 dark:border-rose-500/70 text-rose-700 dark:text-rose-200 hover:bg-rose-100'
    }
    if (Number(cell.teacher_id) === Number(selectedTeacherId.value)) {
        return 'bg-emerald-500/15 border-emerald-500/50 text-emerald-700 dark:text-emerald-300 hover:bg-rose-50 hover:text-rose-600 hover:border-rose-300'
    }
    return 'bg-amber-50 dark:bg-amber-950/30 border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-200 hover:border-primary-400'
}

function matrixCellTitle(cell) {
    if (!cell?.teacher_id) return 'Clic para asignar al docente seleccionado'
    if (Number(cell.teacher_id) === Number(selectedTeacherId.value)) return 'Clic para quitar asignación'
    const t = props.teachers.find(x => Number(x.id) === Number(cell.teacher_id))
    return `Asignado a ${t?.name || cell.teacher_name || 'docente asignado'}. Clic para reasignar.`
}

function toggleMatrixCell(section, cell) {
    if (!cell || !selectedTeacherId.value || !props.teachers.length) return
    const targetTeacherId = Number(selectedTeacherId.value)
    if (Number(cell.teacher_id) === targetTeacherId) {
        assignTeacher(section.id, cell.id, null)
        return
    }
    if (cell.teacher_id) {
        const currentName = teacherShortName(cell.teacher_id, cell.teacher_name)
        Swal.fire({
            title: '¿Reasignar docente?',
            text: `${cell.name} (Sec. ${section.name}) está asignada a ${currentName}. ¿Deseas reasignarla?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, reasignar',
            cancelButtonText: 'Cancelar',
            buttonsStyling: false,
            customClass: {
                popup: 'rounded-3xl border-2 border-slate-100 shadow-2xl',
                title: 'text-xl font-black text-slate-800',
                htmlContainer: 'text-slate-500 font-medium',
                confirmButton: 'px-6 py-3 bg-primary-600 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-primary-500 transition-all mx-2',
                cancelButton: 'px-6 py-3 bg-slate-500 text-white text-[11px] font-black uppercase tracking-widest rounded-2xl shadow-lg hover:bg-slate-400 transition-all mx-2',
            },
        }).then((res) => {
            if (res.isConfirmed) {
                assignTeacher(section.id, cell.id, targetTeacherId)
            }
        })
        return
    }
    assignTeacher(section.id, cell.id, targetTeacherId)
}

function isRowFullyAssignedToSelected(grade, row) {
    const targetId = Number(selectedTeacherId.value)
    return grade.sections.length > 0 && grade.sections.every(sec => Number(row.cells[sec.id]?.teacher_id) === targetId)
}

function toggleRowForTeacher(grade, row) {
    if (!selectedTeacherId.value) return
    const removeAll = isRowFullyAssignedToSelected(grade, row)
    const items = grade.sections.map(sec => ({
        section_id: sec.id,
        subject_id: row.subject.id,
    }))

    router.post('/admin/academic-loads/assign-batch', {
        school_year_id: schoolYearId.value,
        teacher_id: removeAll ? null : Number(selectedTeacherId.value),
        items,
    }, {
        preserveScroll: true,
        preserveState: true,
    })
}

// Section Progress
function getSectionAssignedCount(section) {
    return section.subjects.filter(s => s.teacher_id).length
}

function getSectionCompletionClass(section) {
    const count = getSectionAssignedCount(section)
    const total = section.subjects.length
    if (total === 0) return 'bg-slate-100 text-slate-500'
    if (count === 0) return 'bg-rose-100 text-rose-600'
    if (count < total) return 'bg-amber-100 text-amber-600'
    return 'bg-emerald-100 text-emerald-600'
}

// Grade Progress
function getGradeAssignedCount(grade) {
    return grade.sections.reduce((acc, section) => acc + getSectionAssignedCount(section), 0)
}

function getGradeTotalCount(grade) {
    return grade.sections.reduce((acc, section) => acc + section.subjects.length, 0)
}

function getGradeCompletionClass(grade) {
    const count = getGradeAssignedCount(grade)
    const total = getGradeTotalCount(grade)
    if (total === 0) return 'bg-slate-100 text-slate-500'
    if (count === 0) return 'bg-rose-100 text-rose-600 border border-rose-200'
    if (count < total) return 'bg-amber-100 text-amber-600 border border-amber-200'
    return 'bg-emerald-100 text-emerald-600 border border-emerald-200'
}

function assignTeacher(sectionId, subjectId, teacherId) {
    router.post('/admin/academic-loads/assign', {
        school_year_id: schoolYearId.value,
        section_id: sectionId,
        subject_id: subjectId,
        teacher_id: teacherId || null
    }, {
        preserveScroll: true,
        preserveState: true,
    })
}

function handleTeacherChange(section, subject, newTeacherId) {
    // Si es el mismo, no hacer nada
    if (newTeacherId === subject.teacher_id) return;

    if (!newTeacherId) {
        Swal.fire({
            title: '¿Remover docente?',
            text: `¿Estás seguro de quitar al docente de ${subject.name}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Sí, remover',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                subject.teacher_id = null;
                assignTeacher(section.id, subject.id, null);
            } else {
                revertSearchableSelect(subject);
            }
        });
    } else {
        const teacherName = teachersOptions.value.find(t => t.value === newTeacherId)?.label;
        Swal.fire({
            title: 'Confirmar Asignación',
            html: `¿Asignar a <b>${teacherName}</b> a la materia de <b>${subject.name}</b>?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            confirmButtonText: 'Sí, asignar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                subject.teacher_id = newTeacherId;
                assignTeacher(section.id, subject.id, newTeacherId);
            } else {
                revertSearchableSelect(subject);
            }
        });
    }
}

// Pequeño hack para forzar la reactividad en el hijo si se cancela la alerta
// Dado que el hijo modificó su 'searchQuery' asumiendo que el cambio se aprobaría.
function revertSearchableSelect(subject) {
    const original = subject.teacher_id;
    subject.teacher_id = -1; // Temporal invalido
    setTimeout(() => {
        subject.teacher_id = original;
    }, 10);
}
</script>