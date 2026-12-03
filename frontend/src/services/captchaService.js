import api from './api'
// Jenis CAPTCHA aktif: { driver: 'recaptcha' } atau
// { driver: 'math', captcha_id, image (SVG data URI), expires_in }. Jawaban soal hitung tetap di server.
export const get = () => api.get('/captcha').then((r) => r.data.data)
