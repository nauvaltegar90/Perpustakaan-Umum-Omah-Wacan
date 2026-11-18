import api from './api'

export default {
  list(params) {
    return api.get('/fines', { params })
  },
  myFines() {
    return api.get('/my/fines')
  },
}
