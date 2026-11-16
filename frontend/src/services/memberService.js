import api from './api'

export default {
  list(params) {
    return api.get('/members', { params })
  },
  get(id) {
    return api.get(`/members/${id}`)
  },
  create(payload) {
    return api.post('/members', payload)
  },
  update(id, payload) {
    return api.put(`/members/${id}`, payload)
  },
  resetPassword(id, payload) {
    return api.put(`/members/${id}/password`, payload)
  },
  deactivate(id) {
    return api.put(`/members/${id}/deactivate`)
  },
  activate(id) {
    return api.put(`/members/${id}/activate`)
  },
  remove(id) {
    return api.delete(`/members/${id}`)
  },
}
