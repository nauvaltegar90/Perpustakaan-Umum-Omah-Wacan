<script setup>
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import BrandMark from './BrandMark.vue'

// contained: isi header sejajar dengan .container (halaman publik & anggota).
defineProps({ menuButton: Boolean, contained: Boolean })
const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()

async function logout() {
  await auth.logout()
  ui.pushToast('success', 'Anda sudah keluar.')
  router.push({ name: 'login' })
}
</script>

<template>
  <header class="ow-topbar">
    <div class="ow-topbar__inner" :class="contained ? 'container' : 'px-3'">
      <button
        v-if="menuButton"
        class="btn btn-outline-secondary d-lg-none"
        aria-label="Buka menu"
        @click="ui.toggleSidebar()"
      >
        <i class="bi bi-list"></i>
      </button>
      <router-link to="/" class="ow-brand" aria-label="Omah Wacan, ke katalog">
        <BrandMark />
      </router-link>
      <slot />
      <div class="ms-auto d-flex align-items-center gap-3">
        <span v-if="auth.user" class="small text-muted d-none d-sm-inline">{{ auth.user.name }}</span>
        <button v-if="auth.isLoggedIn" class="btn btn-sm btn-outline-primary" @click="logout">
          Keluar
        </button>
        <router-link v-else to="/login" class="btn btn-sm btn-primary">Masuk</router-link>
      </div>
    </div>
  </header>
</template>

<style scoped>
.ow-topbar {
  background: var(--ow-surface);
  border-bottom: 1px solid var(--ow-line);
}
.ow-topbar__inner {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-height: 64px;
}
</style>
