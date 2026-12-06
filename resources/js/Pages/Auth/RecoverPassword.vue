<script setup>
import { ref, computed } from 'vue'
import { router, usePage, useForm } from '@inertiajs/vue3'

const page = usePage()

const props = defineProps({
    step: { type: Number, default: 1 },
    userId: Number,
    userName: String,
    questions: Array,
})

const currentStep = ref(props.step || 1)

// Step 1: Find user by cedula (Homologado con Usuarios / Estudiantes / Representantes)
const docType = ref('V')
const docNumber = ref('')
const docError = ref('')

const docPlaceholder = computed(() => {
    switch (docType.value) {
        case 'V': return 'Ej: 18456789 (6-9 dígitos)'
        case 'E': return 'Ej: 84550210 (6-9 dígitos)'
        case 'P': return 'Ej: AB1234567 (6-15 caracteres)'
        default: return 'Ej: 18456789'
    }
})

const docMaxLength = computed(() => (docType.value === 'P' ? 15 : 9))

const cedulaForm = useForm({ cedula: '' })

function syncCedulaField() {
    const cleanNum = docNumber.value.trim()
    cedulaForm.cedula = cleanNum ? `${docType.value}-${cleanNum}` : ''
}

function allowOnlyDocKey(e) {
    if (['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)) {
        return
    }
    if (e.ctrlKey || e.metaKey) {
        return
    }
    if (docType.value === 'P') {
        if (!/^[a-zA-Z0-9]$/.test(e.key)) e.preventDefault()
    } else {
        if (!/^[0-9]$/.test(e.key)) e.preventDefault()
    }
}

function onDocTypeChange() {
    docError.value = ''
    if (docType.value !== 'P') {
        docNumber.value = docNumber.value.replace(/[^0-9]/g, '').slice(0, 9)
    } else {
        docNumber.value = docNumber.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 15)
    }
    syncCedulaField()
}

function onDocNumberInput(e) {
    let val = (e.target.value || '').toUpperCase()
    if (docType.value === 'P') {
        val = val.replace(/[^A-Z0-9]/g, '').slice(0, 15)
    } else {
        val = val.replace(/[^0-9]/g, '').slice(0, 9)
    }
    docNumber.value = val
    e.target.value = val
    docError.value = ''
    if (cedulaForm.errors.cedula) cedulaForm.clearErrors('cedula')
    syncCedulaField()
}

function validateDocNumber() {
    const num = docNumber.value.trim()
    if (!num) {
        docError.value = 'El número de documento es obligatorio.'
        return false
    }
    if (docType.value === 'P') {
        if (!/^[A-Z0-9]{6,15}$/.test(num)) {
            docError.value = 'El pasaporte debe tener entre 6 y 15 caracteres alfanuméricos.'
            return false
        }
    } else {
        if (!/^\d{6,9}$/.test(num)) {
            docError.value = 'La cédula debe contener entre 6 y 9 dígitos numéricos.'
            return false
        }
    }
    docError.value = ''
    return true
}

function findUser() {
    syncCedulaField()
    if (!validateDocNumber()) {
        cedulaForm.setError('cedula', docError.value)
        return
    }

    cedulaForm.post('/password/recover/find', {
        preserveState: true,
    })
}

// Step 2+3: Answer questions and set new password
const resetForm = useForm({
    user_id: props.userId || '',
    answer_1: '',
    answer_2: '',
    password: '',
    password_confirmation: '',
})

const showPasswordFields = ref(false)

function submitReset() {
    resetForm.user_id = props.userId
    resetForm.post('/password/recover/reset')
}
</script>

