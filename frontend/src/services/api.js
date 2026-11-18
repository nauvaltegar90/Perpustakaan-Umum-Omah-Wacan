import axios from 'axios'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import router from '@/router'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('ow_token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  async (error) => {
    const status = error.response?.status
    const data = error.response?.data || {}
    const auth = useAuthStore()
    const ui = useUiStore()

    if (status === 401) {
      await auth.logout(false)
      ui.pushToast('danger', 'Sesi berakhir, silakan masuk lagi.')
      if (router.currentRoute.value.path !== '/login') {
        router.push('/login')
      }
    } else if (status === 403) {
      if (data.code === 'ACCOUNT_INACTIVE') {
        await auth.logout(false)
        ui.pushToast('danger', data.message || 'Akun kamu sedang tidak aktif.')
        if (router.currentRoute.value.path !== '/login') {
          router.push('/login')
        }
      } else {
        router.push('/403')
      }
    } else if (status === 429) {
      ui.pushToast('danger', data.message || 'Terlalu banyak percobaan. Coba lagi nanti.')
    } else if (!status || status >= 500) {
      ui.pushToast('danger', 'Terjadi gangguan. Coba lagi.')
    }

    return Promise.reject(error)
  },
)

export default api
