<script setup>
import { ref, computed, watch, onMounted, onBeforeUnmount } from 'vue'
import { Link, useForm } from '@inertiajs/vue3'
import axios from 'axios'
import Swal from 'sweetalert2'
import AppLayout from '@/Components/Layout/AppLayout.vue'
import { scrollToFirstError } from '@/Composables/useScrollToError'
import SectionPadresRepresentante from './Partials/SectionPadresRepresentante.vue'
import SectionPrincipal from './Partials/SectionPrincipal.vue'
import SectionAdicional from './Partials/SectionAdicional.vue'
import SectionMedica from './Partials/SectionMedica.vue'
import SectionHabitacion from './Partials/SectionHabitacion.vue'
import SectionComunidad from './Partials/SectionComunidad.vue'
import SectionUbicacionResidencia from './Partials/SectionUbicacionResidencia.vue'
import SectionProblemasLiceo from './Partials/SectionProblemasLiceo.vue'
import SectionRecaudos from './Partials/SectionRecaudos.vue'
import ConfirmationModal from './Partials/ConfirmationModal.vue'

const props = defineProps({
    communities: { type: Array, default: () => [] },
    gradeLevels: { type: Array, default: () => [] },
})

const currentStep = ref(1)
const selectedMother = ref(null)
const selectedFather = ref(null)
const selectedGuardian = ref(null)
const representanteRef = ref(null)
const isHousingOpen = ref(true)
const isCommunityOpen = ref(true)
const showConfirmationModal = ref(false)

const steps = [
    { number: 1, title: 'Padres y Rep.', subtitle: 'Madre, Padre y Rep.', icon: 'fa-user-tie' },
    { number: 2, title: 'Estudiante', subtitle: 'Identidad y Contacto', icon: 'fa-id-card' },
    { number: 3, title: 'Familiar', subtitle: 'Entorno y Recursos', icon: 'fa-users' },
    { number: 4, title: 'Salud', subtitle: 'Médica y Medidas', icon: 'fa-heartbeat' },
    { number: 5, title: 'Vivienda y Comunidad', subtitle: 'Servicios y Entorno', icon: 'fa-home' },
    { number: 6, title: 'Liceo y Obs.', subtitle: 'Problemas y Notas', icon: 'fa-school' },
    { number: 7, title: 'Recaudos', subtitle: 'Consignación y Control', icon: 'fa-folder-open' },
]

const form = useForm({
    // Principal
    first_name: '',
    last_name: '',
    nationality: 'V',
    cedula: '',
    birth_date: '',
    birth_place: '',
    birth_parish_id: null,
    gender: 'M',
    address: '',
    address_parish_id: null,
    community_id: '',
    email: '',
    phone_home: '',
    phone_mobile: '',
    guardian_id: null,
    mother_id: null,
    father_id: null,
    entry_type: 'new',
    target_grade_level_id: props.gradeLevels?.[0]?.id || '',
    origin_school: '',

    // Perfil completo
    profile: {
        // Representante cuando no es progenitor
        representative_reason: '',
        has_signed_authorization: false,

        // Adicional
        lives_with: [],
        family_group_count: null,
        economic_contributors_count: null,
        religion: '',
        extracurricular_activities: false,
        extracurricular_activities_detail: '',
        extracurricular_has_certificate: false,
        interest_groups: [],
        has_canaima: false,
        uses_canteen: false,
        indigenous_community: '',
        has_indigenous_id: false,
        has_relatives_in_school: false,
        relatives_in_school_detail: '',
        homework_support_person: '',
        from_integrated_classroom: false,
        integrated_classroom_reason: '',

        // Médica
        has_medical_condition: false,
        medical_condition_detail: '',
        has_allergies: false,
        allergies_detail: '',
        requires_pe_medication: false,
        has_medical_certificate: false,
        blood_type: '',
        height: '',
        weight: '',
        doctor_visit_frequency: '',
        learning_difficulties: [],
        learning_difficulties_detail: '',
        attends_psychopedagogy: false,
        has_specialist_report: false,
        has_hospital_history: false,
        hospital_history_number: '',
        has_disability_card: false,
        disability_card_number: '',

        // Habitación
        housing_type: '',
        housing_tenure: '',
        housing_condition: '',
        has_water: false,
        has_electricity: false,
        has_internet: false,
        additional_services: '',

        // Comunidad
        community_name: '',
        belongs_to_communal_council: false,
        communal_council_member_name: '',
        communal_council_phone: '',
        functioning_services: [],
        services_quality: '',
        community_institutions: [],
        social_missions: [],
        community_cultural_activities: '',
        community_facilities: [],

        // Problemas en el Liceo y Observaciones
        school_problems: [],
        school_problems_other: '',
        observations: '',

        // Recaudos y Consignación
        documents_consignment: [],
    },
})

// Validación antes de avanzar de paso
const stepErrors = ref({})

