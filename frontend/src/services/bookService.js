import api from './api'
export const list = (params) => api.get('/books', { params }).then((r) => r.data)
export const get = (id) => api.get(`/books/${id}`).then((r) => r.data.data)
export const create = (payload) => api.post('/books', payload).then((r) => r.data.data)
export const update = (id, payload) => api.put(`/books/${id}`, payload).then((r) => r.data.data)
export const remove = (id) => api.delete(`/books/${id}`).then((r) => r.data)

// Sampul buku (admin). Dikirim sebagai multipart dengan field "cover".
export function uploadCover(id, file) {
  const body = new FormData()
  body.append('cover', file)
  return api.post(`/books/${id}/cover`, body).then((r) => r.data.data)
}
export const removeCover = (id) => api.delete(`/books/${id}/cover`).then((r) => r.data.data)

export const COVER_TYPES = ['image/jpeg', 'image/png', 'image/webp']
export const COVER_MAX_BYTES = 2 * 1024 * 1024
