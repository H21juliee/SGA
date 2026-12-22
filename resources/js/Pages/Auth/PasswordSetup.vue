<script setup>
import { ref } from 'vue'
import { useForm } from '@inertiajs/vue3'

const props = defineProps({
    questions: Array,
    userName: String,
})

const form = useForm({
    password: '',
    password_confirmation: '',
    question_1: '',
    answer_1: '',
    question_2: '',
    answer_2: '',
})

const step = ref(1) // 1 = password, 2 = security questions
const showPassword = ref(false)
const showPasswordConfirmation = ref(false)

function goToStep2() {
    if (!form.password || !form.password_confirmation) return
    if (form.password !== form.password_confirmation) {
        form.setError('password_confirmation', 'Las contraseñas no coinciden.')
        return
    }
    if (form.password.length < 8) {
        form.setError('password', 'La contraseña debe tener al menos 8 caracteres.')
        return
    }
    form.clearErrors()
    step.value = 2
}

function submit() {
    form.post('/password/setup')
}
</script>

<template>
    <div class="min-h-screen bg-[var(--ui-bg-main)] text-main flex items-center justify-center px-4 py-8 relative overflow-hidden">
        <div class="relative w-full max-w-lg animate-fade-in-up">
            <!-- Logo & Brand -->
            <div class="text-center mb-7">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl btn-inst mb-4">
                    <i class="fas fa-shield-alt text-2xl text-white"></i>
                </div>
                <h1 class="text-2xl font-extrabold text-main tracking-tight">
                    Configuración <span class="text-inst">Inicial</span>
                </h1>
                <p class="text-muted font-medium text-sm mt-1.5">
                    Bienvenido(a), <span class="text-main font-semibold">{{ userName }}</span>. Antes de continuar, configura tu seguridad.
                </p>
            </div>

            <!-- Progress Steps -->
            <div class="flex items-center justify-center gap-3 mb-6">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all"
                         :class="step === 1 ? 'btn-inst' : 'bg-[#28A745] text-white'">
                        <i v-if="step > 1" class="fas fa-check text-[10px]"></i>
                        <span v-else>1</span>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider" :class="step === 1 ? 'text-inst' : 'text-[var(--status-success-text)]'">Contraseña</span>
                </div>
                <div class="w-12 h-[2px] bg-[var(--ui-border)] rounded-full overflow-hidden">
                    <div class="h-full bg-[#003399] dark:bg-[#3B76F6] transition-all duration-500" :style="{ width: step >= 2 ? '100%' : '0%' }"></div>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold transition-all"
                         :class="step === 2 ? 'btn-inst' : 'bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] text-muted'">
                        2
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider" :class="step === 2 ? 'text-inst' : 'text-muted'">Seguridad</span>
                </div>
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
                    <!-- Step 1: Password -->
                    <div v-show="step === 1" class="space-y-5">
                        <div class="text-center mb-2">
                            <h2 class="text-base font-extrabold text-main">Establece tu contraseña privada</h2>
                            <p class="text-xs text-muted font-medium mt-1">Esta contraseña será solo tuya. Nadie más la conocerá.</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-muted uppercase tracking-wider ml-1">Nueva Contraseña</label>
                            <div class="relative group">
                                <input v-model="form.password" :type="showPassword ? 'text' : 'password'" required
                                       class="w-full pl-11 pr-11 py-3.5 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all placeholder:text-muted/60"
                                       placeholder="Escribe tu nueva contraseña">
                                <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-muted group-focus-within:text-inst transition-colors"></i>
                                <button type="button" @click="showPassword = !showPassword"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-muted hover:text-inst transition-colors p-1 cursor-pointer"
                                        :title="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                                    <i class="fas" :class="showPassword ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="text-xs text-[var(--status-danger)] font-bold mt-1 ml-1">{{ form.errors.password }}</p>
                        </div>

                        <div class="space-y-1.5">
                            <label class="text-[11px] font-bold text-muted uppercase tracking-wider ml-1">Confirmar Contraseña</label>
                            <div class="relative group">
                                <input v-model="form.password_confirmation" :type="showPasswordConfirmation ? 'text' : 'password'" required
                                       class="w-full pl-11 pr-11 py-3.5 bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] rounded-xl text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:bg-[var(--ui-bg-surface)] focus:ring-0 outline-none transition-all placeholder:text-muted/60"
                                       placeholder="Repite tu contraseña">
                                <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-muted group-focus-within:text-inst transition-colors"></i>
                                <button type="button" @click="showPasswordConfirmation = !showPasswordConfirmation"
                                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-muted hover:text-inst transition-colors p-1 cursor-pointer"
                                        :title="showPasswordConfirmation ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                                    <i class="fas" :class="showPasswordConfirmation ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            <p v-if="form.errors.password_confirmation" class="text-xs text-[var(--status-danger)] font-bold mt-1 ml-1">{{ form.errors.password_confirmation }}</p>
                        </div>

                        <div class="bg-[var(--ui-bg-subtle)] rounded-xl p-3.5 border border-[var(--ui-border)]">
                            <p class="text-[11px] font-medium text-muted leading-relaxed">
                                <i class="fas fa-info-circle text-inst mr-1"></i>
                                La contraseña debe tener mínimo 8 caracteres e incluir: mayúsculas, minúsculas, números y símbolos (ej. @, #, $).
                            </p>
                        </div>

                        <button @click="goToStep2" type="button"
                                class="w-full py-3.5 px-6 rounded-xl text-xs font-bold uppercase tracking-wider btn-inst flex items-center justify-center gap-2.5 cursor-pointer">
                            <span>Siguiente</span>
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>

                    <!-- Step 2: Security Questions -->
                    <form v-show="step === 2" @submit.prevent="submit" class="space-y-5">
                        <div class="text-center mb-2">
                            <h2 class="text-base font-extrabold text-main">Preguntas de Seguridad</h2>
                            <p class="text-xs text-muted font-medium mt-1">Estas preguntas te permitirán recuperar tu contraseña si la olvidas.</p>
                        </div>

                        <!-- Question 1 -->
                        <div class="space-y-3 bg-[var(--ui-bg-subtle)] rounded-2xl p-4 border border-[var(--ui-border)]">
                            <h3 class="text-[10px] font-bold text-inst uppercase tracking-widest">Pregunta 1</h3>
                            <div class="space-y-1.5">
                                <div class="relative">
                                    <select v-model="form.question_1"
                                            class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer">
                                        <option value="">Selecciona una pregunta...</option>
                                        <option v-for="q in questions" :key="q" :value="q" :disabled="q === form.question_2">{{ q }}</option>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-muted pointer-events-none"></i>
                                </div>
                                <p v-if="form.errors.question_1" class="text-xs text-[var(--status-danger)] font-bold ml-1">{{ form.errors.question_1 }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <input v-model="form.answer_1" type="text" placeholder="Tu respuesta..."
                                       class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all">
                                <p v-if="form.errors.answer_1" class="text-xs text-[var(--status-danger)] font-bold ml-1">{{ form.errors.answer_1 }}</p>
                            </div>
                        </div>

                        <!-- Question 2 -->
                        <div class="space-y-3 bg-[var(--ui-bg-subtle)] rounded-2xl p-4 border border-[var(--ui-border)]">
                            <h3 class="text-[10px] font-bold text-inst uppercase tracking-widest">Pregunta 2</h3>
                            <div class="space-y-1.5">
                                <div class="relative">
                                    <select v-model="form.question_2"
                                            class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all appearance-none cursor-pointer">
                                        <option value="">Selecciona una pregunta...</option>
                                        <option v-for="q in questions" :key="q" :value="q" :disabled="q === form.question_1">{{ q }}</option>
                                    </select>
                                    <i class="fas fa-chevron-down absolute right-4 top-1/2 -translate-y-1/2 text-muted pointer-events-none"></i>
                                </div>
                                <p v-if="form.errors.question_2" class="text-xs text-[var(--status-danger)] font-bold ml-1">{{ form.errors.question_2 }}</p>
                            </div>
                            <div class="space-y-1.5">
                                <input v-model="form.answer_2" type="text" placeholder="Tu respuesta..."
                                       class="w-full bg-[var(--ui-bg-surface)] border border-[var(--ui-border)] rounded-xl px-4 py-3 text-main text-sm font-semibold focus:border-[#003399] dark:focus:border-[#7BA8FF] focus:ring-0 outline-none transition-all">
                                <p v-if="form.errors.answer_2" class="text-xs text-[var(--status-danger)] font-bold ml-1">{{ form.errors.answer_2 }}</p>
                            </div>
                        </div>

                        <div class="bg-[var(--status-warning-soft)] rounded-xl p-3.5 border border-[#FFC107]/25">
                            <p class="text-[11px] font-semibold text-[var(--status-warning-text)] leading-relaxed">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                Recuerda bien tus respuestas. Son la única forma de recuperar tu contraseña sin ayuda del administrador.
                            </p>
                        </div>

                        <div class="flex gap-3">
                            <button @click="step = 1" type="button"
                                    class="px-5 py-3.5 rounded-xl text-xs font-bold uppercase tracking-wider text-main bg-[var(--ui-bg-subtle)] border border-[var(--ui-border)] hover:opacity-80 transition cursor-pointer">
                                <i class="fas fa-arrow-left mr-1"></i> Atrás
                            </button>
                            <button type="submit" :disabled="form.processing"
                                    class="flex-1 py-3.5 px-6 rounded-xl text-xs font-bold uppercase tracking-wider btn-inst disabled:opacity-50 flex items-center justify-center gap-2.5 cursor-pointer">
                                <template v-if="!form.processing">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Completar Configuración</span>
                                </template>
                                <template v-else>
                                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                    </svg>
                                    <span>Guardando...</span>
                                </template>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Footer -->
            <div class="text-center mt-8">
                <p class="text-muted font-bold text-[10px] uppercase tracking-[0.2em]">
                    LEMBRA © 2026 — Configuración de Seguridad
                </p>
            </div>
        </div>
    </div>
</template>