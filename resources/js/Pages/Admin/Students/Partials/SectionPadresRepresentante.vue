<script setup>
import { ref, watch } from 'vue'
import SectionRepresentante from './SectionRepresentante.vue'

const props = defineProps({
    form: { type: Object, required: true },
    initialMother: { type: Object, default: null },
    initialFather: { type: Object, default: null },
    initialGuardian: { type: Object, default: null },
    error: String,
})

const emit = defineEmits(['update:mother', 'update:father', 'update:guardian'])

const motherRef = ref(null)
const fatherRef = ref(null)
const guardianRef = ref(null)

const selectedMother = ref(props.initialMother)
const selectedFather = ref(props.initialFather)
const selectedGuardian = ref(props.initialGuardian)

// Acordeón abierto inicialmente en Madre
const openPanel = ref('mother') // 'mother' | 'father' | 'other'
// Quién asume el rol de Representante Legal: 'mother' | 'father' | 'other'
const legalRepRole = ref('mother')

watch(() => props.initialMother, (val) => { selectedMother.value = val || null }, { immediate: true })
watch(() => props.initialFather, (val) => { selectedFather.value = val || null }, { immediate: true })
watch(() => props.initialGuardian, (val) => { selectedGuardian.value = val || null }, { immediate: true })
watch(() => props.form.guardian_id, (val) => {
    if (val) {
        props.form.clearErrors?.('guardian_id')
    }
})

function setLegalRepRole(role) {
    legalRepRole.value = role
    if (role === 'mother') {
        props.form.guardian_id = props.form.mother_id || null
        selectedGuardian.value = selectedMother.value
        emit('update:guardian', selectedMother.value)
    } else if (role === 'father') {
        props.form.guardian_id = props.form.father_id || null
        selectedGuardian.value = selectedFather.value
        emit('update:guardian', selectedFather.value)
    } else {
        // Ninguno de los progenitores es el representante legal
        if (props.form.guardian_id && (props.form.guardian_id === props.form.mother_id || props.form.guardian_id === props.form.father_id)) {
            props.form.guardian_id = null
            selectedGuardian.value = null
            emit('update:guardian', null)
        }
        openPanel.value = 'other'
    }
}

function onMotherIdChange(id) {
    props.form.mother_id = id
    if (legalRepRole.value === 'mother') {
        props.form.guardian_id = id || null
    }
    if (id && !props.form.father_id) {
        openPanel.value = 'father'
    }
}

function onMotherObjectChange(obj) {
    selectedMother.value = obj
    emit('update:mother', obj)
    if (legalRepRole.value === 'mother') {
        selectedGuardian.value = obj
        emit('update:guardian', obj)
    }
}

function onFatherIdChange(id) {
    props.form.father_id = id
    if (legalRepRole.value === 'father') {
        props.form.guardian_id = id || null
    }
}

function onFatherObjectChange(obj) {
    selectedFather.value = obj
    emit('update:father', obj)
    if (legalRepRole.value === 'father') {
        selectedGuardian.value = obj
        emit('update:guardian', obj)
    }
}

function onOtherGuardianIdChange(id) {
    props.form.guardian_id = id
}

function onOtherGuardianObjectChange(obj) {
    selectedGuardian.value = obj
    emit('update:guardian', obj)
}

function reset() {
    motherRef.value?.reset()
    fatherRef.value?.reset()
    guardianRef.value?.reset()
    selectedMother.value = null
    selectedFather.value = null
    selectedGuardian.value = null
    legalRepRole.value = 'mother'
    openPanel.value = 'mother'
}

defineExpose({ reset })
</script>

