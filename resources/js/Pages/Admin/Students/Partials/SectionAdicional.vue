<script setup>
import { ref, watch } from 'vue'

const props = defineProps({
    form: { type: Object, required: true },
})

const livesWithOptions = ['Madre', 'Padre', 'Otros']
const religionOptions = [
    'Católica',
    'Evangélica',
    'Testigo de Jehová',
    'Adventista',
    'Mormona',
    'Otra religión',
    'Ninguna / No profesa',
]
const yearOptions = ['1° Año', '2° Año', '3° Año', '4° Año', '5° Año']
const kinshipOptions = ['HERMANO(A)', 'PRIMO(A)', 'SOBRINO(A)', 'OTRO']

const selectedRelativeYears = ref([])
const selectedRelativeKinship = ref('')

// Sincroniza si viene un valor previo desde borrador o edición
watch(
    () => props.form.profile.relatives_in_school_detail,
    (val) => {
        if (!val) {
            selectedRelativeYears.value = []
            selectedRelativeKinship.value = ''
            return
        }
        const [yearsPart, kinshipPart] = String(val).split('—').map(s => s.trim())
        if (yearsPart) {
            selectedRelativeYears.value = yearOptions.filter(y => yearsPart.includes(y.toUpperCase()) || yearsPart.includes(y))
        }
        if (kinshipPart && kinshipOptions.includes(kinshipPart.toUpperCase())) {
            selectedRelativeKinship.value = kinshipPart.toUpperCase()
        }
    },
    { immediate: true }
)

function syncRelativesDetail() {
    const parts = []
    if (selectedRelativeYears.value.length > 0) {
        parts.push(selectedRelativeYears.value.join(', ').toUpperCase())
    }
    if (selectedRelativeKinship.value) {
        parts.push(selectedRelativeKinship.value.toUpperCase())
    }
    props.form.profile.relatives_in_school_detail = parts.join(' — ')
}

function toggleRelativeYear(year) {
    const idx = selectedRelativeYears.value.indexOf(year)
    if (idx > -1) {
        selectedRelativeYears.value.splice(idx, 1)
    } else {
        selectedRelativeYears.value.push(year)
    }
    syncRelativesDetail()
}

function toggleLivesWith(opt) {
    if (!Array.isArray(props.form.profile.lives_with)) {
        props.form.profile.lives_with = []
    }
    const idx = props.form.profile.lives_with.indexOf(opt)
    if (idx > -1) {
        props.form.profile.lives_with.splice(idx, 1)
    } else {
        props.form.profile.lives_with.push(opt)
    }
}

function setInterestGroup(idx, val) {
    if (!Array.isArray(props.form.profile.interest_groups)) {
        props.form.profile.interest_groups = []
    }
    props.form.profile.interest_groups[idx] = (val || '').toUpperCase()
}
</script>

