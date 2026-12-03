import api from './api'
// captcha: { captcha_id, captcha_answer } dari CaptchaField.
export const login = (email, password, captcha = {}) =>
  api.post('/login', { email, password, ...captcha }).then((r) => r.data)
// Tahap kedua login admin. ticket dari balasan /login ({ two_factor: { mode, ticket } }).
export const twoFactorChallenge = (payload) =>
  api.post('/two-factor/challenge', payload).then((r) => r.data)
export const twoFactorSetup = (ticket) =>
  api.post('/two-factor/setup', { ticket }).then((r) => r.data.data)
export const twoFactorConfirm = (ticket, code) =>
  api.post('/two-factor/setup/confirm', { ticket, code }).then((r) => r.data)
// OTP verifikasi email (anggota daftar mandiri).
export const sendEmailCode = () => api.post('/email/verification/send').then((r) => r.data)
export const verifyEmailCode = (code) =>
  api.post('/email/verification/verify', { code }).then((r) => r.data.data)
export const register = (payload) => api.post('/register', payload).then((r) => r.data)
export const logout = () => api.post('/logout')
export const me = () => api.get('/me').then((r) => r.data.data)
export const changePassword = (payload) => api.put('/me/password', payload).then((r) => r.data)
export const updateProfile = (payload) => api.put('/me/profile', payload).then((r) => r.data)
