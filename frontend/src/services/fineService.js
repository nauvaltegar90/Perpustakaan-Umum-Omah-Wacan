import api from './api'
export const list = (params) => api.get('/fines', { params }).then((r) => r.data)
export const myFines = () => api.get('/my/fines').then((r) => r.data)