function validateCurrentStep() {
    stepErrors.value = {}
    let valid = true

    // Paso 1: Representante Legal
    if (currentStep.value === 1) {
        if (!form.guardian_id) {
            form.setError('guardian_id', 'Debe buscar y seleccionar un representante existente o registrar uno nuevo para continuar.')
            valid = false
        } else {
            form.clearErrors('guardian_id')
        }
    }

    // Paso 2: Información del Estudiante
    if (currentStep.value === 2) {
        if (!form.first_name?.trim()) {
            form.setError('first_name', 'El nombre del estudiante es obligatorio.')
            valid = false
        }
        if (!form.last_name?.trim()) {
            form.setError('last_name', 'El apellido del estudiante es obligatorio.')
            valid = false
        }
        if (!form.nationality) {
            form.setError('nationality', 'La nacionalidad es obligatoria.')
            valid = false
        }
        if (!form.birth_date) {
            form.setError('birth_date', 'La fecha de nacimiento es obligatoria.')
            valid = false
        } else {
            const maxD = new Date()
            maxD.setFullYear(maxD.getFullYear() - 10)
            const maxDateStr = maxD.toISOString().split('T')[0]

            const minD = new Date()
            minD.setFullYear(minD.getFullYear() - 20)
            const minDateStr = minD.toISOString().split('T')[0]

            if (form.birth_date > maxDateStr) {
                form.setError('birth_date', 'El estudiante debe tener al menos 10 años de edad.')
                valid = false
            } else if (form.birth_date < minDateStr) {
                form.setError('birth_date', 'El estudiante no puede tener más de 20 años de edad.')
                valid = false
            }
        }
        if (form.nationality === 'E') {
            if (!form.birth_place?.trim()) {
                form.setError('birth_place', 'El lugar de nacimiento es obligatorio.')
                valid = false
            }
        } else if (!form.birth_parish_id) {
            form.setError('birth_parish_id', 'Debe seleccionar Estado, Municipio y Parroquia de nacimiento.')
            valid = false
        }
        if (form.entry_type === 'transfer') {
            if (!form.target_grade_level_id) {
                form.setError('target_grade_level_id', 'Debe seleccionar el Año a cursar para el estudiante de otra institución.')
                valid = false
            }
            if (!form.origin_school?.trim()) {
                form.setError('origin_school', 'Debe indicar el nombre de la institución o plantel de procedencia.')
                valid = false
            }
        }

        const venezuelanPhoneRegex = /^(0412|0414|0424|0416|0426|02\d{2})-\d{7}$/

        // Cédula / Documento (opcional, pero si se escribe debe ser válido)
        if (form.cedula && form.cedula.trim()) {
            const c = form.cedula.trim().toUpperCase()
            const isVOrE = /^[VE]-\d{6,9}$/.test(c)
            const isCE = /^[VE][1-9]\d{10}$/.test(c) || /^CE-\d{10,15}$/.test(c)
            const isP = /^P-[A-Z0-9]{6,15}$/.test(c)
            if (!isVOrE && !isCE && !isP) {
                if (/^[VE]/.test(c) && !c.includes('-')) {
                    form.setError('cedula', 'La Cédula Escolar debe tener 12 caracteres oficiales MPPE (ej: V11214200350: letra + orden parto + año + cédula representante).')
                } else {
                    form.setError('cedula', 'El documento no tiene un formato válido (Cédula V-/E- de 6 a 9 dígitos, Cédula Escolar oficial o Pasaporte).')
                }
                valid = false
            }
        }

        // Teléfono móvil del estudiante (opcional, pero si se escribe debe tener formato venezolano)
        if (form.phone_mobile && form.phone_mobile.trim()) {
            if (!venezuelanPhoneRegex.test(form.phone_mobile.trim())) {
                form.setError('phone_mobile', 'El teléfono móvil debe tener un formato válido en Venezuela (ej: 0412-1234567, 0414-1234567).')
                valid = false
            }
        }

        // Teléfono fijo del estudiante (opcional, pero si se escribe debe tener formato venezolano)
        if (form.phone_home && form.phone_home.trim()) {
            if (!venezuelanPhoneRegex.test(form.phone_home.trim())) {
                form.setError('phone_home', 'El teléfono fijo debe tener un código de área válido (ej: 0212-1234567).')
                valid = false
            }
        }

        // Correo electrónico
        if (form.email && form.email.trim()) {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email.trim())) {
                form.setError('email', 'El correo electrónico no tiene un formato válido.')
                valid = false
            }
        }
    }

    // Paso 3: Ficha Familiar
    if (currentStep.value === 3) {
        if (form.profile.extracurricular_activities && !form.profile.extracurricular_activities_detail?.trim()) {
            form.setError('profile.extracurricular_activities_detail', 'Indique la actividad que practica.')
            valid = false
        }
    }

    // Paso 4: Salud y Médica
    if (currentStep.value === 4) {
        if (form.profile.has_medical_condition && !form.profile.medical_condition_detail?.trim()) {
            form.setError('profile.medical_condition_detail', 'Indique la enfermedad o tratamiento.')
            valid = false
        }
        if (form.profile.has_allergies && !form.profile.allergies_detail?.trim()) {
            form.setError('profile.allergies_detail', 'Indique a qué es alérgico.')
            valid = false
        }

        // Talla (estatura en cm: 90 - 230 cm, máximo 2 decimales)
        if (form.profile.height !== '' && form.profile.height !== null && form.profile.height !== undefined) {
            const rawH = String(form.profile.height).trim().replace(',', '.')
            if (rawH.includes('.')) {
                const dec = rawH.split('.')[1]
                if (dec && dec.length > 2) {
                    form.setError('profile.height', 'La estatura solo permite hasta 2 cifras decimales (ej: 165.50 cm).')
                    valid = false
                }
            }
            const h = parseFloat(rawH)
            if (isNaN(h)) {
                form.setError('profile.height', 'La estatura debe ser un valor numérico.')
                valid = false
            } else if (h > 0 && h <= 2.5) {
                form.setError('profile.height', 'Indique la estatura en centímetros (ej: 165 cm).')
                valid = false
            } else if (h < 90 || h > 230) {
                form.setError('profile.height', 'La estatura debe estar entre 90 y 230 cm.')
                valid = false
            }
        }

        // Peso corporal (en kg: 20 - 200 kg, máximo 2 decimales)
        if (form.profile.weight !== '' && form.profile.weight !== null && form.profile.weight !== undefined) {
            const rawW = String(form.profile.weight).trim().replace(',', '.')
            if (rawW.includes('.')) {
                const dec = rawW.split('.')[1]
                if (dec && dec.length > 2) {
                    form.setError('profile.weight', 'El peso solo permite hasta 2 cifras decimales (ej: 63.75 kg).')
                    valid = false
                }
            }
            const w = parseFloat(rawW)
            if (isNaN(w)) {
                form.setError('profile.weight', 'El peso debe ser un valor numérico.')
                valid = false
            } else if (w < 20 || w > 200) {
                form.setError('profile.weight', 'El peso corporal debe estar entre 20 y 200 kg.')
                valid = false
            }
        }
    }

    // Paso 5: Vivienda, Dirección y Comunidad
    if (currentStep.value === 5) {
        if (!form.address_parish_id) {
            form.setError('address_parish_id', 'Debe seleccionar Municipio y Parroquia de habitación.')
            valid = false
        }
        if (!form.community_id) {
            form.setError('community_id', 'Debe seleccionar una comunidad para el estudiante.')
            valid = false
        }
        if (!form.address?.trim()) {
            form.setError('address', 'La dirección exacta del estudiante es obligatoria.')
            valid = false
        }
        if (!form.profile.housing_type) {
            form.setError('profile.housing_type', 'Seleccione el tipo de vivienda.')
            isHousingOpen.value = true
            valid = false
        }
        if (!form.profile.housing_tenure) {
            form.setError('profile.housing_tenure', 'Seleccione la tenencia de la vivienda.')
            isHousingOpen.value = true
            valid = false
        }
        if (!form.profile.housing_condition) {
            form.setError('profile.housing_condition', 'Seleccione el estado de la vivienda.')
            isHousingOpen.value = true
            valid = false
        }
        if (form.profile.communal_council_phone && String(form.profile.communal_council_phone).trim()) {
            const councilPhoneRegex = /^(0412|0414|0424|0416|0426|02\d{2})-\d{7}$/
            if (!councilPhoneRegex.test(String(form.profile.communal_council_phone).trim())) {
                form.setError('profile.communal_council_phone', 'El teléfono del consejo comunal debe tener un formato válido en Venezuela (ej: 0414-1234567).')
                isCommunityOpen.value = true
                valid = false
            }
        }
    }

    return valid
}

