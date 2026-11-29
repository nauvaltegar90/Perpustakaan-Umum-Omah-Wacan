import { defineStore } from 'pinia'
import * as dashboardService from '@/services/dashboardService'

let nextId = 1
// Pewaktu disimpan di luar state agar tidak ikut reaktif.
const timers = new Map()

const LIFETIME = { plain: 4000, withAction: 6500 }
const MAX_TOASTS = 3

export const useUiStore = defineStore('ui', {
  state: () => ({
    sidebarOpen: false,
    toasts: [],
    // Angka kecil di menu panel; null berarti belum dimuat.
    counts: { pending_pickup: null, late: null },
    countsLoadedAt: 0,
  }),
  actions: {
    toggleSidebar() {
      this.sidebarOpen = !this.sidebarOpen
    },

    /**
     * pushToast('success', 'Pesanan dibuat.', { action: { label: 'Batalkan', run: fn } })
     * Hanya pakai action untuk aksi yang benar-benar punya kebalikan di API.
     * Galat tidak hilang sendiri; pengguna menutupnya.
     */
    pushToast(type, message, options = {}) {
      const id = nextId++
      const action = options.action ?? null
      this.toasts.push({ id, type, message, action, busy: false })
      while (this.toasts.length > MAX_TOASTS) this.removeToast(this.toasts[0].id)
      if (type === 'success') this.startTimer(id)
      return id
    },
    startTimer(id) {
      const t = this.toasts.find((x) => x.id === id)
      if (!t || t.type !== 'success') return
      clearTimeout(timers.get(id))
      timers.set(
        id,
        setTimeout(() => this.removeToast(id), t.action ? LIFETIME.withAction : LIFETIME.plain),
      )
    },
    // Ditahan selama kursor atau fokus ada di notifikasi, supaya sempat dibaca dan diklik.
    holdToast(id) {
      clearTimeout(timers.get(id))
      timers.delete(id)
    },
    removeToast(id) {
      clearTimeout(timers.get(id))
      timers.delete(id)
      this.toasts = this.toasts.filter((t) => t.id !== id)
    },
    async runToastAction(id) {
      const t = this.toasts.find((x) => x.id === id)
      if (!t?.action || t.busy) return
      this.holdToast(id)
      t.busy = true
      try {
        await t.action.run()
      } finally {
        this.removeToast(id)
      }
    },

    /** Dipanggil layout panel; paling sering sekali per 30 detik kecuali dipaksa. */
    async loadCounts(force = false) {
      if (!force && Date.now() - this.countsLoadedAt < 30000) return
      this.countsLoadedAt = Date.now()
      try {
        const s = await dashboardService.stats()
        this.counts = { pending_pickup: s.pending_pickup, late: s.late }
      } catch {
        // angka menu bersifat tambahan; galat sudah ditangani interceptor
      }
    },
  },
})
