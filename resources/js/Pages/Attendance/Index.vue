<script setup>
import { ref, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'

const props = defineProps({
    sections: Array,
    activeYear: Object,
    schoolYears: { type: Array, default: () => [] },
})

const gradeLevelId = ref('')
const selectedYearId = ref(props.activeYear?.id)

const levels = computed(() => {
    const uniqueLevels = []
    const levelIds = new Set()
    
    props.sections.forEach(s => {
        if (s.grade_level && !levelIds.has(s.grade_level.id)) {
            uniqueLevels.push(s.grade_level)
            levelIds.add(s.grade_level.id)
        }
    })
    
    return uniqueLevels.sort((a, b) => a.order_num - b.order_num)
})

const activeLapse = computed(() => props.activeYear?.lapses?.find(l => l.status === 'open') || props.activeYear?.lapses?.[0])

const filteredSections = computed(() => {
    let result = props.sections
    if (gradeLevelId.value) {
        result = result.filter(s => s.grade_level?.id == gradeLevelId.value)
    }
    return result.sort((a, b) => a.name.localeCompare(b.name))
})

function changeYear() {
    router.get('/attendance', { school_year_id: selectedYearId.value })
}
</script>

<template>
    <AppLayout
        title="Pase de Asistencia"
        subtitle="Seleccione una sección para registrar la asistencia diaria"
    >
        <div class="space-y-5 max-w-7xl mx-auto">
            <!-- Filter Bar -->
            <div class="card-modern rounded-2xl p-4 flex flex-wrap items-end justify-end gap-3">
                <div class="flex flex-wrap items-end gap-3 w-full sm:w-auto">
                    <!-- Year Selector -->
                    <div class="flex flex-col gap-1 min-w-[190px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Año Escolar</label>
                        <div class="relative">
                            <select 
                                v-model="selectedYearId" 
                                @change="changeYear"
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option v-for="year in schoolYears" :key="year.id" :value="year.id">
                                    {{ year.name }} {{ year.is_active ? '— (Año Actual)' : '' }}
                                </option>
                            </select>
                            <i class="fas fa-calendar-alt absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>

                    <!-- Level Selector -->
                    <div class="flex flex-col gap-1 min-w-[190px]">
                        <label class="text-[10px] font-bold text-muted uppercase tracking-wider ml-1">Filtrar por Nivel</label>
                        <div class="relative">
                            <select 
                                v-model="gradeLevelId" 
                                class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-3.5 py-2.5 text-main text-xs font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer"
                            >
                                <option value="">Todos los Niveles</option>
                                <option v-for="lvl in levels" :key="lvl.id" :value="lvl.id">{{ lvl.name }}</option>
                            </select>
                            <i class="fas fa-filter absolute right-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none text-xs"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Warnings -->
            <div v-if="!activeYear" class="card-modern rounded-2xl bg-[var(--status-warning-soft)] border border-[#FFC107]/30 p-5">
                <div class="flex items-center gap-3 text-[var(--status-warning-text)]">
                    <i class="fas fa-exclamation-circle text-xl"></i>
                    <p class="font-bold text-sm">No hay un año escolar activo configurado.</p>
                </div>
            </div>

            <!-- Sections Grid -->
            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <div
                    v-for="(item, index) in filteredSections"
                    :key="index"
                    class="card-modern card-kpi card-kpi-success rounded-2xl p-5 flex flex-col justify-between group"
                >
                    <div>
                        <div class="flex items-start justify-between mb-3.5">
                            <div class="w-10 h-10 kpi-icon-success rounded-xl flex items-center justify-center text-lg">
                                <i class="fas fa-clipboard-user"></i>
                            </div>
                            <span class="px-2.5 py-1 rounded-lg bg-[var(--ui-bg-subtle)] text-muted text-[10px] font-bold uppercase tracking-wider border border-[var(--ui-border)]">
                                {{ item.grade_level?.name }}
                            </span>
                        </div>
                        
                        <h3 class="text-base font-extrabold text-main group-hover:text-inst transition-colors leading-tight">
                            {{ item.subject.name }}
                        </h3>
                        <p class="text-xs font-semibold text-muted mt-1 uppercase tracking-wider">Sección {{ item.name }}</p>
                    </div>
                    
                    <div class="h-px bg-[var(--ui-border-subtle)] w-full my-4"></div>

                    <div class="flex items-center gap-2.5 mt-auto">
                        <Link
                            :href="`/attendance/${item.id}?subject_id=${item.subject.id}`"
                            class="flex-1 flex items-center justify-center gap-2 py-2.5 btn-inst text-xs font-bold uppercase tracking-wider rounded-xl"
                        >
                            <i class="fas fa-check-double text-xs"></i>
                            Pasar Lista
                        </Link>
                        <Link
                            v-if="activeLapse"
                            :href="`/attendance/history/${item.id}/${item.subject.id}/${activeLapse.id}`"
                            class="w-10 h-10 flex items-center justify-center bg-[var(--ui-bg-subtle)] text-muted hover:text-inst rounded-xl border border-[var(--ui-border)] transition-all"
                            title="Ver Historial"
                        >
                            <i class="fas fa-history"></i>
                        </Link>
                    </div>
                </div>
            </div>
            
            <!-- Empty State -->
            <div v-if="activeYear && filteredSections.length === 0" class="card-modern rounded-2xl p-12 text-center">
                <div class="w-16 h-16 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-2xl flex items-center justify-center mx-auto mb-4 text-muted">
                    <i class="fas fa-search text-2xl"></i>
                </div>
                <h3 class="text-lg font-bold text-main">No se encontraron resultados</h3>
                <p class="text-muted text-sm mt-1">Intenta ajustar los filtros de nivel o año escolar.</p>
            </div>
        </div>
    </AppLayout>
</template>
