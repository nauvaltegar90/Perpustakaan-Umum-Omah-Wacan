import api from './api'

export default {
  list(params) {
    return api.get('/books', { params })
  },
  get(id) {
    return api.get(`/books/${id}`)
  },
  create(payload, confirm = false) {
    return api.post('/books', { ...payload, confirm })
  },
  update(id, payload) {
    return api.put(`/books/${id}`, payload)
  },
  remove(id) {
    return api.delete(`/books/${id}`)
  },
}
