import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import authService from '@/services/authService'

const TOKEN_KEY = 'ow_token'

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem(TOKEN_KEY) || '')
  const user = ref(null)

  const isLoggedIn = computed(() => Boolean(token.value))
  const role = computed(() => user.value?.role || null)
  const isStaff = computed(() => ['admin', 'librarian'].includes(role.value))
  const isAdmin = computed(() => role.value === 'admin')
  const isMember = computed(() => role.value === 'member')

  function setToken(newToken) {
    token.value = newToken
    if (newToken) {
      localStorage.setItem(TOKEN_KEY, newToken)
    } else {
      localStorage.removeItem(TOKEN_KEY)
    }
  }

  async function login(email, password) {
    const res = await authService.login({ email, password })
    setToken(res.data.token)
    user.value = res.data.user
    return res.data.user
  }

  async function fetchMe() {
    if (!token.value) return null
    const res = await authService.me()
    user.value = res.data.data
    return user.value
  }

  async function logout(callApi = true) {
    try {
      if (callApi && token.value) {
        await authService.logout()
      }
    } catch {
      // Abaikan galat jika token sudah kedaluwarsa di server
    } finally {
      setToken('')
      user.value = null
    }
  }

  return {
    token,
    user,
    isLoggedIn,
    role,
    isStaff,
    isAdmin,
    isMember,
    login,
    fetchMe,
    logout,
  }
})