<template>
    <div class="space-y-6">
        <!-- Encabezado de Sección -->
        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-xl font-black text-slate-800 flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-primary-100 text-primary-600 flex items-center justify-center text-sm font-black">3</span>
                Información Adicional y Entorno Familiar
            </h3>
            <p class="text-xs text-slate-400 font-bold mt-1 ml-10">
                Convivencia, economía familiar, actividades educativas y vínculos institucionales
            </p>
        </div>

        <!-- BLOQUE 1: Convivencia y Economía Familiar -->
        <div class="bg-white border-2 border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm space-y-5">
            <h4 class="text-xs font-black text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-3 flex items-center gap-2">
                <i class="fas fa-users text-primary-500"></i> 1. Convivencia y Economía Familiar
            </h4>

            <!-- Vive Con (Selección múltiple) -->
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    ¿Con quién vive el estudiante? (Seleccione todos los que apliquen)
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label
                        v-for="opt in livesWithOptions"
                        :key="opt"
                        class="p-4 rounded-2xl border-2 cursor-pointer flex items-center justify-between transition-all select-none"
                        :class="form.profile.lives_with?.includes(opt) ? 'bg-primary-50/60 border-primary-400 text-primary-900 shadow-sm' : 'bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100'"
                    >
                        <div class="flex items-center gap-3">
                            <i :class="opt === 'Madre' ? 'fa-female' : opt === 'Padre' ? 'fa-male' : 'fa-users'" class="fas text-primary-500"></i>
                            <span class="text-sm font-black">{{ opt }}</span>
                        </div>
                        <input
                            type="checkbox"
                            :checked="form.profile.lives_with?.includes(opt)"
                            @change="toggleLivesWith(opt)"
                            class="w-5 h-5 rounded-lg border-2 border-slate-300 text-primary-600 focus:ring-0 cursor-pointer"
                        />
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                        N.º de Personas del Grupo Familiar
                    </label>
                    <input
                        v-model.number="form.profile.family_group_count"
                        type="number"
                        min="1"
                        max="30"
                        placeholder="EJ: 4"
                        class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all"
                    />
                </div>

                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                        Personas que Aportan Económicamente
                    </label>
                    <input
                        v-model.number="form.profile.economic_contributors_count"
                        type="number"
                        min="0"
                        max="50"
                        placeholder="EJ: 2"
                        class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all"
                    />
                </div>

                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                        Religión o Creencia
                    </label>
                    <select
                        v-model="form.profile.religion"
                        class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-sm font-bold focus:border-primary-400 focus:bg-white focus:ring-0 outline-none transition-all cursor-pointer"
                    >
                        <option value="">Seleccione religión o creencia...</option>
                        <option v-for="r in religionOptions" :key="r" :value="r">{{ r }}</option>
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    ¿De quién recibe apoyo para actividades escolares?
                </label>
                <input
                    v-model="form.profile.homework_support_person"
                    @input="form.profile.homework_support_person = ($event.target.value || '').toUpperCase()"
                    type="text"
                    placeholder="EJ: MADRE, PADRE, HERMANO MAYOR, TÍA..."
                    class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-xs font-bold uppercase focus:border-primary-400 focus:bg-white outline-none transition-all"
                />
            </div>
        </div>

        <!-- BLOQUE 2: Actividades, Intereses y Recursos Educativos -->
        <div class="bg-white border-2 border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm space-y-5">
            <h4 class="text-xs font-black text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-3 flex items-center gap-2">
                <i class="fas fa-futbol text-indigo-500"></i> 2. Actividades, Intereses y Recursos Educativos
            </h4>

            <!-- Actividades Extraescolares -->
            <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h5 class="text-sm font-black text-slate-800">Actividades Extraescolares</h5>
                        <p class="text-xs text-slate-400 font-bold">¿Practica deportes, música u otra actividad fuera de clases?</p>
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button
                            type="button"
                            @click="form.profile.extracurricular_activities = true"
                            :class="form.profile.extracurricular_activities ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                            class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all"
                        >
                            Sí
                        </button>
                        <button
                            type="button"
                            @click="form.profile.extracurricular_activities = false; form.profile.extracurricular_activities_detail = ''; form.profile.extracurricular_has_certificate = false"
                            :class="!form.profile.extracurricular_activities ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-100'"
                            class="px-5 py-2 rounded-xl text-xs font-black uppercase tracking-wider transition-all"
                        >
                            No
                        </button>
                    </div>
                </div>

                <transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
                    <div v-if="form.profile.extracurricular_activities" class="pt-3 border-t border-slate-200/80 space-y-3">
                        <div>
                            <label class="text-[11px] font-black text-indigo-600 uppercase tracking-wider ml-1">
                                ¿Cuál actividad practica? <span class="text-red-500">*</span>
                            </label>
                            <input
                                v-model="form.profile.extracurricular_activities_detail"
                                @input="form.profile.extracurricular_activities_detail = ($event.target.value || '').toUpperCase()"
                                type="text"
                                placeholder="EJ: BÉISBOL MENOR, DANZAS TRADICIONALES, SISTEMA DE ORQUESTAS..."
                                class="w-full mt-1.5 bg-white border-2 border-indigo-200 rounded-2xl px-4 py-2.5 text-slate-800 text-sm font-bold focus:border-indigo-400 outline-none transition-all uppercase"
                            />
                            <p v-if="form.errors['profile.extracurricular_activities_detail']" class="text-xs text-red-500 font-bold ml-1 mt-1">
                                {{ form.errors['profile.extracurricular_activities_detail'] }}
                            </p>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-600">¿Presenta Constancia?</span>
                            <div class="flex gap-1.5">
                                <button type="button" @click="form.profile.extracurricular_has_certificate = true" :class="form.profile.extracurricular_has_certificate ? 'bg-indigo-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3.5 py-1 rounded-xl text-xs font-black uppercase">Sí</button>
                                <button type="button" @click="form.profile.extracurricular_has_certificate = false" :class="!form.profile.extracurricular_has_certificate ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3.5 py-1 rounded-xl text-xs font-black uppercase">No</button>
                            </div>
                        </div>
                    </div>
                </transition>
            </div>

            <!-- Grupos de interés (1, 2, 3) -->
            <div class="space-y-2">
                <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                    ¿Qué grupo(s) de interés desea integrar? (Hasta 3 opciones)
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input
                        v-for="idx in [0, 1, 2]"
                        :key="idx"
                        :value="(form.profile.interest_groups || [])[idx] || ''"
                        @input="setInterestGroup(idx, $event.target.value)"
                        type="text"
                        :placeholder="`Opción ${idx + 1} (Ej: Deporte, Danza...)`"
                        class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-2.5 text-slate-800 text-xs font-bold uppercase focus:border-primary-400 focus:bg-white outline-none transition-all"
                    />
                </div>
            </div>

            <!-- Posee Canaima & Usa Comedor Escolar (50% / 50%) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center font-black shrink-0">
                            <i class="fas fa-laptop"></i>
                        </div>
                        <div>
                            <h5 class="text-sm font-black text-slate-800">Posee Canaima</h5>
                            <p class="text-[11px] text-slate-400 font-bold">Portátil o tablet educativa</p>
                        </div>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="form.profile.has_canaima = true"
                            :class="form.profile.has_canaima ? 'bg-sky-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                        >
                            Sí
                        </button>
                        <button
                            type="button"
                            @click="form.profile.has_canaima = false"
                            :class="!form.profile.has_canaima ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                        >
                            No
                        </button>
                    </div>
                </div>

                <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-black shrink-0">
                            <i class="fas fa-utensils"></i>
                        </div>
                        <div>
                            <h5 class="text-sm font-black text-slate-800">Usa el Comedor Escolar</h5>
                            <p class="text-[11px] text-slate-400 font-bold">Programa de alimentación escolar (PAE)</p>
                        </div>
                    </div>
                    <div class="flex gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="form.profile.uses_canteen = true"
                            :class="form.profile.uses_canteen ? 'bg-emerald-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                        >
                            Sí
                        </button>
                        <button
                            type="button"
                            @click="form.profile.uses_canteen = false"
                            :class="!form.profile.uses_canteen ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                        >
                            No
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- BLOQUE 3: Trayectoria, Vínculos e Identidad Cultural -->
        <div class="bg-white border-2 border-slate-100 rounded-3xl p-5 sm:p-6 shadow-sm space-y-5">
            <h4 class="text-xs font-black text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-3 flex items-center gap-2">
                <i class="fas fa-school text-amber-500"></i> 3. Trayectoria, Vínculos e Identidad Cultural
            </h4>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Familiares en la institución (Opción A guiada, por defecto No) -->
                <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h5 class="text-xs font-black text-slate-800 uppercase">¿Hay familiares estudiando en la institución?</h5>
                            <p class="text-[11px] text-slate-400 font-bold">Hermanos, primos u otros familiares activos</p>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="form.profile.has_relatives_in_school = true"
                                :class="form.profile.has_relatives_in_school ? 'bg-primary-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                            >
                                Sí
                            </button>
                            <button
                                type="button"
                                @click="form.profile.has_relatives_in_school = false; selectedRelativeYears = []; selectedRelativeKinship = ''; form.profile.relatives_in_school_detail = ''"
                                :class="!form.profile.has_relatives_in_school ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                            >
                                No
                            </button>
                        </div>
                    </div>

                    <transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-1" enter-to-class="opacity-100 translate-y-0">
                        <div v-if="form.profile.has_relatives_in_school" class="pt-3 border-t border-slate-200/80 space-y-3">
                            <div class="space-y-1.5">
                                <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Año(s) que cursa(n)</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="yr in yearOptions"
                                        :key="yr"
                                        type="button"
                                        @click="toggleRelativeYear(yr)"
                                        :class="selectedRelativeYears.includes(yr) ? 'bg-primary-600 text-white border-primary-600' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-100'"
                                        class="px-3 py-1.5 rounded-xl border text-[11px] font-black uppercase transition-all"
                                    >
                                        {{ yr }}
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-1">
                                <span class="text-[10px] font-black text-slate-500 uppercase tracking-wider">Parentesco</span>
                                <select
                                    v-model="selectedRelativeKinship"
                                    @change="syncRelativesDetail"
                                    class="w-full bg-white border-2 border-slate-200 rounded-xl px-3.5 py-2 text-slate-800 text-xs font-bold uppercase outline-none focus:border-primary-400 cursor-pointer"
                                >
                                    <option value="">Seleccione parentesco...</option>
                                    <option v-for="k in kinshipOptions" :key="k" :value="k">{{ k }}</option>
                                </select>
                            </div>
                        </div>
                    </transition>
                </div>

                <!-- Viene de aula integrada (por defecto No) -->
                <div class="bg-slate-50/70 border border-slate-200/80 rounded-2xl p-4 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h5 class="text-xs font-black text-slate-800 uppercase">¿Viene de aula integrada?</h5>
                            <p class="text-[11px] text-slate-400 font-bold">Educación especial o apoyo psicopedagógico previo</p>
                        </div>
                        <div class="flex gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="form.profile.from_integrated_classroom = true"
                                :class="form.profile.from_integrated_classroom ? 'bg-amber-600 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                            >
                                Sí
                            </button>
                            <button
                                type="button"
                                @click="form.profile.from_integrated_classroom = false; form.profile.integrated_classroom_reason = ''"
                                :class="!form.profile.from_integrated_classroom ? 'bg-slate-800 text-white shadow-sm' : 'bg-white text-slate-600 border border-slate-200'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black uppercase transition-all"
                            >
                                No
                            </button>
                        </div>
                    </div>

                    <transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0 -translate-y-1" enter-to-class="opacity-100 translate-y-0">
                        <div v-if="form.profile.from_integrated_classroom" class="pt-3 border-t border-slate-200/80 space-y-1">
                            <span class="text-[10px] font-black text-amber-700 uppercase tracking-wider">Motivo</span>
                            <input
                                v-model="form.profile.integrated_classroom_reason"
                                @input="form.profile.integrated_classroom_reason = ($event.target.value || '').toUpperCase()"
                                type="text"
                                placeholder="INDIQUE EL MOTIVO"
                                class="w-full bg-white border-2 border-amber-200 rounded-xl px-3.5 py-2 text-slate-800 text-xs font-bold uppercase outline-none focus:border-amber-400"
                            />
                        </div>
                    </transition>
                </div>
            </div>

            <!-- Comunidad Indígena -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-end pt-2 border-t border-slate-100">
                <div class="space-y-1.5">
                    <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                        Comunidad Indígena a la que pertenece (Si aplica)
                    </label>
                    <input
                        v-model="form.profile.indigenous_community"
                        @input="form.profile.indigenous_community = ($event.target.value || '').toUpperCase()"
                        type="text"
                        placeholder="Opcional"
                        class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-3 text-slate-800 text-xs font-bold uppercase focus:border-primary-400 focus:bg-white outline-none transition-all"
                    />
                </div>

                <div class="flex items-center justify-between bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-2.5 h-[46px]">
                    <span class="text-xs font-black text-slate-600 uppercase">¿Tiene Cédula Indígena?</span>
                    <div class="flex gap-1.5 shrink-0">
                        <button type="button" @click="form.profile.has_indigenous_id = true" :class="form.profile.has_indigenous_id ? 'bg-primary-600 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3.5 py-1 rounded-xl text-xs font-black uppercase transition-all">Sí</button>
                        <button type="button" @click="form.profile.has_indigenous_id = false" :class="!form.profile.has_indigenous_id ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 border border-slate-200'" class="px-3.5 py-1 rounded-xl text-xs font-black uppercase transition-all">No</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
