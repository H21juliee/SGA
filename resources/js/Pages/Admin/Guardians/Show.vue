<script setup>
import { ref } from 'vue'
import { Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import GuardianEditModal from './Partials/GuardianEditModal.vue'

const props = defineProps({
    guardian: { type: Object, required: true },
    linkedStudents: { type: Array, default: () => [] },
})

const showEditModal = ref(false)

const onUpdated = () => {
    router.reload({ preserveScroll: true })
}
</script>

<template>
    <AppLayout
        :title="`${guardian.last_name}, ${guardian.first_name}`"
        :subtitle="`Ficha de Padre / Representante · ${guardian.cedula}`"
    >
        <div class="space-y-6 max-w-6xl mx-auto pb-12">
            <!-- Barra superior -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link
                    href="/admin/guardians"
                    class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-black uppercase tracking-wider transition-all flex items-center gap-2"
                >
                    <i class="fas fa-arrow-left"></i> Volver al Directorio
                </Link>

                <button
                    v-if="$can('students.create') || $can('students.edit')"
                    type="button"
                    @click="showEditModal = true"
                    class="px-5 py-2.5 btn-inst rounded-xl text-xs font-black uppercase tracking-wider flex items-center gap-2 cursor-pointer"
                >
                    <i class="fas fa-pen"></i> Editar Datos
                </button>
            </div>

            <!-- Tarjeta principal -->
            <div class="glass-card rounded-3xl p-6 sm:p-8 border border-slate-200/80 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 pb-5">
                    <div class="flex items-center gap-4">
                        <div class="w-16 h-16 rounded-2xl bg-primary-600 text-white flex items-center justify-center font-black text-2xl shadow-lg shadow-primary-600/20">
                            {{ guardian.last_name?.charAt(0) || 'R' }}
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-lg bg-primary-50 text-primary-700 text-xs font-black uppercase">
                                    {{ guardian.cedula }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-600 text-xs font-black uppercase">
                                    {{ guardian.nationality === 'E' ? 'Extranjera' : 'Venezolana' }}
                                </span>
                            </div>
                            <h2 class="text-xl font-black text-slate-800 uppercase mt-1">
                                {{ guardian.last_name }}, {{ guardian.first_name }}
                            </h2>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <span v-if="guardian.students_count > 0" class="px-3 py-1 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-black uppercase">
                            Rep. Legal ({{ guardian.students_count }})
                        </span>
                        <span v-if="guardian.mother_students_count > 0" class="px-3 py-1 rounded-xl bg-pink-50 text-pink-700 border border-pink-200 text-xs font-black uppercase">
                            Madre ({{ guardian.mother_students_count }})
                        </span>
                        <span v-if="guardian.father_students_count > 0" class="px-3 py-1 rounded-xl bg-blue-50 text-blue-700 border border-blue-200 text-xs font-black uppercase">
                            Padre ({{ guardian.father_students_count }})
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 text-xs">
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Fecha de Nacimiento</span>
                        <span class="font-bold text-slate-800">{{ guardian.birth_date ? String(guardian.birth_date).split('T')[0] : '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Lugar de Nacimiento</span>
                        <span class="font-bold text-slate-800">{{ guardian.full_birth_place || guardian.birth_place || '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Parentesco Registrado</span>
                        <span class="font-bold text-slate-800">{{ guardian.relationship || '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Nivel de Instrucción</span>
                        <span class="font-bold text-slate-800">{{ guardian.education_level || '—' }} {{ guardian.education_status ? `(${guardian.education_status})` : '' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Situación Laboral</span>
                        <span class="font-bold text-slate-800">{{ guardian.is_working ? `Trabaja (${guardian.work_sector || 'N/E'} - ${guardian.work_type || 'N/E'})` : 'No trabaja' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Profesión u Ocupación</span>
                        <span class="font-bold text-slate-800">{{ guardian.occupation || '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Teléfono Móvil</span>
                        <span class="font-bold text-slate-800">{{ guardian.phone || '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Teléfono Fijo</span>
                        <span class="font-bold text-slate-800">{{ guardian.phone_home || '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Correo Electrónico</span>
                        <span class="font-bold text-slate-800">{{ guardian.email || '—' }}</span>
                    </div>
                    <div>
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Condición de Salud</span>
                        <span class="font-bold" :class="guardian.has_health_condition ? 'text-rose-600' : 'text-slate-800'">
                            {{ guardian.has_health_condition ? (guardian.health_condition_detail || 'Sí presenta') : 'Ninguna reportada' }}
                        </span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-slate-400 font-bold block text-[10px] uppercase">Dirección de Habitación</span>
                        <span class="font-bold text-slate-800">{{ guardian.full_address || guardian.address || '—' }}</span>
                    </div>
                </div>
            </div>

            <!-- Estudiantes asociados -->
            <div class="glass-card rounded-3xl p-6 sm:p-8 border border-slate-200/80 space-y-4">
                <h3 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-user-graduate text-primary-600"></i>
                    Estudiantes Vinculados ({{ linkedStudents.length }})
                </h3>

                <div v-if="linkedStudents.length === 0" class="text-xs text-slate-400 font-bold py-4">
                    No hay estudiantes vinculados actualmente a este registro.
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <Link
                        v-for="st in linkedStudents"
                        :key="st.id"
                        :href="`/admin/students/${st.id}`"
                        class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/80 hover:border-primary-400 transition-all flex items-center justify-between gap-3 group"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-black text-slate-800 uppercase truncate group-hover:text-primary-600 transition-colors">
                                {{ st.full_name }}
                            </p>
                            <p class="text-xs font-bold text-slate-500 mt-0.5">
                                {{ st.cedula || 'Sin cédula' }} · {{ st.roles.join(' / ') }}
                            </p>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-slate-400 group-hover:text-primary-600"></i>
                    </Link>
                </div>
            </div>
        </div>

        <GuardianEditModal
            :show="showEditModal"
            :guardian="guardian"
            @close="showEditModal = false"
            @updated="onUpdated"
        />
    </AppLayout>
</template>
