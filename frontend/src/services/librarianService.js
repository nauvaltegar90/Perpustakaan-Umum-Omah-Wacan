import api from './api'

export default {
  list(params) {
    return api.get('/librarians', { params })
  },
  create(payload) {
    return api.post('/librarians', payload)
  },
  update(id, payload) {
    return api.put(`/librarians/${id}`, payload)
  },
  remove(id) {
    return api.delete(`/librarians/${id}`)
  },
}
