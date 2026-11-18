import api from './api'
export default {
  stats() {
    return api.get('/dashboard/stats')
  },
}
