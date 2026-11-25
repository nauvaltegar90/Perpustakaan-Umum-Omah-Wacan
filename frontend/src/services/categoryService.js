import api from './api'
export const list = () => api.get('/categories').then((r) => r.data.data)
export const create = (name) => api.post('/categories', { name }).then((r) => r.data.data)
export const update = (id, name) => api.put(`/categories/${id}`, { name }).then((r) => r.data.data)
export const remove = (id) => api.delete(`/categories/${id}`).then((r) => r.data)
