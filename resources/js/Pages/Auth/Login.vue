<script setup>
import { ref, computed } from 'vue'
import { useForm, usePage } from '@inertiajs/vue3'
import { useTheme } from '@/Composables/useTheme'

const page = usePage()
const { theme, toggleTheme } = useTheme()

const form = useForm({
    email: '',
    password: '',
    remember: false,
})

const clientErrors = ref({
    email: '',
    password: '',
})

const touched = ref({
    email: false,
    password: false,
})

// Regex que exige formato completo: usuario@dominio.extension (evita errores como usuario@gmailcom)
const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/

function validateEmail(showIfEmpty = true) {
    const val = (form.email || '').trim()
    if (!val) {
        clientErrors.value.email = showIfEmpty ? 'Por favor, ingresa tu correo electrónico.' : ''
        return false
    }
    if (!emailRegex.test(val)) {
        clientErrors.value.email = 'Ingresa un correo electrónico válido (ej. usuario@colegio.com).'
        return false
    }
    clientErrors.value.email = ''
    return true
}

function validatePassword(showIfEmpty = true) {
    const val = form.password || ''
    if (!val) {
        clientErrors.value.password = showIfEmpty ? 'Por favor, ingresa tu contraseña.' : ''
        return false
    }
    clientErrors.value.password = ''
    return true
}

function onEmailInput() {
    form.clearErrors('email')
    if (touched.value.email) {
        validateEmail(false)
    } else {
        clientErrors.value.email = ''
    }
}

function onEmailBlur() {
    touched.value.email = true
    validateEmail(true)
}

function onPasswordInput() {
    form.clearErrors('password')
    if (touched.value.password) {
        validatePassword(false)
    } else {
        clientErrors.value.password = ''
    }
}

function onPasswordBlur() {
    touched.value.password = true
    validatePassword(true)
}

// Errores combinados (frontend y backend)
const emailError = computed(() => {
    if (clientErrors.value.email) return clientErrors.value.email
    // Si el backend arrojó un error específico de formato o campo requerido
    if (form.errors.email && form.errors.email !== 'Las credenciales proporcionadas no coinciden con nuestros registros.') {
        return form.errors.email
    }
    return ''
})

const passwordError = computed(() => {
    return clientErrors.value.password || form.errors.password || ''
})

// Error global de autenticación fallida
const authError = computed(() => {
    return form.errors.email === 'Las credenciales proporcionadas no coinciden con nuestros registros.'
        ? form.errors.email
        : ''
})

function submit() {
    touched.value.email = true
    touched.value.password = true
    form.clearErrors()

    const isEmailValid = validateEmail(true)
    const isPasswordValid = validatePassword(true)

    if (!isEmailValid || !isPasswordValid) {
        if (!isEmailValid) {
            document.getElementById('email')?.focus()
        } else if (!isPasswordValid) {
            document.getElementById('password')?.focus()
        }
        return
    }

    form.email = form.email.trim()

    form.post('/login', {
        preserveScroll: true,
        onFinish: () => {
            form.password = ''
            touched.value.password = false
        },
    })
}
</script>