<template>
    <div class="min-h-screen bg-[var(--ui-bg-main)] text-main flex items-center justify-center px-4 py-8 relative overflow-hidden">
        <div class="relative w-full max-w-lg animate-fade-in-up">
            <!-- Logo & Brand -->
            <div class="text-center mb-7">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl kpi-icon-warning mb-4">
                    <i class="fas fa-key text-2xl"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-main tracking-tight">
                    Recuperar <span class="text-inst">Contraseña</span>
                </h1>
                <p class="text-muted font-medium text-sm mt-1.5">Responde tus preguntas de seguridad para restablecer tu clave.</p>
            </div>

            <!-- Flash success from redirect -->
            <div v-if="page.props.flash?.success" class="mb-5 bg-[var(--status-success-soft)] border border-[#28A745]/25 rounded-2xl p-4 text-center animate-fade-in-up">
                <p class="text-sm font-bold text-[var(--status-success-text)]"><i class="fas fa-check-circle mr-2"></i>{{ page.props.flash.success }}</p>
            </div>

            <!-- Form Card -->
            <div class="card-modern rounded-3xl overflow-hidden">
                <div class="tricolor-ribbon">
                    <span></span>
                    <span>
                        <i class="tricolor-star"></i><i class="tricolor-star"></i><i class="tricolor-star"></i><i class="tricolor-star"></i>
                        <i class="tricolor-star"></i><i class="tricolor-star"></i><i class="tricolor-star"></i><i class="tricolor-star"></i>
                    </span>
                    <span></span>
                </div>

                <div class="p-7 sm:p-9">
                    <!-- Step 1: Enter Cedula -->
                    <div v-if="!props.questions" class="space-y-5">
                        <div class="text-center mb-2">
                            <h2 class="text-base font-extrabold text-main">Identifícate</h2>
                            <p class="text-xs text-muted font-medium mt-1">Ingresa tu cédula para buscar tu cuenta.</p>
                        </div>

                        <form @submit.prevent="findUser" novalidate class="space-y-5">
                            <div class="space-y-1.5">
                                <label class="text-[11px] font-bold text-muted uppercase tracking-wider ml-1">
                                    Cédula de Identidad <span class="text-[var(--status-danger)]">*</span>
                                </label>
                                <div class="flex gap-2">
                                    <select
                                        v-model="docType"
                                        @change="onDocTypeChange"
                                        class="w-24 shrink-0 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-3 py-3 text-main text-sm font-bold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] outline-none transition-all cursor-pointer"
                                    >
                                        <option value="V">V -</option>
                                        <option value="E">E -</option>
                                        <option value="P">P -</option>
                                    </select>
                                    <div class="relative flex-1">
                                        <input
                                            :value="docNumber"
                                            @keydown="allowOnlyDocKey"
                                            @input="onDocNumberInput"
                                            @blur="validateDocNumber"
                                            type="text"
                                            :maxlength="docMaxLength"
                                            :placeholder="docPlaceholder"
                                            class="w-full pl-11 pr-4 py-3 bg-[var(--ui-bg-subtle)] border rounded-xl text-main text-sm font-semibold focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all"
                                            :class="(docError || cedulaForm.errors.cedula) ? 'border-[#DC3545] focus:border-[#DC3545]' : 'border-[var(--ui-border)] focus:border-[#003399] dark:focus:border-[#7BA8FF]'"
                                        >
                                        <i class="fas fa-id-card absolute left-4 top-1/2 -translate-y-1/2 text-muted pointer-events-none"></i>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between px-1">
                                    <p v-if="docError || cedulaForm.errors.cedula" class="text-xs font-bold text-[var(--status-danger)]">
                                        {{ docError || cedulaForm.errors.cedula }}
                                    </p>
                                    <p v-else class="text-[10px] font-bold text-muted">
                                        Formato: <span class="text-main">{{ cedulaForm.cedula || `${docType}-XXXXXXXX` }}</span>
                                    </p>
                                </div>
                            </div>

                            <button type="submit" :disabled="cedulaForm.processing"
                                    class="w-full py-3.5 px-6 rounded-xl text-xs font-bold uppercase tracking-wider btn-inst disabled:opacity-50 flex items-center justify-center gap-2.5 cursor-pointer">
                                <template v-if="!cedulaForm.processing">
                                    <i class="fas fa-search"></i>
                                    <span>Buscar mi cuenta</span>
                                </template>
                                <template v-else>
                                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                    <span>Buscando...</span>
                                </template>
                            </button>
                        </form>
                    </div>

                    <!-- Step 2+3: Answer Questions + New Password -->
                    <div v-else class="space-y-5">
                        <div class="text-center mb-2">
                            <div class="inline-flex items-center gap-2 bg-[var(--status-success-soft)] text-[var(--status-success-text)] px-4 py-1.5 rounded-full text-xs font-bold mb-3 border border-[#28A745]/20">
                                <i class="fas fa-user-check"></i>
                                <span>{{ userName }}</span>
                            </div>
                            <h2 class="text-base font-extrabold text-main">Responde tus preguntas</h2>
                            <p class="text-xs text-muted font-medium mt-1">Verifica tu identidad respondiendo las preguntas que configuraste.</p>
                        </div>

                        <form @submit.prevent="submitReset" class="space-y-4">
                            <!-- Question 1 -->
                            <div class="space-y-2 bg-[var(--ui-bg-subtle)] rounded-2xl p-4 border border-[var(--ui-border)]">
                                <label class="text-[10px] font-bold text-inst uppercase tracking-wider">{{ questions[0]?.question }}</label>
                                <input v-model="resetForm.answer_1" type="text" required placeholder="Tu respuesta..."
                                       class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all">
                            </div>

                            <!-- Question 2 -->
                            <div class="space-y-2 bg-[var(--ui-bg-subtle)] rounded-2xl p-4 border border-[var(--ui-border)]">
                                <label class="text-[10px] font-bold text-inst uppercase tracking-wider">{{ questions[1]?.question }}</label>
                                <input v-model="resetForm.answer_2" type="text" required placeholder="Tu respuesta..."
                                       class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all">
                            </div>

                            <!-- Error for incorrect answers -->
                            <p v-if="resetForm.errors.answers" class="bg-[var(--status-danger-soft)] border border-[#DC3545]/25 rounded-xl p-3.5 text-xs text-[var(--status-danger)] font-bold">
                                <i class="fas fa-exclamation-circle mr-1"></i> {{ resetForm.errors.answers }}
                            </p>

                            <!-- New Password -->
                            <div class="space-y-3 pt-2 border-t border-[var(--ui-border)]">
                                <h3 class="text-sm font-extrabold text-main pt-1">Nueva Contraseña</h3>

                                <div class="space-y-1.5">
                                    <input v-model="resetForm.password" type="password" required placeholder="Nueva contraseña"
                                           class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all">
                                    <p v-if="resetForm.errors.password" class="text-xs text-[var(--status-danger)] font-bold ml-1">{{ resetForm.errors.password }}</p>
                                </div>
                                <div class="space-y-1.5">
                                    <input v-model="resetForm.password_confirmation" type="password" required placeholder="Confirmar contraseña"
                                           class="w-full bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all">
                                </div>

                                <div class="bg-[var(--ui-bg-subtle)] rounded-xl p-3 border border-[var(--ui-border)]">
                                    <p class="text-[11px] font-medium text-muted leading-relaxed">
                                        <i class="fas fa-info-circle text-inst mr-1"></i>
                                        Mínimo 8 caracteres, con mayúsculas, minúsculas, números y símbolos.
                                    </p>
                                </div>
                            </div>

                            <button type="submit" :disabled="resetForm.processing"
                                    class="w-full py-3.5 px-6 rounded-xl text-xs font-bold uppercase tracking-wider btn-inst disabled:opacity-50 flex items-center justify-center gap-2.5 cursor-pointer">
                                <template v-if="!resetForm.processing">
                                    <i class="fas fa-save"></i>
                                    <span>Guardar Nueva Contraseña</span>
                                </template>
                                <template v-else>
                                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                    <span>Verificando...</span>
                                </template>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Back to Login -->
            <div class="text-center mt-6">
                <a href="/login" class="text-xs font-bold text-inst hover:underline transition-colors uppercase tracking-wider">
                    <i class="fas fa-arrow-left mr-1"></i> Volver al inicio de sesión
                </a>
            </div>

            <!-- Footer -->
            <div class="text-center mt-5">
                <p class="text-muted font-bold text-[10px] uppercase tracking-[0.2em]">
                    LEMBRA © 2026 — Recuperación de Acceso
                </p>
            </div>
        </div>
    </div>
</template>