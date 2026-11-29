export const emailOk = (v) => /^\S+@\S+\.\S+$/.test(v || '')
export const passwordOk = (v) => (v || '').length >= 8 && /[A-Za-z]/.test(v) && /\d/.test(v)
export const phoneOk = (v) => !v || (v.length <= 20 && /^[0-9+\s-]+$/.test(v))
/** Telepon wajib (daftar mandiri): 8–20 karakter, angka/spasi/+/-. */
export const phoneRequiredOk = (v) => (v || '').trim().length >= 8 && phoneOk(v.trim())
export const hasErrors = (e) => Object.keys(e).length > 0
