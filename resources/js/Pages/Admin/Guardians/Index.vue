<script setup>
import { ref, watch, computed } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import GuardianEditModal from './Partials/GuardianEditModal.vue'

const props = defineProps({
    guardians: { type: Object, required: true },
    filters: { type: Object, default: () => ({ search: '', role: 'all', sort: 'last_name', direction: 'asc' }) },
    stats: { type: Object, default: () => ({ total: 0, guardians: 0, mothers: 0, fathers: 0 }) },
})

const search = ref(props.filters.search || '')
const roleFilter = ref(props.filters.role || 'all')

// Acordeones colapsados por defecto en móvil para priorizar el listado
const showMobileStats = ref(false)
const showMobileFilters = ref(false)

const roleTabs = [
    { id: 'all', label: 'Todos' },
    { id: 'guardian', label: 'Rep. Legales' },
    { id: 'mother', label: 'Madres' },
    { id: 'father', label: 'Padres' },
]

const activeFilterLabel = computed(() => {
    const parts = []
    if (roleFilter.value !== 'all') {
        const tab = roleTabs.find((t) => t.id === roleFilter.value)
        if (tab) parts.push(tab.label)
    }
    if (search.value?.trim()) {
        parts.push(`"${search.value.trim()}"`)
    }
    return parts.join(' · ')
})

const doSearch = () => {
    router.get('/admin/guardians', {
        search: search.value?.trim() || undefined,
        role: roleFilter.value !== 'all' ? roleFilter.value : undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    })
}

let searchTimeout = null
watch(search, () => {
    if (searchTimeout) clearTimeout(searchTimeout)
    searchTimeout = setTimeout(doSearch, 400)
})

const setRoleFilter = (role) => {
    roleFilter.value = role
    doSearch()
}

const showEditModal = ref(false)
const editingGuardian = ref(null)

const openEdit = (guardian) => {
    editingGuardian.value = guardian
    showEditModal.value = true
}

const onGuardianUpdated = () => {
    router.reload({ only: ['guardians', 'stats'], preserveScroll: true })
}
</script>

