import { defineStore } from 'pinia'
import * as authService from '@/services/authService'

const KEY = 'ow_token'

export const useAuthStore = defineStore('auth', {
  state: () => ({ token: localStorage.getItem(KEY), user: null }),
  getters: {
    isLoggedIn: (s) => !!s.token,
    role: (s) => s.user?.role ?? null,
    isStaff: (s) => ['admin', 'librarian'].includes(s.user?.role),
    isAdmin: (s) => s.user?.role === 'admin',
    isMember: (s) => s.user?.role === 'member',
    // Anggota yang daftar sendiri dan belum dicek kartu identitasnya di meja petugas.
    needsIdentityCheck: (s) => s.user?.role === 'member' && s.user?.member?.identity_verified === false,
  },
  actions: {
    async login(email, password) {
      return this.start(await authService.login(email, password))
    },
    /** Daftar mandiri: server langsung mengembalikan token, jadi pengguna langsung masuk. */
    async register(payload) {
      return this.start(await authService.register(payload))
    },
    start(data) {
      this.token = data.token
      this.user = data.user
      localStorage.setItem(KEY, data.token)
      return data.user
    },
    async fetchMe() {
      this.user = await authService.me()
      return this.user
    },
    clear() {
      this.token = null
      this.user = null
      localStorage.removeItem(KEY)
    },
    async logout() {
      try {
        await authService.logout()
      } catch {
        // token mungkin sudah tidak berlaku; tetap keluar
      }
      this.clear()
    },
  },
})
