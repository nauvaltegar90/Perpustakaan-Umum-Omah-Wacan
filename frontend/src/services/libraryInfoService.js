import api from './api'
export const get = () => api.get('/library-info').then((r) => r.data.data)