<template>
    <AppLayout
        title="Padres y Representantes"
        subtitle="Directorio centralizado de madres, padres y representantes legales registrados"
    >
        <div class="space-y-5 max-w-7xl mx-auto pb-10">
            <!-- KPIs rápidos: acordeón compacto en móvil, grid completo en escritorio -->
            <div class="md:hidden glass-card rounded-2xl border border-slate-200/80 overflow-hidden">
                <button
                    type="button"
                    @click="showMobileStats = !showMobileStats"
                    class="w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-left"
                >
                    <div class="flex items-center gap-2 min-w-0 flex-wrap">
                        <span class="text-[10px] font-black uppercase tracking-wider text-slate-500">Resumen</span>
                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-800 text-[11px] font-black">{{ stats.total }}</span>
                        <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-black">Rep: {{ stats.guardians }}</span>
                        <span class="px-2 py-0.5 rounded-lg bg-pink-50 text-pink-700 text-[10px] font-black">M: {{ stats.mothers }}</span>
                        <span class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-black">P: {{ stats.fathers }}</span>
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
                        <div class="grid grid-cols-2 gap-2.5 px-3.5 pb-3.5 pt-1 border-t border-slate-100">
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-slate-400">Total Registrados</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ stats.total }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-emerald-600">Rep. Legales</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ stats.guardians }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-pink-600">Madres</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ stats.mothers }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50/80 p-2.5 border border-slate-200/70">
                                <p class="text-[9px] font-black uppercase tracking-wider text-blue-600">Padres</p>
                                <p class="text-lg font-black text-slate-800 mt-0.5">{{ stats.fathers }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hidden md:grid md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="glass-card rounded-2xl p-4 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Registrados</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.total }}</p>
                </div>
                <div class="glass-card rounded-2xl p-4 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-600">Rep. Legales</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.guardians }}</p>
                </div>
                <div class="glass-card rounded-2xl p-4 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-pink-600">Madres</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.mothers }}</p>
                </div>
                <div class="glass-card rounded-2xl p-4 border border-slate-200/80">
                    <p class="text-[10px] font-black uppercase tracking-wider text-blue-600">Padres</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ stats.fathers }}</p>
                </div>
            </div>

            <!-- Barra de búsqueda y filtros: acordeón en móvil, siempre visible en escritorio -->
            <div class="glass-card rounded-2xl md:rounded-3xl p-3.5 sm:p-5 border border-slate-200/80">
                <button
                    type="button"
                    @click="showMobileFilters = !showMobileFilters"
                    class="md:hidden w-full flex items-center justify-between gap-2 text-left"
                >
                    <div class="flex items-center gap-2 min-w-0">
                        <i class="fas fa-sliders-h text-xs text-primary-600"></i>
                        <span class="text-xs font-black uppercase tracking-wider text-slate-700">Buscar y filtrar</span>
                        <span
                            v-if="activeFilterLabel"
                            class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 border border-primary-200 text-[10px] font-black truncate max-w-[160px]"
                        >
                            {{ activeFilterLabel }}
                        </span>
                    </div>
                    <i
                        class="fas fa-chevron-down text-xs text-slate-400 transition-transform duration-300 shrink-0"
                        :class="{ 'rotate-180': showMobileFilters }"
                    ></i>
                </button>

                <div
                    class="grid transition-all duration-300 ease-in-out md:grid-rows-[1fr] md:opacity-100"
                    :class="showMobileFilters ? 'grid-rows-[1fr] opacity-100 mt-3 md:mt-0' : 'grid-rows-[0fr] opacity-0 mt-0'"
                >
                    <div class="overflow-hidden">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 pt-1 md:pt-0">
                            <div class="relative flex-1">
                                <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <input
                                    v-model="search"
                                    type="text"
                                    placeholder="Buscar por cédula, nombre, apellido, teléfono o correo..."
                                    class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl pl-10 pr-4 py-2.5 text-xs font-bold text-slate-800 focus:border-primary-400 focus:bg-white outline-none"
                                />
                            </div>

                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="tab in roleTabs"
                                    :key="tab.id"
                                    type="button"
                                    @click="setRoleFilter(tab.id)"
                                    :class="roleFilter === tab.id ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                                    class="px-3.5 py-2 rounded-xl text-[11px] font-black uppercase tracking-wider transition-all"
                                >
                                    {{ tab.label }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Listado -->
            <div v-if="guardians.data.length === 0" class="glass-card rounded-3xl p-14 text-center">
                <i class="fas fa-users text-3xl text-slate-300 mb-3"></i>
                <p class="text-sm font-black text-slate-600">No se encontraron padres ni representantes con ese criterio.</p>
            </div>

            <div v-else class="space-y-3">
                <div
                    v-for="g in guardians.data"
                    :key="g.id"
                    class="bg-white p-2.5 sm:p-3 rounded-2xl shadow-sm border-2 border-slate-100 hover:border-slate-300 transition-all flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 lg:gap-4"
                >
                    <div class="flex items-start sm:items-center gap-3 sm:gap-4 min-w-0 flex-1">
                        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-primary-50 text-primary-600 border border-primary-100 flex items-center justify-center font-black text-sm sm:text-base shrink-0">
                            {{ g.last_name?.charAt(0) || 'R' }}
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700 text-xs font-black uppercase">
                                    {{ g.cedula }}
                                </span>
                                <h3 class="text-sm sm:text-base font-black text-slate-800 uppercase truncate">
                                    {{ g.last_name }}, {{ g.first_name }}
                                </h3>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-bold text-slate-500">
                                <span v-if="g.phone"><i class="fas fa-mobile-alt mr-1 opacity-60"></i>{{ g.phone }}</span>
                                <span v-if="g.email" class="truncate max-w-full"><i class="fas fa-envelope mr-1 opacity-60"></i>{{ g.email }}</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span v-if="g.students_count > 0" class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-black uppercase">
                                    Rep. Legal ({{ g.students_count }})
                                </span>
                                <span v-if="g.mother_students_count > 0" class="px-2 py-0.5 rounded-lg bg-pink-50 text-pink-700 border border-pink-200 text-[10px] font-black uppercase">
                                    Madre ({{ g.mother_students_count }})
                                </span>
                                <span v-if="g.father_students_count > 0" class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-[10px] font-black uppercase">
                                    Padre ({{ g.father_students_count }})
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Botones (mismo estilo compacto que el Directorio) -->
                    <div class="flex items-center justify-end gap-2 bg-slate-50 p-1.5 rounded-xl border border-slate-100 shrink-0 self-end lg:self-center">
                        <button
                            v-if="$can('students.create') || $can('students.edit')"
                            type="button"
                            @click="openEdit(g)"
                            class="w-9 h-9 rounded-lg bg-white text-slate-500 hover:text-primary-600 hover:bg-primary-50 hover:border-primary-200 hover:shadow-sm transition-all border border-slate-200 flex items-center justify-center cursor-pointer"
                            title="Editar Datos"
                        >
                            <i class="fas fa-pen text-[11px]"></i>
                        </button>
                        <Link
                            :href="`/admin/guardians/${g.id}`"
                            class="w-9 h-9 rounded-lg bg-white text-slate-500 hover:text-primary-600 hover:bg-primary-50 hover:border-primary-200 hover:shadow-sm transition-all border border-slate-200 flex items-center justify-center"
                            title="Ver Perfil y Estudiantes Vinculados"
                        >
                            <i class="fas fa-folder-open text-[11px]"></i>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Paginación -->
            <div v-if="guardians.links && guardians.links.length > 3" class="flex flex-wrap justify-center gap-1.5 pt-2">
                <Link
                    v-for="(link, i) in guardians.links"
                    :key="i"
                    :href="link.url || '#'"
                    preserve-scroll
                    class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all"
                    :class="[
                        link.active ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50',
                        !link.url ? 'opacity-40 pointer-events-none' : ''
                    ]"
                    v-html="link.label.replace(/pagination\.previous|previous/i, '&laquo;').replace(/pagination\.next|next/i, '&raquo;')"
                />
            </div>
        </div>

        <GuardianEditModal
            :show="showEditModal"
            :guardian="editingGuardian"
            @close="showEditModal = false"
            @updated="onGuardianUpdated"
        />
    </AppLayout>
</template>
