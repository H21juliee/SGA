<script setup>
const props = defineProps({
    form: { type: Object, required: true },
})

const problemsList = [
    'Comercio de drogas',
    'Consumo de drogas',
    'Inseguridad',
    'Falta de cooperación estudiantil',
    'Bullying',
    'Deserción Escolar',
    'Mal trato por parte de los docentes hacia los estudiantes',
    'Infraestructura',
    'Falta de apoyo de la madre y padre, representante o responsable',
]

function toggleProblem(item) {
    if (!Array.isArray(props.form.profile.school_problems)) {
        props.form.profile.school_problems = []
    }
    const idx = props.form.profile.school_problems.indexOf(item)
    if (idx > -1) {
        props.form.profile.school_problems.splice(idx, 1)
    } else if (props.form.profile.school_problems.length < 4) {
        props.form.profile.school_problems.push(item)
    }
}
</script>

<template>
    <div class="space-y-6 animate-fade-in">
        <!-- Encabezado de Sección -->
        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-xl font-black text-slate-800 flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-primary-100 text-primary-600 flex items-center justify-center text-sm font-black">6</span>
                Problemas en el Liceo y Observaciones
            </h3>
            <p class="text-xs text-slate-400 font-bold mt-1 ml-10">
                Percepción del representante sobre problemáticas institucionales y observaciones de interés
            </p>
        </div>

        <!-- 4 principales problemas en el Liceo -->
        <div class="bg-white border-2 border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <h4 class="text-xs font-black text-slate-700 uppercase tracking-wider">
                        <i class="fas fa-exclamation-triangle mr-1.5 text-amber-500"></i>
                        ¿Cuáles son los cuatro (4) principales problemas que consideras son los más comunes en el Liceo?
                    </h4>
                    <p class="text-[11px] text-slate-400 font-bold mt-0.5">
                        Seleccione hasta 4 opciones ({{ (form.profile.school_problems || []).length }} / 4 seleccionadas)
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <label
                    v-for="item in problemsList"
                    :key="item"
                    class="p-3.5 rounded-2xl border-2 cursor-pointer flex items-center justify-between gap-2 transition-all select-none"
                    :class="(form.profile.school_problems || []).includes(item)
                        ? 'bg-amber-50 border-amber-400 text-amber-900 shadow-sm'
                        : ((form.profile.school_problems || []).length >= 4 ? 'bg-slate-50 border-slate-200 text-slate-400 opacity-60 cursor-not-allowed' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100')"
                >
                    <span class="text-xs font-bold leading-snug">{{ item }}</span>
                    <input
                        type="checkbox"
                        :checked="(form.profile.school_problems || []).includes(item)"
                        :disabled="!(form.profile.school_problems || []).includes(item) && (form.profile.school_problems || []).length >= 4"
                        @change="toggleProblem(item)"
                        class="w-4 h-4 rounded-md border-2 border-slate-300 text-amber-600 focus:ring-0 shrink-0 cursor-pointer"
                    />
                </label>
            </div>

            <div class="space-y-1.5 pt-2">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    Otros problemas (Opcional)
                </label>
                <input
                    v-model="form.profile.school_problems_other"
                    @input="form.profile.school_problems_other = ($event.target.value || '').toUpperCase()"
                    type="text"
                    placeholder="ESPECIFIQUE SI DESEA AGREGAR OTRO PROBLEMA..."
                    class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-2.5 text-slate-800 text-xs font-bold uppercase outline-none focus:border-primary-400 focus:bg-white transition-all"
                />
            </div>
        </div>

        <!-- Otros datos y/u observaciones de interés -->
        <div class="bg-white border-2 border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm space-y-2">
            <label class="text-xs font-black text-slate-700 uppercase tracking-wider flex items-center gap-2">
                <i class="fas fa-comment-alt text-primary-500"></i>
                Otros Datos y/u Observaciones de Interés
            </label>
            <textarea
                v-model="form.profile.observations"
                @input="form.profile.observations = ($event.target.value || '').toUpperCase()"
                rows="3"
                placeholder="AGREGUE OBSERVACIONES ADICIONALES RELEVANTES PARA LA INSCRIPCIÓN..."
                class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-xs font-bold uppercase outline-none focus:border-primary-400 focus:bg-white transition-all resize-none"
            ></textarea>
        </div>
    </div>
</template>