const checkingStep2 = ref(false)

async function verifyStep2Uniqueness() {
    if (!form.cedula || !form.cedula.trim()) {
        return true
    }
    checkingStep2.value = true
    try {
        const { data } = await axios.get('/admin/students/check-cedula', {
            params: { cedula: form.cedula.trim() }
        })
        if (data.exists) {
            form.setError('cedula', data.message)
            Swal.fire({
                icon: 'error',
                title: 'Cédula Ya Registrada',
                html: `<p class="text-sm text-slate-600">${data.message}</p><p class="text-xs text-slate-400 mt-2 font-bold">No puede registrar a dos estudiantes con el mismo documento de identidad.</p>`,
                confirmButtonColor: '#2563eb',
                confirmButtonText: 'Entendido'
            })
            return false
        }
        return true
    } catch (e) {
        console.error('Error al verificar cédula en el servidor', e)
        return true
    } finally {
        checkingStep2.value = false
    }
}

async function nextStep() {
    if (!validateCurrentStep()) {
        scrollToFirstError()
        return
    }

    if (currentStep.value === 2) {
        const isUnique = await verifyStep2Uniqueness()
        if (!isUnique) {
            return
        }
    }

    if (currentStep.value < 7) {
        currentStep.value++
        window.scrollTo({ top: 0, behavior: 'smooth' })
    }
}

function prevStep() {
    if (currentStep.value > 1) {
        currentStep.value--
        window.scrollTo({ top: 0, behavior: 'smooth' })
    }
}

async function goToStep(num) {
    if (num < currentStep.value) {
        currentStep.value = num
        window.scrollTo({ top: 0, behavior: 'smooth' })
    } else if (num > currentStep.value) {
        if (!validateCurrentStep()) return
        if (currentStep.value === 2) {
            const isUnique = await verifyStep2Uniqueness()
            if (!isUnique) return
        }
        currentStep.value = num
        window.scrollTo({ top: 0, behavior: 'smooth' })
    }
}

