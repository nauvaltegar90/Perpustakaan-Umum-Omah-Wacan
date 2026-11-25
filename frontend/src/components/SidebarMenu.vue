<script setup>
import { RouterLink } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'

const auth = useAuthStore()
const ui = useUiStore()
const items = [
  { to: '/panel/dashboard', icon: 'bi-speedometer2', label: 'Dasbor' },
  { to: '/panel/books', icon: 'bi-book', label: 'Buku' },
  { to: '/panel/members', icon: 'bi-people', label: 'Anggota' },
  { to: '/panel/loans', icon: 'bi-arrow-left-right', label: 'Peminjaman' },
  { to: '/panel/fines', icon: 'bi-cash-coin', label: 'Denda' },
  { to: '/panel/librarians', icon: 'bi-person-badge', label: 'Petugas', admin: true },
  { to: '/panel/settings', icon: 'bi-gear', label: 'Pengaturan', admin: true },
  { to: '/panel/account', icon: 'bi-person-circle', label: 'Akun' },
]
</script>

<template>
  <nav class="d-flex flex-column gap-1 p-2" aria-label="Menu panel">
    <template v-for="i in items" :key="i.to">
      <RouterLink
        v-if="!i.admin || auth.isAdmin"
        :to="i.to"
        class="ow-side-link"
        active-class="active"
        @click="ui.sidebarOpen = false"
      >
        <i :class="['bi', i.icon]"></i>{{ i.label }}
      </RouterLink>
    </template>
  </nav>
</template>

<style scoped>
.ow-side-link {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  min-height: 44px;
  padding: 0 0.9rem;
  border-radius: 8px;
  color: #fff;
  text-decoration: none;
  opacity: 0.85;
}
.ow-side-link:hover,
.ow-side-link.active {
  background: rgba(255, 255, 255, 0.15);
  opacity: 1;
}
</style>