<template>
    <div class="space-y-6 animate-fade-in">
        <!-- Encabezado de Sección -->
        <div class="border-b border-slate-100 pb-4">
            <h3 class="text-xl font-black text-slate-800 flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-primary-100 text-primary-600 flex items-center justify-center text-sm font-black">1</span>
                Padres y Representante Legal
            </h3>
            <p class="text-xs text-slate-400 font-bold mt-1 ml-10">
                Registre o busque a la madre y al padre en el sistema e indique quién funge como representante legal ante la institución
            </p>
        </div>

        <!-- 1. DATOS DE LA MADRE -->
        <div class="border-2 rounded-3xl overflow-hidden transition-all" :class="legalRepRole === 'mother' ? 'border-emerald-300 dark:border-emerald-700/60 bg-emerald-50/20 dark:bg-emerald-950/20' : 'border-slate-200 bg-white'">
            <div class="px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70 border-b border-slate-100">
                <button type="button" @click="openPanel = openPanel === 'mother' ? '' : 'mother'" class="flex items-center gap-3 text-left">
                    <span class="w-8 h-8 rounded-xl bg-pink-100 text-pink-600 flex items-center justify-center text-xs font-black shrink-0">
                        <i class="fas fa-female"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                            2.- Datos de la Madre
                            <span v-if="selectedMother" class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-700 text-[10px]">
                                {{ selectedMother.last_name }}, {{ selectedMother.first_name }}
                            </span>
                        </h4>
                        <p class="text-[11px] text-slate-400 font-bold">
                            {{ openPanel === 'mother' ? 'Clic para contraer' : 'Clic para buscar o registrar datos de la madre' }}
                        </p>
                    </div>
                </button>

                <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                    <span class="text-[11px] font-black text-slate-500 uppercase">¿Representante Legal?</span>
                    <div class="flex rounded-xl overflow-hidden border border-slate-200 bg-white">
                        <button
                            type="button"
                            @click="setLegalRepRole('mother')"
                            :class="legalRepRole === 'mother' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="px-3 py-1.5 text-[11px] font-black uppercase transition-colors"
                        >
                            Sí
                        </button>
                        <button
                            type="button"
                            @click="legalRepRole === 'mother' && setLegalRepRole('other')"
                            :class="legalRepRole !== 'mother' ? 'bg-slate-700 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="px-3 py-1.5 text-[11px] font-black uppercase transition-colors"
                        >
                            No
                        </button>
                    </div>
                </div>
            </div>

            <div
                class="grid transition-all duration-300 ease-in-out"
                :class="openPanel === 'mother' ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
            >
                <div class="overflow-hidden">
                    <div class="p-4 sm:p-6">
                        <SectionRepresentante
                            ref="motherRef"
                            :model-value="form.mother_id"
                            :initial-guardian="selectedMother"
                            hide-header
                            default-relationship="MADRE"
                            lock-relationship
                            entity-label="Madre"
                            @update:model-value="onMotherIdChange"
                            @update:guardian="onMotherObjectChange"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. DATOS DEL PADRE -->
        <div class="border-2 rounded-3xl overflow-hidden transition-all" :class="legalRepRole === 'father' ? 'border-emerald-300 dark:border-emerald-700/60 bg-emerald-50/20 dark:bg-emerald-950/20' : 'border-slate-200 bg-white'">
            <div class="px-4 sm:px-6 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70 border-b border-slate-100">
                <button type="button" @click="openPanel = openPanel === 'father' ? '' : 'father'" class="flex items-center gap-3 text-left">
                    <span class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-black shrink-0">
                        <i class="fas fa-male"></i>
                    </span>
                    <div>
                        <h4 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                            3.- Datos del Padre
                            <span v-if="selectedFather" class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-700 text-[10px]">
                                {{ selectedFather.last_name }}, {{ selectedFather.first_name }}
                            </span>
                        </h4>
                        <p class="text-[11px] text-slate-400 font-bold">
                            {{ openPanel === 'father' ? 'Clic para contraer' : 'Clic para buscar o registrar datos del padre' }}
                        </p>
                    </div>
                </button>

                <div class="flex items-center justify-between sm:justify-end gap-2 shrink-0">
                    <span class="text-[11px] font-black text-slate-500 uppercase">¿Representante Legal?</span>
                    <div class="flex rounded-xl overflow-hidden border border-slate-200 bg-white">
                        <button
                            type="button"
                            @click="setLegalRepRole('father')"
                            :class="legalRepRole === 'father' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="px-3 py-1.5 text-[11px] font-black uppercase transition-colors"
                        >
                            Sí
                        </button>
                        <button
                            type="button"
                            @click="legalRepRole === 'father' && setLegalRepRole('other')"
                            :class="legalRepRole !== 'father' ? 'bg-slate-700 text-white' : 'text-slate-600 hover:bg-slate-50'"
                            class="px-3 py-1.5 text-[11px] font-black uppercase transition-colors"
                        >
                            No
                        </button>
                    </div>
                </div>
            </div>

            <div
                class="grid transition-all duration-300 ease-in-out"
                :class="openPanel === 'father' ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
            >
                <div class="overflow-hidden">
                    <div class="p-4 sm:p-6">
                        <SectionRepresentante
                            ref="fatherRef"
                            :model-value="form.father_id"
                            :initial-guardian="selectedFather"
                            hide-header
                            default-relationship="PADRE"
                            lock-relationship
                            entity-label="Padre"
                            @update:model-value="onFatherIdChange"
                            @update:guardian="onFatherObjectChange"
                        />
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. REPRESENTANTE LEGAL (Resumen automático o Formulario de tercero) -->
        <div v-if="legalRepRole !== 'other'" class="bg-emerald-50 dark:bg-emerald-950/40 border-2 border-emerald-200 dark:border-emerald-800/60 rounded-3xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                    <i class="fas fa-user-check"></i>
                </div>
                <div>
                    <p class="text-xs font-black text-emerald-800 dark:text-emerald-300 uppercase tracking-wider">
                        Representante Legal ante la Institución ({{ legalRepRole === 'mother' ? 'Madre' : 'Padre' }})
                    </p>
                    <p v-if="selectedGuardian" class="text-sm font-black text-slate-800 uppercase">
                        {{ selectedGuardian.cedula }} — {{ selectedGuardian.last_name }}, {{ selectedGuardian.first_name }}
                    </p>
                    <p v-else class="text-xs font-bold text-amber-700 dark:text-amber-300">
                        Seleccione o registre arriba a {{ legalRepRole === 'mother' ? 'la madre' : 'el padre' }} para asignarlo automáticamente como representante legal.
                    </p>
                </div>
            </div>
            <button
                type="button"
                @click="setLegalRepRole('other')"
                class="px-3 py-2 bg-white border border-emerald-200 dark:border-emerald-700/60 hover:border-slate-300 dark:hover:bg-slate-800 text-slate-600 rounded-xl text-[11px] font-black uppercase transition-all shrink-0"
            >
                Usar otro representante
            </button>
        </div>

        <div v-else class="border-2 border-amber-200 dark:border-amber-800/60 bg-white rounded-3xl overflow-hidden">
            <div class="px-4 sm:px-6 py-4 bg-amber-50/70 dark:bg-amber-950/30 border-b border-amber-100 dark:border-amber-800/50">
                <h4 class="text-sm font-black text-slate-800 uppercase tracking-wider flex items-center gap-2">
                    <i class="fas fa-user-shield text-amber-600"></i>
                    4.- Representante Legal (Distinto a Madre / Padre)
                </h4>
                <p class="text-[11px] text-slate-500 font-bold mt-0.5">
                    En caso de que ninguno de los progenitores asuma el papel de representante legal ante la institución, complete estos datos
                </p>
            </div>

            <div class="p-4 sm:p-6 space-y-6">
                <SectionRepresentante
                    ref="guardianRef"
                    :model-value="form.guardian_id"
                    :initial-guardian="selectedGuardian"
                    hide-header
                    entity-label="Representante Legal"
                    @update:model-value="onOtherGuardianIdChange"
                    @update:guardian="onOtherGuardianObjectChange"
                />

                <!-- Campos propios de la Ficha Física cuando el representante no es progenitor -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-4 border-t border-slate-100">
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                            Razón por la cual representa al estudiante
                        </label>
                        <input
                            v-model="form.profile.representative_reason"
                            @input="form.profile.representative_reason = ($event.target.value || '').toUpperCase()"
                            type="text"
                            placeholder="EJ: PADRES EN EL EXTERIOR, CUSTODIA LEGAL..."
                            class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 uppercase focus:border-primary-400 focus:bg-white outline-none transition-all"
                        />
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">
                            ¿Consigna autorización firmada por su(s) representante(s) legal(es)?
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="form.profile.has_signed_authorization = true"
                                :class="form.profile.has_signed_authorization ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200'"
                                class="py-2.5 px-3 rounded-2xl border-2 text-xs font-black uppercase transition-all"
                            >
                                Sí Consigna
                            </button>
                            <button
                                type="button"
                                @click="form.profile.has_signed_authorization = false"
                                :class="!form.profile.has_signed_authorization ? 'bg-slate-700 text-white border-slate-700' : 'bg-slate-50 text-slate-600 border-slate-200'"
                                class="py-2.5 px-3 rounded-2xl border-2 text-xs font-black uppercase transition-all"
                            >
                                No
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <p v-if="error" class="text-xs text-red-500 font-bold ml-1">{{ error }}</p>
    </div>
</template>