// --- Persistencia y Auto-guardado de Borrador (localStorage) ---
const DRAFT_KEY = 'sge_student_create_draft_v1'
const pendingDraft = ref(null)
const showDraftBanner = ref(false)
const lastSavedTime = ref(null)
let autoSaveTimer = null

const hasAnyData = computed(() => {
    return Boolean(
        form.guardian_id ||
        form.mother_id ||
        form.father_id ||
        selectedGuardian.value ||
        selectedMother.value ||
        selectedFather.value ||
        form.first_name?.trim() ||
        form.last_name?.trim() ||
        form.cedula?.trim() ||
        form.birth_date ||
        form.birth_place?.trim() ||
        form.address?.trim() ||
        form.phone_mobile?.trim() ||
        form.email?.trim() ||
        form.profile?.extracurricular_activities ||
        form.profile?.has_medical_condition ||
        form.profile?.housing_type ||
        form.profile?.community_name
    )
})

const draftSummary = computed(() => {
    if (!pendingDraft.value) return ''
    const d = pendingDraft.value
    const parts = []
    if (d.selectedGuardian) {
        parts.push(`Representante: ${d.selectedGuardian.first_name || ''} ${d.selectedGuardian.last_name || ''}`.trim())
    }
    const studentName = `${d.formData?.first_name || ''} ${d.formData?.last_name || ''}`.trim()
    if (studentName) {
        parts.push(`Estudiante: ${studentName}`)
    }
    return parts.join(' | ') || 'Ficha en proceso'
})

const draftTimeFormatted = computed(() => {
    if (!pendingDraft.value?.savedAt) return ''
    try {
        const date = new Date(pendingDraft.value.savedAt)
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) + ' (' + date.toLocaleDateString() + ')'
    } catch {
        return ''
    }
})

function saveDraft() {
    if (!hasAnyData.value) return
    try {
        const draft = {
            savedAt: new Date().toISOString(),
            currentStep: currentStep.value,
            selectedMother: selectedMother.value,
            selectedFather: selectedFather.value,
            selectedGuardian: selectedGuardian.value,
            formData: {
                first_name: form.first_name,
                last_name: form.last_name,
                nationality: form.nationality,
                cedula: form.cedula,
                birth_date: form.birth_date,
                birth_place: form.birth_place,
                birth_parish_id: form.birth_parish_id,
                gender: form.gender,
                address: form.address,
                address_parish_id: form.address_parish_id,
                community_id: form.community_id,
                email: form.email,
                phone_home: form.phone_home,
                phone_mobile: form.phone_mobile,
                guardian_id: form.guardian_id,
                mother_id: form.mother_id,
                father_id: form.father_id,
                profile: JSON.parse(JSON.stringify(form.profile || {})),
            }
        }
        localStorage.setItem(DRAFT_KEY, JSON.stringify(draft))
        const now = new Date()
        lastSavedTime.value = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
    } catch (e) {
        console.warn('No se pudo guardar el borrador en localStorage', e)
    }
}

function clearDraft() {
    try {
        localStorage.removeItem(DRAFT_KEY)
    } catch (e) {}
    pendingDraft.value = null
    showDraftBanner.value = false
}

function restoreDraft() {
    if (!pendingDraft.value) return
    const d = pendingDraft.value

    if (d.formData) {
        Object.keys(d.formData).forEach((key) => {
            if (key === 'profile' && d.formData.profile) {
                Object.assign(form.profile, d.formData.profile)
            } else if (key in form) {
                form[key] = d.formData[key]
            }
        })
    }

    if (d.selectedMother) {
        selectedMother.value = d.selectedMother
        form.mother_id = d.selectedMother.id || form.mother_id
    }
    if (d.selectedFather) {
        selectedFather.value = d.selectedFather
        form.father_id = d.selectedFather.id || form.father_id
    }
    if (d.selectedGuardian) {
        selectedGuardian.value = d.selectedGuardian
        form.guardian_id = d.selectedGuardian.id || form.guardian_id
    }

    if (d.currentStep && d.currentStep >= 1 && d.currentStep <= 7) {
        currentStep.value = d.currentStep
    }

    showDraftBanner.value = false
    const now = new Date()
    lastSavedTime.value = now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })

    Swal.fire({
        icon: 'success',
        title: 'Borrador Restaurado',
        text: 'Se han recuperado todos los datos guardados de tu sesión previa.',
        timer: 2500,
        showConfirmButton: false,
        toast: true,
        position: 'top-end',
    })
}

function discardDraft() {
    clearDraft()
    Swal.fire({
        icon: 'info',
        title: 'Borrador descartado',
        text: 'El formulario continuará en blanco.',
        timer: 2000,
        showConfirmButton: false,
        toast: true,
        position: 'top-end',
    })
}

function confirmDiscardAll() {
    Swal.fire({
        title: '¿Reiniciar formulario?',
        text: 'Se borrarán los datos ingresados y el borrador guardado en este navegador.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Sí, reiniciar',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            clearDraft()
            form.reset()
            selectedMother.value = null
            selectedFather.value = null
            selectedGuardian.value = null
            representanteRef.value?.reset()
            currentStep.value = 1
            lastSavedTime.value = null
            Swal.fire({
                icon: 'success',
                title: 'Formulario en blanco',
                text: 'Puedes comenzar un nuevo registro.',
                timer: 1500,
                showConfirmButton: false,
                toast: true,
                position: 'top-end'
            })
        }
    })
}

