import api from './api'

export default {
  list(params) {
    return api.get('/loans', { params })
  },
  get(id) {
    return api.get(`/loans/${id}`)
  },
  place(bookIds) {
    return api.post('/loans', { book_ids: bookIds })
  },
  handover(id) {
    return api.put(`/loans/${id}/handover`)
  },
  returnItems(id, items) {
    return api.put(`/loans/${id}/return`, { items })
  },
  cancel(id) {
    return api.put(`/loans/${id}/cancel`)
  },
  pay(id) {
    return api.put(`/loans/${id}/pay`)
  },
  replaceItem(loanItemId) {
    return api.put(`/loan-items/${loanItemId}/replace`)
  },
  correctCondition(loanItemId, condition) {
    return api.put(`/loan-items/${loanItemId}/condition`, { condition })
  },
  myLoans(params) {
    return api.get('/my/loans', { params })
  },
  myQuota() {
    return api.get('/my/quota')
  },
}
