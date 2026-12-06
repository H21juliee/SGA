import { nextTick } from 'vue'

/**
 * Desplaza suavemente la pantalla hacia el primer campo con error visible
 * dentro del contenedor indicado y enfoca su control interactivo.
 */
export async function scrollToFirstError(container = null) {
    await nextTick()
    const root = container || document
    const candidates = root.querySelectorAll(
        'p.text-red-500, p.text-red-600, [class*="border-red-"], .text-\\[var\\(--status-danger\\)\\]'
    )

    let errEl = null
    for (const el of candidates) {
        // Ignorar elementos ocultos (por ejemplo, pasos con v-show="false")
        if (el.offsetParent === null && el.getClientRects().length === 0) {
            continue
        }
        // Ignorar asteriscos de campo obligatorio
        if (el.textContent && el.textContent.trim() === '*') {
            continue
        }
        errEl = el
        break
    }

    if (!errEl) return

    const fieldGroup = errEl.closest('.space-y-1\\.5, .space-y-2, .space-y-4') || errEl
    fieldGroup.scrollIntoView({ behavior: 'smooth', block: 'center' })

    const input = fieldGroup.querySelector('input:not([disabled]), select:not([disabled]), textarea:not([disabled])')
    if (input && typeof input.focus === 'function') {
        input.focus({ preventScroll: true })
    }
}
