import api from './api'
export const login = (email, password) =>
  api.post('/login', { email, password }).then((r) => r.data)
export const register = (payload) => api.post('/register', payload).then((r) => r.data)
export const logout = () => api.post('/logout')
export const me = () => api.get('/me').then((r) => r.data.data)
export const changePassword = (payload) => api.put('/me/password', payload).then((r) => r.data)
export const updateProfile = (payload) => api.put('/me/profile', payload).then((r) => r.data)
