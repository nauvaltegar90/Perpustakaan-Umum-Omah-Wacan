import { defineStore } from 'pinia'

let nextId = 1

export const useUiStore = defineStore('ui', {
  state: () => ({ sidebarOpen: false, toasts: [] }),
  actions: {
    toggleSidebar() {
      this.sidebarOpen = !this.sidebarOpen
    },
    pushToast(type, message) {
      const id = nextId++
      this.toasts.push({ id, type, message })
      if (type === 'success') setTimeout(() => this.removeToast(id), 4000)
    },
    removeToast(id) {
      this.toasts = this.toasts.filter((t) => t.id !== id)
    },
  },
})
