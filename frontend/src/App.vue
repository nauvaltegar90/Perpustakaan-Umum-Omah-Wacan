<script setup>
import { RouterView, useRouter } from 'vue-router'
import ToastHost from '@/components/ToastHost.vue'
import { setApiHandlers } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const router = useRouter()
const auth = useAuthStore()
const ui = useUiStore()

setApiHandlers({
  onUnauthorized: (message) => {
    auth.clear()
    ui.pushToast('error', message || 'Sesi berakhir, silakan masuk lagi.')
    router.push({ name: 'login' })
  },
  onForbidden: () => router.push({ name: 'forbidden' }),
  // Misalnya menekan "Pesan" di katalog publik sebelum email diverifikasi.
  onEmailUnverified: () => router.push({ name: 'verify-email' }),
  onToast: (type, message) => ui.pushToast(type, message),
})
</script>

<template>
  <RouterView />
  <ToastHost />
</template>
