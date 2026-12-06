<script setup>
import { ref, computed, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import Modal from '@/Components/UI/Modal.vue'

const props = defineProps({
    show: { type: Boolean, default: false },
    gradeLevelId: { type: [Number, String, null], default: null },
    gradeLevelName: { type: String, default: '' },
})

const emit = defineEmits(['close', 'enrolled'])

const loading = ref(false)
const committing = ref(false)
const errorMessage = ref('')
const keepPreviousSection = ref(true)
const isFirstYear = ref(true)
const totalEligible = ref(0)
const sections = ref([])
const unassigned = ref([])

async function fetchPreview() {
    if (!props.gradeLevelId) return
    loading.value = true
    errorMessage.value = ''

    try {
        const { data } = await axios.post('/admin/enrollments/auto-preview', {
            grade_level_id: Number(props.gradeLevelId),
            keep_previous_section: keepPreviousSection.value,
        })
        isFirstYear.value = Boolean(data.is_first_year)
        totalEligible.value = data.total_eligible || 0
        sections.value = data.sections || []
        unassigned.value = data.unassigned || []
    } catch (e) {
        errorMessage.value = e.response?.data?.message || 'No se pudo generar la simulación de matrícula.'
    } finally {
        loading.value = false
    }
}

watch(() => [props.show, props.gradeLevelId], ([isOpen]) => {
    if (isOpen && props.gradeLevelId) {
        fetchPreview()
    }
})

function sectionStats(sec) {
    const assigned = sec.assigned || []
    const assignedM = assigned.filter(s => s.gender === 'M').length
    const assignedF = assigned.filter(s => s.gender !== 'M').length
    const totalM = (sec.existing_male || 0) + assignedM
    const totalF = (sec.existing_female || 0) + assignedF
    const total = (sec.existing_total || 0) + assigned.length
    const pctM = total > 0 ? Math.round((totalM / total) * 100) : 0
    const pctF = total > 0 ? 100 - pctM : 0

    const communitiesMap = {}
    for (const st of assigned) {
        const label = st.community_name || 'Sin comunidad'
        communitiesMap[label] = (communitiesMap[label] || 0) + 1
    }
    const communities = Object.entries(communitiesMap)
        .map(([name, count]) => ({ name, count }))
        .sort((a, b) => b.count - a.count)

    return { total, totalM, totalF, pctM, pctF, communities }
}

function moveStudent(student, fromSectionId, toSectionId) {
    const targetId = Number(toSectionId)
    if (!targetId || targetId === Number(fromSectionId)) return

    const targetSec = sections.value.find(s => Number(s.id) === targetId)
    if (!targetSec) return

    const targetTotal = (targetSec.existing_total || 0) + (targetSec.assigned?.length || 0)
    if (targetTotal >= targetSec.capacity) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'warning',
            title: `La sección ${targetSec.name} alcanzó su capacidad máxima (${targetSec.capacity}).`,
            showConfirmButton: false,
            timer: 3000,
        })
        return
    }

    if (fromSectionId) {
        const sourceSec = sections.value.find(s => Number(s.id) === Number(fromSectionId))
        if (sourceSec) {
            sourceSec.assigned = sourceSec.assigned.filter(s => s.id !== student.id)
        }
    } else {
        unassigned.value = unassigned.value.filter(s => s.id !== student.id)
    }

    targetSec.assigned.push({ ...student, reason: 'Ajuste manual' })
}

const totalToEnroll = computed(() =>
    sections.value.reduce((acc, s) => acc + (s.assigned?.length || 0), 0)
)

async function confirmCommit() {
    const assignments = []
    for (const sec of sections.value) {
        for (const st of (sec.assigned || [])) {
            assignments.push({
                student_id: st.id,
                section_id: sec.id,
            })
        }
    }

    if (assignments.length === 0) return

    committing.value = true
    errorMessage.value = ''

    try {
        const { data } = await axios.post('/admin/enrollments/auto-commit', { assignments })
        emit('enrolled', data)
        emit('close')
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: data.message || `Se matricularon ${data.enrolled_count} estudiante(s).`,
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
        })
    } catch (e) {
        errorMessage.value = e.response?.data?.message || 'Ocurrió un error al guardar la matriculación.'
    } finally {
        committing.value = false
    }
}
</script>

