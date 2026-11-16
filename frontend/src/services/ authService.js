import api from './api'

export default {
  login(payload) {
    return api.post('/login', payload)
  },
  logout() {
    return api.post('/logout')
  },
  me() {
    return api.get('/me')
  },
  changePassword(payload) {
    return api.put('/me/password', payload)
  },
  updateProfile(payload) {
    return api.put('/me/profile', payload)
  },
}
