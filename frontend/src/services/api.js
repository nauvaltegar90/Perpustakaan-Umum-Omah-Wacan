import axios from 'axios'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
  headers: { Accept: 'application/json' },
  timeout: 20000,
})

// Diisi dari main/router agar tidak ada impor melingkar.
let handlers = {
  onUnauthorized: () => {},
  onForbidden: () => {},
  onEmailUnverified: () => {},
  onToast: () => {},
}
export function setApiHandlers(h) {
  handlers = { ...handlers, ...h }
}

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('ow_token')
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

api.interceptors.response.use(
  (res) => res,
  (error) => {
    const res = error.response
    if (!res) {
      handlers.onToast('error', 'Terjadi gangguan. Coba lagi.')
      error.handled = true
      return Promise.reject(error)
    }
    const { status, data } = res
    const isLogin = error.config?.url?.includes('/login')
    // Halaman Verifikasi Email menampilkan sendiri pesan 429-nya (jeda kirim ulang, terlalu banyak salah).
    const isEmailOtp = error.config?.url?.includes('/email/verification')
    if (status === 401 && !isLogin) {
      handlers.onUnauthorized()
      error.handled = true
    } else if (status === 403) {
      if (data?.code === 'ACCOUNT_INACTIVE') handlers.onUnauthorized(data.message)
      else if (data?.code === 'EMAIL_NOT_VERIFIED') handlers.onEmailUnverified()
      else handlers.onForbidden()
      error.handled = true
    } else if (status === 429 && !isLogin && !isEmailOtp) {
      // Login yang dikunci (LOGIN_LOCKED) ditangani LoginView dengan hitung mundur.
      handlers.onToast('error', data?.message || 'Terlalu banyak percobaan. Coba lagi sebentar.')
      error.handled = true
    } else if (status >= 500) {
      handlers.onToast('error', 'Terjadi gangguan. Coba lagi.')
      error.handled = true
    }
    return Promise.reject(error)
  },
)

export default api
