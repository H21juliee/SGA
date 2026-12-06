export const venezuelanPhoneRegex = /^(0412|0414|0424|0416|0426|02\d{2})-\d{7}$/

export function allowOnlyNumbersKey(e) {
    if (['Backspace', 'Delete', 'Tab', 'Escape', 'Enter', 'ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Home', 'End'].includes(e.key)) {
        return
    }
    if (e.ctrlKey || e.metaKey) {
        return
    }
    if (!/^[0-9]$/.test(e.key)) {
        e.preventDefault()
    }
}

export function formatVenezuelanPhone(value) {
    if (!value) return ''
    let val = String(value).replace(/[^0-9]/g, '')
    if (val.length > 0 && val[0] !== '0') {
        val = '0' + val
    }
    if (val.length > 4) {
        val = val.substring(0, 4) + '-' + val.substring(4)
    }
    if (val.length > 12) {
        val = val.substring(0, 12)
    }
    return val
}
