<script setup>
import { useAuthStore } from '@/stores/auth'
import { useRouter } from 'vue-router'

const auth = useAuthStore()
const router = useRouter()
const appName = import.meta.env.VITE_APP_NAME || 'Omah Wacan'

async function handleLogout() {
  await auth.logout()
  router.push('/login')
}
</script>

<template>
  <div class="min-vh-100 d-flex flex-column pb-5 pb-md-0">
    <nav class="navbar bg-white border-bottom border-ow sticky-top">
      <div class="container">
        <router-link
          class="navbar-brand fw-bold d-flex align-items-center gap-2"
          style="color: var(--ow-primary)"
          to="/member/catalog"
        >
          <i class="bi bi-book-half"></i>
          <span>{{ appName }}</span>
        </router-link>
        <div class="d-none d-md-flex align-items-center gap-3">
          <router-link class="nav-link" to="/member/catalog">Katalog</router-link>
          <router-link class="nav-link" to="/member/loans">Pesanan</router-link>
          <router-link class="nav-link" to="/member/fines">Denda</router-link>
          <router-link class="nav-link" to="/member/profile">Profil</router-link>
          <button type="button" class="btn btn-outline-danger btn-sm" @click="handleLogout">
            Keluar
          </button>
        </div>
      </div>
    </nav>

    <main class="container py-4 flex-grow-1">
      <slot />
    </main>

    <nav class="d-md-none fixed-bottom bg-white border-top border-ow py-2">
      <div class="d-flex justify-content-around text-center small">
        <router-link
          to="/member/catalog"
          class="text-decoration-none text-dark d-flex flex-column align-items-center"
        >
          <i class="bi bi-search fs-5"></i><span>Katalog</span>
        </router-link>
        <router-link
          to="/member/loans"
          class="text-decoration-none text-dark d-flex flex-column align-items-center"
        >
          <i class="bi bi-journal-bookmark fs-5"></i><span>Pesanan</span>
        </router-link>
        <router-link
          to="/member/fines"
          class="text-decoration-none text-dark d-flex flex-column align-items-center"
        >
          <i class="bi bi-receipt fs-5"></i><span>Denda</span>
        </router-link>
        <router-link
          to="/member/profile"
          class="text-decoration-none text-dark d-flex flex-column align-items-center"
        >
          <i class="bi bi-person fs-5"></i><span>Profil</span>
        </router-link>
      </div>
    </nav>
  </div>
</template>