onMounted(() => {
    try {
        const raw = localStorage.getItem(DRAFT_KEY)
        if (raw) {
            const parsed = JSON.parse(raw)
            if (parsed && (parsed.selectedGuardian || parsed.formData?.first_name || parsed.formData?.guardian_id || parsed.formData?.last_name || parsed.formData?.cedula)) {
                pendingDraft.value = parsed
                showDraftBanner.value = true
            }
        }
    } catch (e) {
        console.warn('Error leyendo borrador', e)
    }
})

onBeforeUnmount(() => {
    if (autoSaveTimer) clearTimeout(autoSaveTimer)
})

watch(
    [
        () => form.first_name,
        () => form.last_name,
        () => form.nationality,
        () => form.cedula,
        () => form.birth_date,
        () => form.birth_place,
        () => form.gender,
        () => form.address,
        () => form.community_id,
        () => form.email,
        () => form.phone_home,
        () => form.phone_mobile,
        () => form.guardian_id,
        () => form.profile,
        selectedGuardian,
        currentStep
    ],
    () => {
        if (showDraftBanner.value) return

        if (autoSaveTimer) clearTimeout(autoSaveTimer)
        autoSaveTimer = setTimeout(() => {
            saveDraft()
        }, 600)
    },
    { deep: true }
)

function handleFormSubmit() {
    if (!validateCurrentStep()) {
        scrollToFirstError()
        return
    }
    showConfirmationModal.value = true
}

function confirmAndSubmit() {
    showConfirmationModal.value = false
    submit()
}

function submit() {
    if (!validateCurrentStep()) {
        scrollToFirstError()
        return
    }
    form.post('/admin/students', {
        onSuccess: () => {
            clearDraft()
        },
        onError: (errs) => {
            // Si hay errores en campos de pasos anteriores, saltar al paso correspondiente
            const keys = Object.keys(errs)
            if (keys.some(k => k === 'guardian_id')) {
                currentStep.value = 1
            } else if (keys.some(k => ['first_name', 'last_name', 'cedula', 'birth_date', 'birth_place', 'birth_parish_id', 'nationality', 'phone_mobile', 'phone_home', 'email'].includes(k))) {
                currentStep.value = 2
            } else if (keys.some(k => k.startsWith('profile.extracurricular') || k.startsWith('profile.lives_with') || k.startsWith('profile.family_group_count'))) {
                currentStep.value = 3
            } else if (keys.some(k => k.startsWith('profile.medical') || k.startsWith('profile.allergies') || k.startsWith('profile.blood_type') || k.startsWith('profile.height') || k.startsWith('profile.weight'))) {
                currentStep.value = 4
            } else if (keys.some(k => ['address', 'address_parish_id', 'community_id'].includes(k) || k.startsWith('profile.housing') || k.startsWith('profile.community') || k.startsWith('profile.has_'))) {
                currentStep.value = 5
            } else if (keys.some(k => k.startsWith('profile.documents_consignment'))) {
                currentStep.value = 6
            }
            scrollToFirstError()
        },
    })
}
const showMobileSteps = ref(false)
const activeStepInfo = computed(() => steps.find(s => s.number === currentStep.value) || steps[0])
const nextStepInfo = computed(() => steps.find(s => s.number === currentStep.value + 1) || null)
</script>