<template>
    <div class="min-h-screen bg-[var(--ui-bg-main)] text-main flex items-center justify-center px-4 py-8 relative overflow-hidden">
        <!-- Botón Claro / Oscuro -->
        <button
            type="button"
            @click="toggleTheme"
            :title="theme === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
            class="fixed top-4 right-4 z-20 w-9 h-9 rounded-xl bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted hover:text-inst flex items-center justify-center shadow-sm transition cursor-pointer"
        >
            <svg v-if="theme === 'dark'" class="w-4 h-4 text-[#FFD43B]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="4" />
                <path stroke-linecap="round" d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41" />
            </svg>
            <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
            </svg>
        </button>

        <div class="relative w-full max-w-4xl animate-fade-in-up">
            <!-- Wide Form Card -->
            <div class="card-modern rounded-3xl relative overflow-hidden flex flex-col">
                <!-- Cintillo tricolor institucional -->
                <div class="tricolor-ribbon">
                    <span></span>
                    <span>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                        <i class="tricolor-star"></i>
                    </span>
                    <span></span>
                </div>

                <div class="flex flex-col md:flex-row">
                    <!-- Left Side: Branding -->
                    <div class="md:w-1/2 p-8 lg:p-12 flex flex-col items-center justify-center bg-[var(--ui-bg-subtle)] border-b md:border-b-0 md:border-r border-[var(--ui-border)] relative overflow-hidden">
                        <!-- School Logo (if uploaded) -->
                        <template v-if="$page.props.school?.logo_path">
                            <div class="relative z-10 text-center">
                                <img :src="'/storage/' + $page.props.school.logo_path" alt="Logo del Plantel" class="w-auto h-40 md:h-48 object-contain drop-shadow-lg rounded-2xl mx-auto" />
                                <h1 class="text-2xl font-extrabold text-inst tracking-tight leading-tight text-center mt-5">
                                    LEMBRA
                                </h1>
                                <p class="text-xs font-bold text-main mt-1">
                                    Liceo “Luis Enrique Márquez Barillas”
                                </p>
                                <p class="text-[11px] font-semibold text-muted uppercase tracking-wider mt-0.5">
                                    Registro y Control Académico
                                </p>
                                <div class="mt-4 inline-block px-4 py-1.5 rounded-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-xs italic text-muted">
                                    “Registro académico confiable, gestión escolar transparente.”
                                </div>
                            </div>
                        </template>
                        
                        <!-- LEMBRA Official Logo -->
                        <template v-else>
                            <div class="text-center flex flex-col items-center justify-center p-2">
                                <img 
                                    src="/images/lembra-logo.png" 
                                    alt="LEMBRA — Registro y Control Académico" 
                                    class="w-36 h-36 sm:w-44 sm:h-44 rounded-3xl object-cover drop-shadow-xl hover:scale-105 transition-transform duration-500 border border-[var(--ui-border)]" 
                                />
                                <h1 class="text-2xl font-extrabold text-inst tracking-tight leading-tight mt-5">
                                    LEMBRA
                                </h1>
                                <p class="text-xs font-bold text-main mt-1">
                                    Liceo “Luis Enrique Márquez Barillas”
                                </p>
                                <p class="text-[11px] font-semibold text-muted uppercase tracking-wider mt-0.5">
                                    Registro y Control Académico
                                </p>
                                <div class="mt-4 inline-block px-4 py-1.5 rounded-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-xs italic text-muted">
                                    “Registro académico confiable, gestión escolar transparente.”
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Right Side: Login Form -->
                    <div class="md:w-1/2 p-8 lg:p-12 bg-[var(--ui-bg-surface)]">
                        <div class="mb-7">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-6 rounded-full bg-[#003399] dark:bg-[#3B76F6]"></span>
                                <h2 class="text-xl font-extrabold text-main">Bienvenido</h2>
                            </div>
                            <p class="text-muted font-bold text-[11px] mt-1.5 uppercase tracking-widest">Ingresa tus credenciales</p>
                        </div>

                        <!-- Banner de Alerta de Credenciales Incorrectas -->
                        <div v-if="authError" class="mb-5 p-3.5 rounded-2xl bg-[var(--status-danger-soft)] border border-[#DC3545]/25 text-[var(--status-danger)] text-xs font-bold flex items-center gap-3 animate-fade-in-up">
                            <div class="w-8 h-8 rounded-xl bg-[#DC3545] text-white flex items-center justify-center shrink-0">
                                <i class="fas fa-exclamation-triangle text-xs"></i>
                            </div>
                            <span class="leading-tight">{{ authError }}</span>
                        </div>

                        <form novalidate @submit.prevent="submit" class="space-y-5">
                            <!-- Email -->
                            <div class="space-y-1.5">
                                <label for="email" class="text-[11px] font-bold text-muted uppercase tracking-wider ml-1">Correo Electrónico</label>
                                <div class="relative group">
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        autofocus
                                        autocomplete="email"
                                        @input="onEmailInput"
                                        @blur="onEmailBlur"
                                        class="w-full pl-11 pr-4 py-3.5 bg-[var(--ui-bg-subtle)] border rounded-xl text-main text-sm font-semibold focus:ring-0 outline-none transition-all placeholder:text-muted/60"
                                        :class="emailError ? 'border-[#DC3545] focus:border-[#DC3545]' : 'border-[var(--ui-border)] focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)]'"
                                        placeholder="nombre@colegio.com"
                                    />
                                    <i
                                        class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 transition-colors"
                                        :class="emailError ? 'text-[#DC3545]' : 'text-muted group-focus-within:text-inst'"
                                    ></i>
                                </div>
                                <p v-if="emailError" class="mt-1 text-xs font-bold text-[var(--status-danger)] flex items-center gap-1.5 ml-1">
                                    <i class="fas fa-exclamation-circle text-[11px] shrink-0"></i>
                                    <span>{{ emailError }}</span>
                                </p>
                            </div>

                            <!-- Password -->
                            <div class="space-y-1.5">
                                <label for="password" class="text-[11px] font-bold text-muted uppercase tracking-wider ml-1">Contraseña</label>
                                <div class="relative group">
                                    <input
                                        id="password"
                                        v-model="form.password"
                                        type="password"
                                        autocomplete="current-password"
                                        @input="onPasswordInput"
                                        @blur="onPasswordBlur"
                                        class="w-full pl-11 pr-4 py-3.5 bg-[var(--ui-bg-subtle)] border rounded-xl text-main text-sm font-semibold focus:ring-0 outline-none transition-all placeholder:text-muted/60"
                                        :class="passwordError ? 'border-[#DC3545] focus:border-[#DC3545]' : 'border-[var(--ui-border)] focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)]'"
                                        placeholder="••••••••"
                                    />
                                    <i
                                        class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 transition-colors"
                                        :class="passwordError ? 'text-[#DC3545]' : 'text-muted group-focus-within:text-inst'"
                                    ></i>
                                </div>
                                <p v-if="passwordError" class="mt-1 text-xs font-bold text-[var(--status-danger)] flex items-center gap-1.5 ml-1">
                                    <i class="fas fa-exclamation-circle text-[11px] shrink-0"></i>
                                    <span>{{ passwordError }}</span>
                                </p>
                            </div>

                            <!-- Remember & Forgot -->
                            <div class="flex items-center justify-between px-1">
                                <label class="flex items-center gap-2.5 cursor-pointer group">
                                    <div class="relative">
                                        <input
                                            v-model="form.remember"
                                            type="checkbox"
                                            class="peer sr-only"
                                        />
                                        <div class="w-5 h-5 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-md peer-checked:bg-[#003399] dark:peer-checked:bg-[#2563EB] peer-checked:border-transparent transition-all"></div>
                                        <i class="fas fa-check absolute inset-0 text-[10px] text-white flex items-center justify-center opacity-0 peer-checked:opacity-100 transition-opacity"></i>
                                    </div>
                                    <span class="text-xs font-semibold text-muted group-hover:text-main transition-colors">Recordarme</span>
                                </label>
                                <a v-if="$page.props.security_questions_enabled" href="/password/recover" class="text-xs font-bold text-inst hover:underline uppercase tracking-wider">¿Olvidaste tu clave?</a>
                            </div>

                            <!-- Submit -->
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="w-full py-3.5 px-6 rounded-xl text-xs font-bold uppercase tracking-wider btn-inst disabled:opacity-50 mt-2 flex items-center justify-center gap-2.5 cursor-pointer"
                            >
                                <template v-if="!form.processing">
                                    <span>Ingresar al Sistema</span>
                                    <i class="fas fa-arrow-right"></i>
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

            <!-- Footer -->
            <div class="text-center mt-8">
                <p class="text-muted font-bold text-[10px] uppercase tracking-[0.2em]">
                    LEMBRA © 2026 — Registro y Control Académico
                </p>
            </div>
        </div>
    </div>
</template>

