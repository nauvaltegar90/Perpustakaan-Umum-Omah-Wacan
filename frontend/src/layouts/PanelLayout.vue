<script setup>
import { useAuthStore } from '@/stores/auth'
import { useUiStore } from '@/stores/ui'
import { useRouter } from 'vue-router'
import { ROLE_LABELS } from '@/utils/labels'

const auth = useAuthStore()
const ui = useUiStore()
const router = useRouter()
const appName = import.meta.env.VITE_APP_NAME || 'Omah Wacan'

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="min-vh-100 d-flex">
    <aside
      class="text-white p-3 d-flex flex-column"
      :class="ui.sidebarOpen ? 'd-flex position-fixed top-0 start-0 h-100' : 'd-none d-lg-flex'"
      style="width: 250px; background-color: var(--ow-primary); min-height: 100vh; z-index: 1050"
    >
      <div class="fw-bold fs-5 mb-4 d-flex justify-content-between align-items-center">
        <span class="d-flex align-items-center gap-2">
          <i class="bi bi-book-half"></i>
          <span>{{ appName }}</span>
        </span>
        <button type="button" class="btn btn-sm text-white d-lg-none" @click="ui.closeSidebar">
          <i class="bi bi-x-lg"></i>
        </button>
      </div>
      <nav class="nav flex-column gap-1 flex-grow-1" @click="ui.closeSidebar">
        <router-link class="nav-link text-white" to="/panel/dashboard">Dashboard</router-link>
        <router-link class="nav-link text-white" to="/panel/loans">Peminjaman</router-link>
        <router-link class="nav-link text-white" to="/panel/books">Buku</router-link>
        <router-link class="nav-link text-white" to="/panel/members">Anggota</router-link>
        <router-link class="nav-link text-white" to="/panel/fines">Denda</router-link>
        <router-link v-if="auth.isAdmin" class="nav-link text-white" to="/panel/librarians"
          >Petugas</router-link
        >
        <router-link v-if="auth.isAdmin" class="nav-link text-white" to="/panel/settings"
          >Pengaturan</router-link
        >
        <router-link class="nav-link text-white" to="/panel/account">Akun</router-link>
      </nav>
    </aside>

    <div class="flex-grow-1 d-flex flex-column">
      <header
        class="bg-white border-bottom border-ow px-4 py-3 d-flex justify-content-between align-items-center"
      >
        <button
          type="button"
          class="btn btn-sm btn-outline-secondary d-lg-none"
          @click="ui.toggleSidebar"
        >
          <i class="bi bi-list"></i>
        </button>
        <div class="ms-auto d-flex align-items-center gap-3">
          <span class="fw-medium">{{ auth.user?.name }}</span>
          <span class="badge bg-light text-dark border">{{
            ROLE_LABELS[auth.role] || auth.role
          }}</span>
          <button type="button" class="btn btn-sm btn-outline-danger" @click="handleLogout">
            Keluar
          </button>
        </div>
      </header>
      <main class="p-4 flex-grow-1">
        <slot />
      </main>
    </div>
  </div>
</template>
