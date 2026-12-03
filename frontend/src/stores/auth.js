import { defineStore } from 'pinia'
import * as authService from '@/services/authService'

const KEY = 'ow_token'

export const useAuthStore = defineStore('auth', {
  // emailOtp: { sent, resend_after, message, at } dari pendaftaran, dipakai halaman Verifikasi Email.
  state: () => ({ token: localStorage.getItem(KEY), user: null, emailOtp: null }),
  getters: {
    isLoggedIn: (s) => !!s.token,
    role: (s) => s.user?.role ?? null,
    isStaff: (s) => ['admin', 'librarian'].includes(s.user?.role),
    isAdmin: (s) => s.user?.role === 'admin',
    isMember: (s) => s.user?.role === 'member',
    // Anggota daftar mandiri yang belum memasukkan OTP dari email: area anggota terkunci.
    needsEmailVerification: (s) => s.user?.role === 'member' && s.user?.email_verified === false,
    // Anggota yang daftar sendiri dan belum dicek kartu identitasnya di meja petugas.
    needsIdentityCheck: (s) =>
      s.user?.role === 'member' && s.user?.member?.identity_verified === false,
  },
  actions: {
    /**
     * Hasil: { user } bila langsung masuk, atau { twoFactor: { mode, ticket } } untuk admin:
     * sandi benar, tetapi token baru diberikan setelah kode 2FA (TwoFactorStep).
     */
    async login(email, password, captcha = {}) {
      const data = await authService.login(email, password, captcha)
      if (data.two_factor) return { twoFactor: data.two_factor }
      return { user: this.start(data) }
    },
    /**
     * Daftar mandiri: server langsung mengembalikan token, tetapi email harus diverifikasi
     * dulu dengan OTP. Info pengiriman kode disimpan untuk halaman Verifikasi Email.
     */
    async register(payload) {
      const data = await authService.register(payload)
      this.emailOtp = { ...data.email_verification, at: Date.now() }
      return this.start(data)
    },
    markEmailVerified(user) {
      this.user = user
      this.emailOtp = null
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
      this.emailOtp = null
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
