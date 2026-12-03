import api from './api'
export const list = (params) => api.get('/loans', { params }).then((r) => r.data)
export const get = (id) => api.get(`/loans/${id}`).then((r) => r.data.data)
export const place = (bookIds) => api.post('/loans', { book_ids: bookIds }).then((r) => r.data.data)
// payload = { pickup_code | pickup_code_skipped, identity_type, identity_checked }.
// Data identitas hanya untuk anggota yang belum terverifikasi.
export const handover = (id, payload = {}) =>
  api.put(`/loans/${id}/handover`, payload).then((r) => r.data.data)
export const returnItems = (id, items) =>
  api.put(`/loans/${id}/return`, { items }).then((r) => r.data.data)
export const cancel = (id) => api.put(`/loans/${id}/cancel`).then((r) => r.data.data)
export const pay = (id) => api.put(`/loans/${id}/pay`).then((r) => r.data)
export const replaceItem = (itemId) =>
  api.put(`/loan-items/${itemId}/replace`).then((r) => r.data.data)
export const correctCondition = (itemId, condition) =>
  api.put(`/loan-items/${itemId}/condition`, { condition }).then((r) => r.data.data)
export const myLoans = (params) => api.get('/my/loans', { params }).then((r) => r.data)
export const myQuota = () => api.get('/my/quota').then((r) => r.data.data)