<template>
    <AppLayout
        title="Registro Integral de Estudiante"
        subtitle="Ficha socioeducativa, médica y comunitaria"
    >
        <div class="max-w-12xl mx-auto space-y-6 pb-12">
            <!-- Barra Superior y Breadcrumb -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2 text-xs font-bold text-muted uppercase tracking-wider">
                        <Link href="/admin/students" class="hover:text-inst transition-colors">Directorio</Link>
                        <span>/</span>
                        <span class="text-inst">Nuevo Estudiante</span>
                    </div>
                    <span v-if="lastSavedTime" class="inline-flex items-center gap-1.5 px-3 py-1 bg-[var(--status-success-soft)] text-[var(--status-success-text)] border border-[#28A745]/25 rounded-full text-[11px] font-bold">
                        <i class="fas fa-check-circle"></i>
                        Guardado auto {{ lastSavedTime }}
                    </span>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto flex-wrap">
                    <button
                        v-if="hasAnyData"
                        type="button"
                        @click="confirmDiscardAll"
                        class="px-4 py-2.5 rounded-2xl bg-white border-2 border-rose-200 text-rose-600 hover:text-rose-700 hover:bg-rose-50 text-xs font-black uppercase tracking-wider transition-all shadow-sm flex items-center gap-2"
                        title="Borrar todos los datos y reiniciar el formulario"
                    >
                        <i class="fas fa-trash-alt text-xs"></i> Reiniciar
                    </button>
                    <Link
                        href="/admin/students"
                        class="px-5 py-2.5 rounded-2xl bg-white border-2 border-slate-200 text-slate-600 hover:text-slate-800 hover:bg-slate-50 text-xs font-black uppercase tracking-wider transition-all shadow-sm flex items-center gap-2"
                    >
                        <i class="fas fa-arrow-left"></i> Volver al Directorio
                    </Link>
                </div>
            </div>

            <!-- Banner de Recuperación de Borrador -->
            <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 -translate-y-2" enter-to-class="opacity-100 translate-y-0">
                <div v-if="showDraftBanner" class="bg-gradient-to-r from-amber-50 to-orange-50 border-2 border-amber-300/80 rounded-3xl p-4 sm:p-5 shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-start sm:items-center gap-3.5">
                        <div class="w-11 h-11 rounded-2xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-sm shadow-amber-500/30">
                            <i class="fas fa-history text-lg"></i>
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-black uppercase tracking-wider text-amber-900">Borrador pendiente detectado</span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-200 text-amber-900 text-[10px] font-black">Paso {{ pendingDraft?.currentStep || 1 }}</span>
                            </div>
                            <p class="text-xs text-amber-800 font-semibold mt-0.5">
                                Guardado el <span class="font-bold">{{ draftTimeFormatted }}</span>. {{ draftSummary }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 self-end sm:self-auto shrink-0">
                        <button
                            type="button"
                            @click="restoreDraft"
                            class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 active:scale-95 text-white font-black text-xs shadow-md shadow-amber-600/30 transition-all flex items-center gap-2"
                        >
                            <i class="fas fa-arrow-rotate-left"></i> Restaurar
                        </button>
                        <button
                            type="button"
                            @click="discardDraft"
                            class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-slate-600 border border-slate-300 font-bold text-xs transition-all"
                        >
                            Descartar
                        </button>
                    </div>
                </div>
            </transition>

            <!-- Wizard Stepper Indicator -->
            <div class="card-modern rounded-2xl lg:rounded-3xl p-3 lg:p-5">
                <!-- Vista Móvil / Tablet Compacta -->
                <div class="lg:hidden space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-xl btn-inst flex items-center justify-center text-xs shrink-0">
                                <i :class="['fas', activeStepInfo.icon]"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold text-main truncate">
                                    Paso {{ currentStep }} de {{ steps.length }} · <span class="text-inst">{{ activeStepInfo.title }}</span>
                                </div>
                                <div v-if="nextStepInfo" class="text-[10px] font-semibold text-muted truncate">
                                    Siguiente: {{ nextStepInfo.title }}
                                </div>
                                <div v-else class="text-[10px] font-semibold text-[var(--status-success-text)] truncate">
                                    Último paso del registro
                                </div>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="showMobileSteps = !showMobileSteps"
                            class="px-2.5 py-1.5 rounded-xl bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] text-[11px] font-bold text-muted hover:text-main flex items-center gap-1.5 shrink-0 cursor-pointer"
                        >
                            <span>Pasos</span>
                            <i class="fas fa-chevron-down text-[9px] transition-transform duration-200" :class="showMobileSteps ? 'rotate-180' : ''"></i>
                        </button>
                    </div>

                    <!-- Barra de segmentos clicables -->
                    <div class="grid grid-cols-6 gap-1.5">
                        <button
                            v-for="s in steps"
                            :key="'seg-' + s.number"
                            type="button"
                            @click="goToStep(s.number)"
                            :title="`Paso ${s.number}: ${s.title}`"
                            class="h-1.5 rounded-full transition-all cursor-pointer"
                            :class="currentStep === s.number
                                ? 'bg-[#003399] dark:bg-[#3B76F6]'
                                : currentStep > s.number
                                    ? 'bg-[#28A745]'
                                    : 'bg-[var(--ui-border)]'"
                        ></button>
                    </div>

                    <!-- Lista desplegable opcional de pasos en móvil -->
                    <div
                        class="grid transition-[grid-template-rows,opacity] duration-250 ease-out"
                        :class="showMobileSteps ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0 pointer-events-none'"
                    >
                        <div class="overflow-hidden">
                            <div class="grid grid-cols-2 gap-2 pt-1.5">
                                <button
                                    v-for="s in steps"
                                    :key="'mob-step-' + s.number"
                                    type="button"
                                    @click="goToStep(s.number); showMobileSteps = false"
                                    class="p-2 rounded-xl flex items-center gap-2 text-left transition-all border cursor-pointer"
                                    :class="currentStep === s.number
                                        ? 'btn-inst border-transparent'
                                        : currentStep > s.number
                                            ? 'bg-[var(--status-success-soft)] text-[var(--status-success-text)] border-[#28A745]/25'
                                            : 'bg-[var(--ui-bg-subtle)] text-muted border-[var(--ui-border)]'"
                                >
                                    <span class="w-6 h-6 rounded-lg flex items-center justify-center text-[10px] font-bold shrink-0"
                                          :class="currentStep === s.number ? 'bg-white/20 text-white' : currentStep > s.number ? 'bg-[#28A745] text-white' : 'bg-[var(--ui-border)] text-muted'">
                                        <i v-if="currentStep > s.number" class="fas fa-check text-[9px]"></i>
                                        <span v-else>{{ s.number }}</span>
                                    </span>
                                    <span class="text-[11px] font-bold truncate">{{ s.title }}</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Vista Escritorio (7 columnas) -->
                <div class="hidden lg:grid lg:grid-cols-7 gap-2.5">
                    <button
                        v-for="s in steps"
                        :key="s.number"
                        type="button"
                        @click="goToStep(s.number)"
                        class="p-3 rounded-2xl flex items-center gap-3 transition-all text-left group cursor-pointer"
                        :class="[
                            currentStep === s.number
                                ? 'bg-primary-600 text-white shadow-md shadow-primary-600/30'
                                : currentStep > s.number
                                    ? 'bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100/70'
                                    : 'bg-slate-50 text-slate-400 hover:bg-slate-100 border border-slate-200/60'
                        ]"
                    >
                        <div
                            class="w-10 h-10 rounded-xl flex items-center justify-center font-black text-sm shrink-0 transition-transform group-hover:scale-105"
                            :class="[
                                currentStep === s.number
                                    ? 'bg-white/20 text-white'
                                    : currentStep > s.number
                                        ? 'bg-emerald-500 text-white'
                                        : 'bg-slate-200 text-slate-500'
                            ]"
                        >
                            <i v-if="currentStep > s.number" class="fas fa-check text-xs"></i>
                            <i v-else :class="['fas', s.icon]"></i>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-[10px] font-black uppercase tracking-widest opacity-80">Paso {{ s.number }}</span>
                            <span class="block text-xs font-black truncate">{{ s.title }}</span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Form Container Card -->
            <div class="bg-white rounded-3xl p-4 sm:p-10 shadow-xl border-2 border-slate-100">
                <form novalidate @submit.prevent="handleFormSubmit" class="space-y-8">
                    <!-- Paso 1: Padres y Representante Legal -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <SectionPadresRepresentante
                            ref="representanteRef"
                            v-show="currentStep === 1"
                            :form="form"
                            :initial-mother="selectedMother"
                            :initial-father="selectedFather"
                            :initial-guardian="selectedGuardian"
                            :error="form.errors.guardian_id"
                            @update:mother="selectedMother = $event"
                            @update:father="selectedFather = $event"
                            @update:guardian="selectedGuardian = $event"
                        />
                    </transition>

                    <!-- Paso 2: Información del Estudiante -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <SectionPrincipal
                            v-show="currentStep === 2"
                            :form="form"
                            :communities="communities"
                            :grade-levels="gradeLevels"
                            :guardian="selectedGuardian"
                        />
                    </transition>

                    <!-- Paso 3: Ficha Familiar -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <SectionAdicional
                            v-show="currentStep === 3"
                            :form="form"
                        />
                    </transition>

                    <!-- Paso 4: Información Médica -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <SectionMedica
                            v-show="currentStep === 4"
                            :form="form"
                        />
                    </transition>

                    <!-- Paso 5: Habitación y Comunidad (Acordeón) -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <div v-show="currentStep === 5" class="space-y-6">
                            <!-- Encabezado del Paso 5 -->
                            <div class="border-b border-slate-100 pb-4">
                                <h3 class="text-xl font-black text-slate-800 flex items-center gap-2.5">
                                    <span class="w-8 h-8 rounded-xl bg-primary-100 text-primary-600 flex items-center justify-center text-sm font-black">5</span>
                                    Vivienda y Entorno Comunitario
                                </h3>
                                <p class="text-xs text-slate-400 font-bold mt-1 ml-10">
                                    Dirección de habitación, comunidad, condiciones habitacionales y entorno social
                                </p>
                            </div>

                            <!-- Dirección de Habitación y Comunidad (filtrada por Parroquia) -->
                            <SectionUbicacionResidencia :form="form" :communities="communities" />

                            <!-- Acordeón 1: Habitación y Servicios Básicos -->
                            <div class="border-2 border-slate-200/80 rounded-3xl overflow-hidden bg-white shadow-sm transition-all">
                                <button
                                    type="button"
                                    @click="isHousingOpen = !isHousingOpen"
                                    class="w-full text-left bg-slate-50/80 hover:bg-slate-100/80 px-4 sm:px-6 py-3.5 sm:py-4 flex items-center justify-between gap-3 transition-colors select-none"
                                    :class="{ 'border-b-2 border-slate-100': isHousingOpen }"
                                >
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div
                                            class="hidden sm:flex w-10 h-10 rounded-2xl items-center justify-center font-black text-sm shadow-sm shrink-0 transition-colors"
                                            :class="isHousingOpen ? 'bg-primary-600 text-white shadow-primary-500/20' : 'bg-slate-200 text-slate-500'"
                                        >
                                            <i class="fas fa-home"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm sm:text-base font-black text-slate-800">5.1 Habitación y Servicios Básicos</h4>
                                                <span
                                                    class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-lg shrink-0"
                                                    :class="isHousingOpen ? 'bg-primary-50 text-primary-600' : 'bg-slate-200 text-slate-600'"
                                                >
                                                    {{ isHousingOpen ? 'Abierto' : 'Plegado' }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-400 font-bold mt-0.5">Tipo de inmueble, tenencia, condición física y agua/luz/internet</p>
                                        </div>
                                    </div>

                                    <div
                                        class="w-8 h-8 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 shadow-sm transition-transform duration-200 shrink-0"
                                        :class="{ 'rotate-180': isHousingOpen }"
                                    >
                                        <i class="fas fa-chevron-down text-xs"></i>
                                    </div>
                                </button>

                                <div
                                    class="grid transition-all duration-300 ease-in-out"
                                    :class="isHousingOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                >
                                    <div class="overflow-hidden">
                                        <div class="p-3.5 sm:p-7">
                                            <SectionHabitacion :form="form" :hide-header="true" />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Acordeón 2: Comunidad y Entorno Social -->
                            <div class="border-2 border-slate-200/80 rounded-3xl overflow-hidden bg-white shadow-sm transition-all">
                                <button
                                    type="button"
                                    @click="isCommunityOpen = !isCommunityOpen"
                                    class="w-full text-left bg-slate-50/80 hover:bg-slate-100/80 px-4 sm:px-6 py-3.5 sm:py-4 flex items-center justify-between gap-3 transition-colors select-none"
                                    :class="{ 'border-b-2 border-slate-100': isCommunityOpen }"
                                >
                                    <div class="flex items-center gap-3.5 min-w-0">
                                        <div
                                            class="hidden sm:flex w-10 h-10 rounded-2xl items-center justify-center font-black text-sm shadow-sm shrink-0 transition-colors"
                                            :class="isCommunityOpen ? 'bg-primary-600 text-white shadow-primary-500/20' : 'bg-slate-200 text-slate-500'"
                                        >
                                            <i class="fas fa-city"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm sm:text-base font-black text-slate-800">5.2 Comunidad y Entorno Social</h4>
                                                <span
                                                    class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-lg shrink-0"
                                                    :class="isCommunityOpen ? 'bg-primary-50 text-primary-600' : 'bg-slate-200 text-slate-600'"
                                                >
                                                    {{ isCommunityOpen ? 'Abierto' : 'Plegado' }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-400 font-bold mt-0.5">Consejo comunal, servicios comunitarios e instituciones del entorno</p>
                                        </div>
                                    </div>

                                    <div
                                        class="w-8 h-8 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 shadow-sm transition-transform duration-200 shrink-0"
                                        :class="{ 'rotate-180': isCommunityOpen }"
                                    >
                                        <i class="fas fa-chevron-down text-xs"></i>
                                    </div>
                                </button>

                                <div
                                    class="grid transition-all duration-300 ease-in-out"
                                    :class="isCommunityOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
                                >
                                    <div class="overflow-hidden">
                                        <div class="p-3.5 sm:p-7">
                                            <SectionComunidad :form="form" :hide-header="true" />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </transition>

                    <!-- Paso 6: Problemas en el Liceo y Observaciones -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <SectionProblemasLiceo
                            v-show="currentStep === 6"
                            :form="form"
                        />
                    </transition>

                    <!-- Paso 7: Recaudos y Consignación -->
                    <transition enter-active-class="transition duration-300 ease-out" enter-from-class="opacity-0 translate-x-4" enter-to-class="opacity-100 translate-x-0">
                        <SectionRecaudos
                            v-show="currentStep === 7"
                            :form="form"
                        />
                    </transition>

                    <!-- Acciones Inferiores (Atrás / Siguiente / Revisar y Guardar) -->
                    <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-4 pt-6 border-t-2 border-slate-100">
                        <button
                            v-if="currentStep > 1"
                            type="button"
                            @click="prevStep"
                            class="w-full sm:w-auto px-6 py-3 rounded-2xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-black text-xs uppercase tracking-wider transition-all flex items-center justify-center gap-2"
                        >
                            <i class="fas fa-arrow-left"></i> Anterior
                        </button>
                        <div v-else class="hidden sm:block"></div>

                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <button
                                v-if="currentStep < 7"
                                type="button"
                                @click="nextStep"
                                :disabled="checkingStep2"
                                class="w-full sm:w-auto px-8 py-3.5 rounded-2xl bg-primary-600 hover:bg-primary-500 text-white font-black text-xs uppercase tracking-widest transition-all shadow-lg shadow-primary-600/30 flex items-center justify-center gap-2 disabled:opacity-60"
                            >
                                <i v-if="checkingStep2" class="fas fa-circle-notch fa-spin"></i>
                                <span>Siguiente</span>
                                <i v-if="!checkingStep2" class="fas fa-arrow-right"></i>
                            </button>

                            <button
                                v-else
                                type="button"
                                @click="handleFormSubmit"
                                :disabled="form.processing"
                                class="w-full sm:w-auto px-10 py-3.5 rounded-2xl bg-emerald-600 hover:bg-emerald-500 active:scale-95 text-white font-black text-xs uppercase tracking-widest transition-all shadow-lg shadow-emerald-600/30 flex items-center justify-center gap-2 disabled:opacity-50"
                            >
                                <i v-if="form.processing" class="fas fa-circle-notch fa-spin"></i>
                                <i v-else class="fas fa-clipboard-check text-base"></i>
                                Revisar y Guardar Estudiante
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal de Revisión y Confirmación Final -->
        <ConfirmationModal
            :show="showConfirmationModal"
            :form="form"
            :selected-guardian="selectedGuardian"
            :communities="communities"
            :submitting="form.processing"
            @close="showConfirmationModal = false"
            @confirm="confirmAndSubmit"
            @go-to-step="goToStep"
        />
    </AppLayout>
</template>
