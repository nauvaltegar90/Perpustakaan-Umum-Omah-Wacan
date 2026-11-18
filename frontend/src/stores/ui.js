import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useUiStore = defineStore('ui', () => {
  const sidebarOpen = ref(false)
  const toasts = ref([])
  let nextId = 1

  function toggleSidebar() {
    sidebarOpen.value = !sidebarOpen.value
  }

  function closeSidebar() {
    sidebarOpen.value = false
  }

  function pushToast(type, message) {
    const id = nextId++
    toasts.value.push({ id, type, message })
    if (type === 'success') {
      setTimeout(() => {
        removeToast(id)
      }, 4000)
    }
  }

  function removeToast(id) {
    toasts.value = toasts.value.filter((t) => t.id !== id)
  }

  return {
    sidebarOpen,
    toasts,
    toggleSidebar,
    closeSidebar,
    pushToast,
    removeToast,
  }
})
