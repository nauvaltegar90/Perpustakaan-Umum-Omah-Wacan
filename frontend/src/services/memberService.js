import api from './api'
export const list = (params) => api.get('/members', { params }).then((r) => r.data)
export const create = (p) => api.post('/members', p).then((r) => r.data.data)
export const update = (id, p) => api.put(`/members/${id}`, p).then((r) => r.data.data)
export const resetPassword = (id, p) => api.put(`/members/${id}/password`, p).then((r) => r.data)
export const deactivate = (id) => api.put(`/members/${id}/deactivate`).then((r) => r.data.data)
export const activate = (id) => api.put(`/members/${id}/activate`).then((r) => r.data.data)
export const verifyIdentity = (id, identityType) =>
  api.put(`/members/${id}/verify-identity`, { identity_type: identityType }).then((r) => r.data.data)
export const remove =(id) => api.delete(`/members/${id}`).then((r) => r.data)
