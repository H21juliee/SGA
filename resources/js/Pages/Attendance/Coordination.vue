<script setup>
import AppLayout from '@/Components/Layout/AppLayout.vue'
import CoordinationAttendancePanel from './Partials/CoordinationAttendancePanel.vue'

defineProps({
    activeYear: { type: Object, default: null },
    schoolYears: { type: Array, default: () => [] },
    coordinationData: { type: Object, default: null },
})
</script>

<template>
    <AppLayout
        title="Control de Asistencias"
        subtitle="Supervisión diaria por fecha de carga y consolidado por lapso"
    >
        <div class="space-y-5 max-w-7xl mx-auto">
            <CoordinationAttendancePanel
                v-if="activeYear && coordinationData"
                :coordination-data="coordinationData"
                :active-year="activeYear"
                :school-years="schoolYears"
            />

            <div v-else class="card-modern rounded-2xl py-16 px-6 text-center">
                <div class="w-16 h-16 bg-slate-100 dark:bg-slate-800 text-muted rounded-2xl flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-calendar-times text-2xl"></i>
                </div>
                <h3 class="text-sm font-black text-main uppercase tracking-wide">Sin año escolar disponible</h3>
                <p class="text-xs text-muted mt-1 max-w-md mx-auto">
                    No hay un año escolar activo o registrado para consultar las asistencias.
                </p>
            </div>
        </div>
    </AppLayout>
</template>
