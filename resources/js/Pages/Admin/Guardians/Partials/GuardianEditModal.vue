<script setup>
import { reactive, ref, watch } from 'vue'
import axios from 'axios'
import Swal from 'sweetalert2'
import Modal from '@/Components/UI/Modal.vue'
import BirthPlaceSelector from '@/Components/BirthPlaceSelector.vue'
import { allowOnlyNumbersKey, formatVenezuelanPhone, venezuelanPhoneRegex } from '@/Composables/useVenezuelanPhone'
import { scrollToFirstError } from '@/Composables/useScrollToError'

const props = defineProps({
    show: { type: Boolean, default: false },
    guardian: { type: Object, default: null },
})

const emit = defineEmits(['close', 'updated'])

const formRef = ref(null)
const saving = ref(false)
const errors = ref({})
const serverError = ref('')

const form = reactive({
    doc_type: 'V',
    doc_number: '',
    first_name: '',
    last_name: '',
    nationality: 'V',
    birth_place: '',
    birth_parish_id: null,
    birth_date: '',
    education_level: 'BACHILLER',
    education_status: 'COMPLETA',
    address: '',
    address_parish_id: null,
    is_working: true,
    work_sector: 'PUBLICO',
    work_type: 'EMPLEADO FIJO',
    occupation: '',
    has_health_condition: false,
    health_condition_detail: '',
    phone: '',
    phone_home: '',
    email: '',
    relationship: 'MADRE',
})

watch(() => [props.show, props.guardian], ([isOpen, g]) => {
    if (!isOpen || !g) return
    const rawCedula = String(g.cedula || '')
    const match = rawCedula.match(/^([VEP])-(.+)$/)
    form.doc_type = match ? match[1] : (g.nationality === 'E' ? 'E' : 'V')
    form.doc_number = match ? match[2] : rawCedula.replace(/[^0-9A-Z]/gi, '')
    form.first_name = g.first_name || ''
    form.last_name = g.last_name || ''
    form.nationality = g.nationality || (form.doc_type === 'E' ? 'E' : 'V')
    form.birth_place = g.birth_place || ''
    form.birth_parish_id = g.birth_parish_id || null
    form.birth_date = g.birth_date ? String(g.birth_date).split('T')[0] : ''
    form.education_level = g.education_level || 'BACHILLER'
    form.education_status = g.education_status || 'COMPLETA'
    form.address = g.address || ''
    form.address_parish_id = g.address_parish_id || null
    form.is_working = Boolean(g.is_working)
    form.work_sector = g.work_sector || 'PUBLICO'
    form.work_type = g.work_type || 'EMPLEADO FIJO'
    form.occupation = g.occupation || ''
    form.has_health_condition = Boolean(g.has_health_condition)
    form.health_condition_detail = g.health_condition_detail || ''
    form.phone = g.phone || ''
    form.phone_home = g.phone_home || ''
    form.email = g.email || ''
    form.relationship = g.relationship || 'MADRE'
    errors.value = {}
    serverError.value = ''
}, { immediate: true })

function onPhoneInput(field, e) {
    const formatted = formatVenezuelanPhone(e.target.value)
    form[field] = formatted
    e.target.value = formatted
    delete errors.value[field]
}

