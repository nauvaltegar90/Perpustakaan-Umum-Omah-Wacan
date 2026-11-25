import api from './api'
export const list = (params) => api.get('/librarians', { params }).then((r) => r.data)
export const create = (p) => api.post('/librarians', p).then((r) => r.data.data)
export const update = (id, p) => api.put(`/librarians/${id}`, p).then((r) => r.data.data)
export const remove = (id) => api.delete(`/librarians/${id}`).then((r) => r.data)