<template>
    <Modal :show="show" @close="emit('close')" maxWidth="6xl">
        <div class="p-5 sm:p-8 space-y-6 max-h-[90vh] overflow-y-auto">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-lg font-black text-slate-800 flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-primary-600 text-white flex items-center justify-center text-sm shadow-sm">
                            <i class="fas fa-magic"></i>
                        </span>
                        Matriculación Automática — {{ gradeLevelName }}
                    </h3>
                    <p class="text-xs text-slate-400 font-bold mt-1">
                        Distribución equilibrada por paridad de sexo (M/F) y cercanía por comunidad/parroquia. Puedes reasignar manualmente antes de confirmar.
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        @click="fetchPreview"
                        :disabled="loading"
                        class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-black uppercase tracking-wider transition-all flex items-center gap-1.5"
                    >
                        <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i> Recalcular
                    </button>
                    <button
                        type="button"
                        @click="emit('close')"
                        class="w-9 h-9 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center transition-colors"
                    >
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
            </div>

            <!-- Opción de continuidad para 2do-5to Año -->
            <div v-if="!isFirstYear && !loading" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-black text-slate-800">Continuidad de sección para estudiantes promovidos</p>
                    <p class="text-[11px] text-slate-500 font-bold">Mantiene a los alumnos regulares en la misma letra de sección del año anterior (si hay cupo)</p>
                </div>
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input
                        v-model="keepPreviousSection"
                        @change="fetchPreview"
                        type="checkbox"
                        class="rounded border-slate-300 text-primary-600 focus:ring-primary-500"
                    />
                    <span class="text-xs font-black text-slate-700 uppercase">Mantener sección anterior</span>
                </label>
            </div>

            <p v-if="errorMessage" class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700">
                {{ errorMessage }}
            </p>

            <!-- Loading -->
            <div v-if="loading" class="py-16 text-center space-y-3">
                <i class="fas fa-circle-notch fa-spin text-3xl text-primary-600"></i>
                <p class="text-xs font-black text-slate-500 uppercase tracking-wider">Calculando distribución óptima...</p>
            </div>

            <!-- Empty state -->
            <div v-else-if="sections.length === 0" class="py-12 text-center space-y-2">
                <i class="fas fa-exclamation-triangle text-3xl text-amber-500"></i>
                <p class="text-sm font-black text-slate-700">No hay secciones creadas para {{ gradeLevelName }} en el año activo.</p>
            </div>

            <div v-else-if="totalEligible === 0" class="py-12 text-center space-y-2">
                <i class="fas fa-check-circle text-3xl text-emerald-500"></i>
                <p class="text-sm font-black text-slate-700">Todos los estudiantes elegibles de {{ gradeLevelName }} ya están matriculados.</p>
            </div>

            <!-- Tablero interactivo por secciones -->
            <template v-else>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div
                        v-for="sec in sections"
                        :key="sec.id"
                        class="bg-white border-2 border-slate-200/80 rounded-3xl overflow-hidden flex flex-col shadow-sm"
                    >
                        <!-- Cabecera de sección con métricas en vivo -->
                        <div class="p-4 sm:p-5 bg-slate-50/80 border-b border-slate-200/80 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-primary-600 text-white flex items-center justify-center font-black text-sm">
                                        {{ sec.name }}
                                    </span>
                                    <div>
                                        <h4 class="text-sm font-black text-slate-800 uppercase">Sección {{ sec.name }}</h4>
                                        <p class="text-[11px] font-bold text-slate-500">
                                            {{ sec.existing_total }} previos + {{ sec.assigned.length }} nuevos
                                        </p>
                                    </div>
                                </div>

                                <div class="text-right">
                                    <span
                                        class="px-2.5 py-1 rounded-xl text-xs font-black"
                                        :class="sectionStats(sec).total >= sec.capacity ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
                                    >
                                        {{ sectionStats(sec).total }} / {{ sec.capacity }} cupos
                                    </span>
                                </div>
                            </div>

                            <!-- Barra de ocupación + Paridad M/F -->
                            <div class="space-y-1.5">
                                <div class="w-full h-2 rounded-full bg-slate-200 overflow-hidden">
                                    <div
                                        class="h-full bg-primary-600 transition-all duration-300"
                                        :style="{ width: `${Math.min(100, (sectionStats(sec).total / Math.max(1, sec.capacity)) * 100)}%` }"
                                    ></div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-black">
                                    <span class="text-blue-600">
                                        <i class="fas fa-mars mr-1"></i> {{ sectionStats(sec).totalM }} Masculino ({{ sectionStats(sec).pctM }}%)
                                    </span>
                                    <span class="text-pink-600">
                                        <i class="fas fa-venus mr-1"></i> {{ sectionStats(sec).totalF }} Femenino ({{ sectionStats(sec).pctF }}%)
                                    </span>
                                </div>
                            </div>

                            <!-- Chips de comunidades agrupadas -->
                            <div v-if="sectionStats(sec).communities.length > 0" class="flex flex-wrap gap-1.5 pt-1">
                                <span
                                    v-for="com in sectionStats(sec).communities"
                                    :key="com.name"
                                    class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-100 text-[10px] font-black"
                                >
                                    {{ com.name }} ({{ com.count }})
                                </span>
                            </div>
                        </div>

                        <!-- Lista de estudiantes propuestos -->
                        <div class="p-3 sm:p-4 space-y-2 max-h-72 overflow-y-auto flex-1">
                            <p v-if="sec.assigned.length === 0" class="text-xs text-slate-400 font-bold text-center py-6">
                                Sin estudiantes nuevos asignados en esta sección.
                            </p>

                            <div
                                v-for="st in sec.assigned"
                                :key="st.id"
                                class="p-2.5 rounded-2xl bg-slate-50/70 border border-slate-200/80 flex items-center justify-between gap-2"
                            >
                                <div class="min-w-0 flex items-center gap-2.5">
                                    <span
                                        class="w-7 h-7 rounded-lg flex items-center justify-center text-xs font-black shrink-0"
                                        :class="st.gender === 'M' ? 'bg-blue-100 text-blue-700' : 'bg-pink-100 text-pink-700'"
                                    >
                                        {{ st.gender === 'M' ? 'M' : 'F' }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-slate-800 uppercase truncate">{{ st.full_name }}</p>
                                        <p class="text-[10px] font-bold text-slate-500 truncate">
                                            {{ st.community_name }} · <span class="text-primary-600">{{ st.reason }}</span>
                                        </p>
                                    </div>
                                </div>

                                <select
                                    :value="sec.id"
                                    @change="moveStudent(st, sec.id, $event.target.value)"
                                    class="bg-white border border-slate-200 rounded-xl px-2 py-1 text-[11px] font-black text-slate-700 outline-none shrink-0 cursor-pointer"
                                    title="Mover estudiante a otra sección"
                                >
                                    <option v-for="opt in sections" :key="opt.id" :value="opt.id">
                                        Sec. {{ opt.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bandeja de sin cupo -->
                <div v-if="unassigned.length > 0" class="p-4 rounded-2xl bg-amber-50 border border-amber-200 space-y-3">
                    <div class="flex items-center gap-2 text-amber-800">
                        <i class="fas fa-exclamation-circle"></i>
                        <h4 class="text-xs font-black uppercase">Sin cupo disponible ({{ unassigned.length }})</h4>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                        <div
                            v-for="st in unassigned"
                            :key="st.id"
                            class="p-2.5 rounded-xl bg-white border border-amber-200 flex items-center justify-between gap-2"
                        >
                            <div class="min-w-0">
                                <p class="text-xs font-black text-slate-800 uppercase truncate">{{ st.full_name }}</p>
                                <p class="text-[10px] font-bold text-slate-500">{{ st.gender }} · {{ st.community_name }}</p>
                            </div>
                            <select
                                value=""
                                @change="moveStudent(st, null, $event.target.value)"
                                class="bg-slate-50 border border-slate-200 rounded-xl px-2 py-1 text-[11px] font-black text-slate-700 outline-none"
                            >
                                <option value="" disabled>Asignar...</option>
                                <option v-for="opt in sections" :key="opt.id" :value="opt.id">
                                    Sec. {{ opt.name }}
                                </option>
                            </select>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Footer -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-4 border-t border-slate-100">
                <p class="text-xs font-bold text-slate-500">
                    Listos para matricular: <span class="font-black text-slate-800">{{ totalToEnroll }}</span> estudiante(s)
                </p>
                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-black uppercase tracking-wider transition-all"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        @click="confirmCommit"
                        :disabled="committing || loading || totalToEnroll === 0"
                        class="px-6 py-2.5 btn-inst rounded-xl text-xs font-black uppercase tracking-wider disabled:opacity-50 flex items-center gap-2 cursor-pointer"
                    >
                        <i v-if="committing" class="fas fa-circle-notch fa-spin"></i>
                        <i v-else class="fas fa-check-double"></i>
                        Confirmar Matriculación
                    </button>
                </div>
            </div>
        </div>
    </Modal>
</template>