function submit() {
    if (!props.guardian) return
    errors.value = {}
    serverError.value = ''
    let valid = true

    if (!form.doc_number.trim()) {
        errors.value.cedula = ['El número de documento es obligatorio.']
        valid = false
    }
    if (!form.first_name.trim()) {
        errors.value.first_name = ['El nombre es obligatorio.']
        valid = false
    }
    if (!form.last_name.trim()) {
        errors.value.last_name = ['El apellido es obligatorio.']
        valid = false
    }
    if (!form.birth_date) {
        errors.value.birth_date = ['La fecha de nacimiento es obligatoria.']
        valid = false
    }
    if (form.nationality === 'E' && !form.birth_place?.trim()) {
        errors.value.birth_place = ['El lugar de nacimiento es obligatorio.']
        valid = false
    } else if (form.nationality !== 'E' && !form.birth_parish_id) {
        errors.value.birth_parish_id = ['Seleccione Estado, Municipio y Parroquia de nacimiento.']
        valid = false
    }
    if (!form.address?.trim()) {
        errors.value.address = ['La dirección de habitación es obligatoria.']
        valid = false
    }
    if (form.is_working) {
        if (!form.work_sector) {
            errors.value.work_sector = ['Indique si trabaja en el sector público o privado.']
            valid = false
        }
        if (!form.work_type) {
            errors.value.work_type = ['Indique el tipo de trabajo.']
            valid = false
        }
    }
    if (form.has_health_condition && !form.health_condition_detail?.trim()) {
        errors.value.health_condition_detail = ['Indique cuál condición médica presenta.']
        valid = false
    }
    if (form.phone?.trim() && !venezuelanPhoneRegex.test(form.phone.trim())) {
        errors.value.phone = ['El teléfono móvil debe tener formato válido en Venezuela (ej: 0414-1234567).']
        valid = false
    }
    if (form.phone_home?.trim() && !venezuelanPhoneRegex.test(form.phone_home.trim())) {
        errors.value.phone_home = ['El teléfono fijo debe tener formato válido en Venezuela (ej: 0274-1234567).']
        valid = false
    }

    if (!valid) {
        scrollToFirstError(formRef.value)
        return
    }

    saving.value = true
    axios.put(`/admin/guardians/${props.guardian.id}`, {
        cedula: `${form.doc_type}-${form.doc_number.trim().toUpperCase()}`,
        first_name: form.first_name.trim().toUpperCase(),
        last_name: form.last_name.trim().toUpperCase(),
        nationality: form.nationality,
        birth_place: form.birth_place?.trim() ? form.birth_place.trim().toUpperCase() : null,
        birth_parish_id: form.nationality === 'E' ? null : (form.birth_parish_id || null),
        birth_date: form.birth_date,
        education_level: form.education_level,
        education_status: form.education_status || 'COMPLETA',
        address: form.address.trim().toUpperCase(),
        address_parish_id: form.address_parish_id || null,
        is_working: Boolean(form.is_working),
        work_sector: form.is_working ? form.work_sector : null,
        work_type: form.is_working ? form.work_type : null,
        occupation: form.occupation?.trim() ? form.occupation.trim().toUpperCase() : null,
        has_health_condition: Boolean(form.has_health_condition),
        health_condition_detail: form.has_health_condition && form.health_condition_detail?.trim() ? form.health_condition_detail.trim().toUpperCase() : null,
        phone: form.phone?.trim() || null,
        phone_home: form.phone_home?.trim() || null,
        email: form.email?.trim() ? form.email.trim().toLowerCase() : null,
        relationship: form.relationship,
    })
        .then(({ data }) => {
            saving.value = false
            emit('updated', data.guardian)
            emit('close')
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: data.message || 'Datos actualizados correctamente.',
                showConfirmButton: false,
                timer: 3200,
                timerProgressBar: true,
            })
        })
        .catch((e) => {
            saving.value = false
            if (e.response?.status === 422) {
                errors.value = e.response.data.errors || {}
                scrollToFirstError(formRef.value)
            } else {
                serverError.value = 'No se pudo actualizar el registro. Intente nuevamente.'
            }
        })
}
</script>

