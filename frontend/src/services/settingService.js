import api from './api'
export const get = () => api.get('/settings').then((r) => r.data.data)
export const update = (p) => api.put('/settings', p).then((r) => r.data.data)