<template>
    <Modal :show="show" @close="emit('close')" maxWidth="4xl">
        <div ref="formRef" class="p-6 sm:p-8 space-y-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                        <i class="fas fa-user-edit text-primary-600"></i>
                        Editar Datos de Padre / Representante
                    </h3>
                    <p v-if="guardian" class="text-xs text-slate-400 font-bold mt-0.5">
                        {{ guardian.cedula }} — {{ guardian.last_name }}, {{ guardian.first_name }}
                    </p>
                </div>
                <button
                    type="button"
                    @click="emit('close')"
                    class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 hover:bg-slate-200 flex items-center justify-center transition-colors"
                >
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div
                v-if="guardian && (guardian.linked_students_count || 0) > 1"
                class="p-3.5 bg-primary-50 border border-primary-200 rounded-2xl flex items-center gap-3"
            >
                <i class="fas fa-users text-primary-600"></i>
                <p class="text-xs font-bold text-primary-800">
                    Esta persona está vinculada a varios estudiantes. Los cambios se aplicarán automáticamente en todos sus expedientes.
                </p>
            </div>

            <p v-if="serverError" class="text-xs font-bold text-red-600">{{ serverError }}</p>

            <form @submit.prevent="submit" class="space-y-6">
                <!-- Identificación -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Documento / Cédula *</label>
                        <div class="flex bg-slate-50 border-2 rounded-2xl overflow-hidden" :class="errors.cedula ? 'border-red-300' : 'border-slate-200'">
                            <select v-model="form.doc_type" class="bg-transparent px-3 py-2.5 text-xs font-black text-slate-700 border-r border-slate-200 outline-none">
                                <option value="V">V-</option>
                                <option value="E">E-</option>
                                <option value="P">P-</option>
                            </select>
                            <input
                                v-model="form.doc_number"
                                @input="form.doc_number = ($event.target.value || '').toUpperCase(); delete errors.cedula"
                                type="text"
                                class="flex-1 bg-transparent px-3 py-2.5 text-xs font-bold text-slate-800 outline-none uppercase"
                            />
                        </div>
                        <p v-if="errors.cedula" class="text-xs text-red-500 font-bold ml-1">{{ errors.cedula[0] }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Nacionalidad *</label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="form.nationality = 'V'" :class="form.nationality === 'V' ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-50 text-slate-600 border-slate-200'" class="py-2.5 rounded-2xl border-2 text-xs font-black uppercase">V</button>
                            <button type="button" @click="form.nationality = 'E'" :class="form.nationality === 'E' ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-50 text-slate-600 border-slate-200'" class="py-2.5 rounded-2xl border-2 text-xs font-black uppercase">E</button>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Parentesco *</label>
                        <select v-model="form.relationship" class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 outline-none">
                            <option value="MADRE">MADRE</option>
                            <option value="PADRE">PADRE</option>
                            <option value="ABUELO(A)">ABUELO(A)</option>
                            <option value="TÍO(A)">TÍO(A)</option>
                            <option value="HERMANO(A)">HERMANO(A)</option>
                            <option value="OTRO REPRESENTANTE LEGAL">OTRO REPRESENTANTE LEGAL</option>
                        </select>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Nombres *</label>
                        <input v-model="form.first_name" @input="form.first_name = ($event.target.value || '').toUpperCase(); delete errors.first_name" type="text" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none" :class="errors.first_name ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.first_name" class="text-xs text-red-500 font-bold ml-1">{{ errors.first_name[0] }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Apellidos *</label>
                        <input v-model="form.last_name" @input="form.last_name = ($event.target.value || '').toUpperCase(); delete errors.last_name" type="text" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none" :class="errors.last_name ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.last_name" class="text-xs text-red-500 font-bold ml-1">{{ errors.last_name[0] }}</p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Fecha de Nacimiento *</label>
                        <input v-model="form.birth_date" @change="delete errors.birth_date" type="date" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 outline-none" :class="errors.birth_date ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.birth_date" class="text-xs text-red-500 font-bold ml-1">{{ errors.birth_date[0] }}</p>
                    </div>
                </div>

                <!-- Lugar de Nacimiento -->
                <BirthPlaceSelector
                    :nationality="form.nationality"
                    v-model:parish-id="form.birth_parish_id"
                    v-model:birth-place="form.birth_place"
                    :error="errors.birth_parish_id?.[0] || errors.birth_place?.[0] || ''"
                    @update:parish-id="delete errors.birth_parish_id"
                    @update:birth-place="delete errors.birth_place"
                />

                <!-- 2. Formación Académica y Situación Laboral -->
                <div class="space-y-4">
                    <div class="flex items-center gap-2 text-xs font-black text-slate-700 uppercase tracking-wider border-b border-slate-100 pb-2">
                        <i class="fas fa-briefcase text-primary-500"></i>
                        <span>2. Formación Académica y Situación Laboral</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div class="space-y-1.5">
                            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Nivel de Instrucción *</label>
                            <div class="flex gap-2">
                                <select v-model="form.education_level" class="flex-1 min-w-0 bg-slate-50 border-2 border-slate-200 rounded-2xl px-3 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none">
                                    <option value="SIN INSTRUCCION">SIN INSTRUCCIÓN</option>
                                    <option value="PRIMARIA">PRIMARIA</option>
                                    <option value="SECUNDARIA">SECUNDARIA</option>
                                    <option value="BACHILLER">BACHILLER</option>
                                    <option value="TECNICO MEDIO">TÉCNICO MEDIO</option>
                                    <option value="T.S.U.">T.S.U.</option>
                                    <option value="UNIVERSITARIO">UNIVERSITARIO</option>
                                    <option value="POSTGRADO">POSTGRADO</option>
                                </select>
                                <select v-model="form.education_status" class="w-32 bg-slate-50 border-2 border-slate-200 rounded-2xl px-2.5 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none">
                                    <option value="COMPLETA">COMPLETA</option>
                                    <option value="INCOMPLETA">INCOMPLETA</option>
                                </select>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">¿Trabaja actualmente? *</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="form.is_working = true; if (!form.work_sector) form.work_sector = 'PUBLICO'; if (!form.work_type) form.work_type = 'EMPLEADO FIJO'" :class="form.is_working ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-200'" class="py-2.5 rounded-2xl border-2 text-xs font-black uppercase">Sí Trabaja</button>
                                <button type="button" @click="form.is_working = false; form.work_sector = null; form.work_type = null; delete errors.work_sector; delete errors.work_type" :class="!form.is_working ? 'bg-slate-700 text-white border-slate-700' : 'bg-slate-50 text-slate-600 border-slate-200'" class="py-2.5 rounded-2xl border-2 text-xs font-black uppercase">No Trabaja</button>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Profesión u Ocupación</label>
                            <input v-model="form.occupation" @input="form.occupation = ($event.target.value || '').toUpperCase()" type="text" placeholder="EJ: DOCENTE, COMERCIANTE" class="w-full bg-slate-50 border-2 border-slate-200 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none" />
                        </div>

                        <div v-if="form.is_working" class="space-y-1.5">
                            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Sector Laboral *</label>
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" @click="form.work_sector = 'PUBLICO'; delete errors.work_sector" :class="form.work_sector === 'PUBLICO' ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-50 text-slate-600 border-slate-200'" class="py-2.5 rounded-2xl border-2 text-xs font-black uppercase">Público</button>
                                <button type="button" @click="form.work_sector = 'PRIVADO'; delete errors.work_sector" :class="form.work_sector === 'PRIVADO' ? 'bg-primary-600 text-white border-primary-600' : 'bg-slate-50 text-slate-600 border-slate-200'" class="py-2.5 rounded-2xl border-2 text-xs font-black uppercase">Privado</button>
                            </div>
                            <p v-if="errors.work_sector" class="text-xs text-red-500 font-bold ml-1">{{ errors.work_sector[0] }}</p>
                        </div>

                        <div v-if="form.is_working" class="space-y-1.5 md:col-span-2">
                            <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Tipo de Trabajo *</label>
                            <select v-model="form.work_type" @change="delete errors.work_type" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none" :class="errors.work_type ? 'border-red-300' : 'border-slate-200'">
                                <option value="" disabled>Seleccione tipo de trabajo...</option>
                                <option value="EMPLEADO FIJO">EMPLEADO FIJO</option>
                                <option value="CONTRATADO">CONTRATADO</option>
                                <option value="INDEPENDIENTE / CUENTA PROPIA">INDEPENDIENTE / CUENTA PROPIA</option>
                                <option value="EVENTUAL / INFORMAL">EVENTUAL / INFORMAL</option>
                            </select>
                            <p v-if="errors.work_type" class="text-xs text-red-500 font-bold ml-1">{{ errors.work_type[0] }}</p>
                        </div>
                    </div>
                </div>

                <!-- Dirección -->
                <BirthPlaceSelector
                    label="Dirección de Habitación"
                    detail-placeholder="AV., CALLE, CASA N° (OBLIGATORIO)"
                    always-geo
                    v-model:parish-id="form.address_parish_id"
                    v-model:birth-place="form.address"
                    :error="errors.address_parish_id?.[0] || errors.address?.[0] || ''"
                    @update:parish-id="delete errors.address_parish_id"
                    @update:birth-place="delete errors.address"
                />

                <!-- Contacto -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Teléfono Móvil</label>
                        <input :value="form.phone" @input="onPhoneInput('phone', $event)" @keydown="allowOnlyNumbersKey" type="tel" maxlength="12" placeholder="0414-1234567" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 outline-none" :class="errors.phone ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.phone" class="text-xs text-red-500 font-bold ml-1">{{ errors.phone[0] }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Teléfono Fijo</label>
                        <input :value="form.phone_home" @input="onPhoneInput('phone_home', $event)" @keydown="allowOnlyNumbersKey" type="tel" maxlength="12" placeholder="0274-1234567" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 outline-none" :class="errors.phone_home ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.phone_home" class="text-xs text-red-500 font-bold ml-1">{{ errors.phone_home[0] }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label class="text-[11px] font-black text-slate-500 uppercase tracking-wider ml-1">Correo Electrónico</label>
                        <input v-model="form.email" @input="delete errors.email" type="email" class="w-full bg-slate-50 border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 outline-none" :class="errors.email ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.email" class="text-xs text-red-500 font-bold ml-1">{{ errors.email[0] }}</p>
                    </div>
                </div>

                <!-- 4. Salud -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <span class="text-xs font-black text-slate-700 uppercase">¿Presenta alguna condición médica o de otra índole?</span>
                        <div class="flex gap-2 shrink-0">
                            <button type="button" @click="form.has_health_condition = true" :class="form.has_health_condition ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-slate-600 border-slate-200'" class="px-4 py-1.5 rounded-xl border text-xs font-black uppercase">Sí</button>
                            <button type="button" @click="form.has_health_condition = false; form.health_condition_detail = ''; delete errors.health_condition_detail" :class="!form.has_health_condition ? 'bg-slate-700 text-white border-slate-700' : 'bg-white text-slate-600 border-slate-200'" class="px-4 py-1.5 rounded-xl border text-xs font-black uppercase">No</button>
                        </div>
                    </div>
                    <div v-if="form.has_health_condition" class="space-y-1">
                        <input v-model="form.health_condition_detail" @input="form.health_condition_detail = ($event.target.value || '').toUpperCase(); delete errors.health_condition_detail" type="text" placeholder="INDIQUE CUÁL CONDICIÓN MÉDICA O DE OTRA ÍNDOLE PRESENTA..." class="w-full bg-white border-2 rounded-2xl px-4 py-2.5 text-xs font-bold text-slate-800 uppercase outline-none" :class="errors.health_condition_detail ? 'border-red-300' : 'border-slate-200'" />
                        <p v-if="errors.health_condition_detail" class="text-xs text-red-500 font-bold ml-1">{{ errors.health_condition_detail[0] }}</p>
                    </div>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
                    <button type="button" @click="emit('close')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-black uppercase tracking-wider transition-all">
                        Cancelar
                    </button>
                    <button type="submit" :disabled="saving" class="px-6 py-2.5 bg-primary-600 hover:bg-primary-500 text-white rounded-xl text-xs font-black uppercase tracking-wider transition-all shadow-md shadow-primary-600/20 disabled:opacity-50 flex items-center gap-2">
                        <i v-if="saving" class="fas fa-circle-notch fa-spin"></i>
                        <i v-else class="fas fa-save"></i>
                        Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </Modal>
</template>
